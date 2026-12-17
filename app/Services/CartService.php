<?php

namespace App\Services;

use App\Enums\FieldType;
use App\Enums\ProductStatus;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\PersonalizationField;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\ImageManager;
use RuntimeException;

/**
 * Add / update / remove / merge (ARCHITECTURE.md §3.2, §7.1).
 * Guests are recognised by a secure `gol_cart` cookie for 30 days; logged-in customers by their account.
 * Customer photos go to PRIVATE storage (disk "local"), re-saved without EXIF/GPS data.
 */
class CartService
{
    public const COOKIE = 'gol_cart';

    public const DAYS = 30;

    private ?Cart $cart = null;

    private bool $resolved = false;

    /** Who the cart was looked up for (user id, or 0 for a guest): look again if that changes. */
    private ?int $resolvedFor = null;

    /** The visitor's cart, if they have one. */
    public function current(): ?Cart
    {
        $user = Auth::guard('web')->user();

        if ($this->resolved && $this->resolvedFor === ($user?->id ?? 0)) {
            return $this->cart;
        }

        $this->resolved = true;
        $this->resolvedFor = $user?->id ?? 0;

        if ($user) {
            return $this->cart = Cart::where('user_id', $user->id)->latest('id')->first();
        }

        $token = request()->cookie(self::COOKIE);

        return $this->cart = $token
            ? Cart::whereNull('user_id')->where('cart_token', $token)->where(fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()))->first()
            : null;
    }

    public function currentOrCreate(): Cart
    {
        if ($cart = $this->current()) {
            return $cart;
        }

        $user = Auth::guard('web')->user();

        if ($user) {
            return $this->cart = Cart::create(['user_id' => $user->id]);
        }

        $token = Str::random(48);
        Cookie::queue(Cookie::make(self::COOKIE, $token, self::DAYS * 24 * 60, httpOnly: true, sameSite: 'lax'));

        return $this->cart = Cart::create(['cart_token' => $token, 'expires_at' => now()->addDays(self::DAYS)]);
    }

    public function count(): int
    {
        return (int) ($this->current()?->items()->sum('qty') ?? 0);
    }

    /**
     * @param  array<int|string, mixed>  $answers  field id => text / option label / date / UploadedFile[]
     */
    public function add(Product $product, ?ProductVariant $variant, int $qty, array $answers = []): CartItem
    {
        if ($product->status !== ProductStatus::Active) {
            throw new RuntimeException('This gift isn’t available right now.');
        }

        if ($variant && ($variant->product_id !== $product->id || ! $variant->is_active)) {
            throw new RuntimeException('Please choose an available option.');
        }

        $qty = max(1, min($qty, 20));
        $fields = $product->personalizationFields;

        return DB::transaction(function () use ($product, $variant, $qty, $answers, $fields) {
            $cart = $this->currentOrCreate();
            $personalized = $fields->contains(fn (PersonalizationField $f) => filled($answers[$f->id] ?? null));

            // Same plain gift again → just add to the quantity.
            if (! $personalized) {
                $existing = $cart->items()
                    ->where('product_id', $product->id)
                    ->where('variant_id', $variant?->id)
                    ->whereDoesntHave('personalizations')
                    ->first();

                if ($existing) {
                    $this->ensureStock($product, $variant, $existing->qty + $qty);
                    $existing->increment('qty', $qty);
                    $this->touch($cart);

                    return $existing->fresh();
                }
            }

            $this->ensureStock($product, $variant, $qty);

            $item = $cart->items()->create(['product_id' => $product->id, 'variant_id' => $variant?->id, 'qty' => $qty]);

            foreach ($fields as $field) {
                $answer = $answers[$field->id] ?? null;

                if (blank($answer)) {
                    continue;
                }

                if ($field->type === FieldType::Photo) {
                    $paths = collect((array) $answer)
                        ->filter(fn ($file) => $file instanceof UploadedFile)
                        ->map(fn (UploadedFile $file) => $this->storePhoto($file, $cart))
                        ->values()
                        ->all();

                    $item->personalizations()->create(['field_id' => $field->id, 'file_paths' => $paths]);
                } else {
                    $item->personalizations()->create(['field_id' => $field->id, 'value_text' => trim((string) $answer)]);
                }
            }

            $this->touch($cart);

            return $item;
        });
    }

    public function updateQty(CartItem $item, int $qty): void
    {
        $this->authorizeItem($item);

        if ($qty < 1) {
            $this->remove($item);

            return;
        }

        $qty = min($qty, 20);
        $this->ensureStock($item->product, $item->variant, $qty);
        $item->update(['qty' => $qty]);
    }

    public function remove(CartItem $item): void
    {
        $this->authorizeItem($item);

        foreach ($item->personalizations as $p) {
            Storage::disk('local')->delete($p->file_paths ?? []);
        }

        $item->delete();
    }

    /** Is this cart item the visitor's own? */
    public function owns(CartItem $item): bool
    {
        $cart = $this->current();

        return $cart && $item->cart_id === $cart->id;
    }

    /**
     * Login never loses the cart: move the guest's items (and photos) into the account.
     * Same plain gift in both → quantities added.
     */
    public function mergeGuestCart(User $user, ?string $token): void
    {
        if (! $token) {
            return;
        }

        $guest = Cart::whereNull('user_id')->where('cart_token', $token)->with('items.personalizations')->first();

        if (! $guest || $guest->items->isEmpty()) {
            $guest?->delete();
            Cookie::queue(Cookie::forget(self::COOKIE));

            return;
        }

        DB::transaction(function () use ($user, $guest) {
            $cart = Cart::where('user_id', $user->id)->latest('id')->first() ?? Cart::create(['user_id' => $user->id]);

            foreach ($guest->items as $item) {
                $same = $item->personalizations->isEmpty()
                    ? $cart->items()->where('product_id', $item->product_id)->where('variant_id', $item->variant_id)->whereDoesntHave('personalizations')->first()
                    : null;

                if ($same) {
                    $same->update(['qty' => min(20, $same->qty + $item->qty)]);
                    $item->delete();
                } else {
                    $item->update(['cart_id' => $cart->id]);
                }
            }

            $guest->delete();
            $this->cart = $cart;
            $this->resolved = true;
            $this->resolvedFor = $user->id;
        });

        Cookie::queue(Cookie::forget(self::COOKIE));
    }

    /** Empty the cart after an order is placed (photos now belong to the order). */
    public function clear(Cart $cart): void
    {
        $cart->items()->delete();
        $cart->update(['coupon_id' => null]);
    }

    public function forget(): void
    {
        $this->cart = null;
        $this->resolved = false;
    }

    public function availableStock(Product $product, ?ProductVariant $variant): ?int
    {
        if ($product->is_made_to_order || ! $product->track_stock) {
            return null;
        }

        return max(0, (int) ($variant ? $variant->stock_qty : $product->stock_qty));
    }

    private function ensureStock(Product $product, ?ProductVariant $variant, int $qty): void
    {
        $stock = $this->availableStock($product, $variant);

        if ($stock !== null && $qty > $stock) {
            throw new RuntimeException($stock === 0 ? 'Sorry, this gift is out of stock.' : "Only {$stock} left in stock.");
        }
    }

    private function authorizeItem(CartItem $item): void
    {
        if (! $this->owns($item)) {
            throw new RuntimeException('That item isn’t in your cart.');
        }
    }

    private function touch(Cart $cart): void
    {
        if (! $cart->user_id) {
            $cart->update(['expires_at' => now()->addDays(self::DAYS)]);
        } else {
            $cart->touch();
        }
    }

    /** Private, re-saved (EXIF/GPS removed) where the image can be read; HEIC is kept as uploaded. */
    private function storePhoto(UploadedFile $file, Cart $cart): string
    {
        $dir = 'cart-photos/'.$cart->id;
        $extension = strtolower($file->getClientOriginalExtension() ?: $file->extension() ?: 'jpg');

        if (in_array($extension, ['jpg', 'jpeg', 'png', 'webp'], true) && function_exists('imagecreatefromjpeg')) {
            try {
                $image = (new ImageManager(new Driver))->read($file->getRealPath());
                $image->scaleDown(width: 4000, height: 4000);
                $path = $dir.'/'.Str::uuid().'.jpg';
                Storage::disk('local')->put($path, (string) $image->toJpeg(quality: 92));

                return $path;
            } catch (\Throwable) {
                // fall through and keep the original
            }
        }

        return $file->storeAs($dir, Str::uuid().'.'.$extension, 'local');
    }
}
