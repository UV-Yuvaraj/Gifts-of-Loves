<?php

namespace App\Livewire;

use App\Enums\FieldType;
use App\Models\PersonalizationField;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Setting;
use App\Services\CartService;
use App\Services\DeliveryDateService;
use App\Services\PriceCalculator;
use App\Support\Offer;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithFileUploads;
use RuntimeException;

/**
 * The product page's buy box: options, personalisation (names, texts, choices, dates, photos),
 * live price, quantity, pincode check, Add to cart / Buy now. Prices come from PriceCalculator.
 */
class ProductBuyBox extends Component
{
    use WithFileUploads;

    #[Locked]
    public int $productId;

    /** attribute id => attribute value id */
    public array $choice = [];

    /** field id => text / option label / date */
    public array $answers = [];

    /** field id => UploadedFile[] */
    public array $photos = [];

    public int $qty = 1;

    public const EARLIEST_DATE = '1900-01-01';

    public static function latestDate(): string
    {
        return today()->addYears(5)->toDateString();
    }

    public string $pincode = '';

    public ?array $pincodeResult = null;

    public function mount(Product $product): void
    {
        $this->productId = $product->id;
        $this->pincode = (string) session('shop.pincode', '');

        // Pre-select the first available option of each attribute.
        foreach ($this->attributeGroups() as $group) {
            $this->choice[$group['id']] = $group['values'][0]['id'] ?? null;
        }

        if ($this->pincode !== '') {
            $this->checkPincode();
        }
    }

    #[Computed(persist: false)]
    public function product(): Product
    {
        return Product::query()
            ->with(['variants' => fn ($q) => $q->where('is_active', true)->with('attributeValues.attribute'), 'personalizationFields', 'categories:id'])
            ->findOrFail($this->productId);
    }

    /** [{id, name, values: [{id, value}]}] built from the active variants. */
    public function attributeGroups(): array
    {
        $groups = [];

        foreach ($this->product->variants as $variant) {
            foreach ($variant->attributeValues as $value) {
                $attribute = $value->attribute;
                $groups[$attribute->id] ??= ['id' => $attribute->id, 'name' => $attribute->name, 'values' => []];
                $groups[$attribute->id]['values'][$value->id] = ['id' => $value->id, 'value' => $value->value, 'sort' => $value->sort_order];
            }
        }

        return collect($groups)->map(function ($g) {
            $g['values'] = collect($g['values'])->sortBy('sort')->values()->all();

            return $g;
        })->values()->all();
    }

    #[Computed]
    public function variant(): ?ProductVariant
    {
        $variants = $this->product->variants;

        if ($variants->isEmpty()) {
            return null;
        }

        $wanted = collect($this->choice)->filter()->map(fn ($v) => (int) $v)->sort()->values()->all();

        return $variants->first(fn (ProductVariant $v) => $v->attributeValues->pluck('id')->sort()->values()->all() === $wanted);
    }

    /** Is this value part of any available variant, given the other choices? */
    public function isAvailable(int $attributeId, int $valueId): bool
    {
        $others = collect($this->choice)->except($attributeId)->filter()->map(fn ($v) => (int) $v);

        return $this->product->variants->contains(function (ProductVariant $v) use ($valueId, $others) {
            $ids = $v->attributeValues->pluck('id');

            return $ids->contains($valueId) && $others->every(fn ($o) => $ids->contains($o));
        });
    }

    public function extras(): float
    {
        return (float) $this->product->personalizationFields
            ->filter(fn ($f) => $f->type === FieldType::Select)
            ->sum(function (PersonalizationField $f) {
                $chosen = $this->answers[$f->id] ?? null;

                return collect($f->options ?? [])->firstWhere('label', $chosen)['extra_price'] ?? 0;
            });
    }

    #[Computed]
    public function offer(): Offer
    {
        return app(PriceCalculator::class)->offer($this->product, $this->variant, $this->extras());
    }

    public function stock(): ?int
    {
        return app(CartService::class)->availableStock($this->product, $this->variant);
    }

    public function needsVariant(): bool
    {
        return $this->product->variants->isNotEmpty() && ! $this->variant;
    }

    /** The page changes the quantity on screen first (buyQty in app.js); keep it within stock and 20. */
    public function updatedQty(): void
    {
        $this->qty = max(1, min($this->qty, $this->stock() ?? 20, 20));
    }

    public function removePhoto(int $fieldId, int $index): void
    {
        $files = $this->photos[$fieldId] ?? [];
        unset($files[$index]);
        $this->photos[$fieldId] = array_values($files);
    }

    public function updatedPhotos(): void
    {
        $this->resetValidation('photos.*');
        $this->validate($this->photoRules(), $this->messages());
    }

    public function checkPincode(): void
    {
        $this->resetValidation('pincode');
        $this->pincodeResult = null;
        $this->pincode = preg_replace('/\s+/', '', $this->pincode);

        if (! preg_match('/^[1-9]\d{5}$/', $this->pincode)) {
            $this->addError('pincode', 'Enter a valid 6-digit pincode.');

            return;
        }

        session(['shop.pincode' => $this->pincode]);

        $product = $this->product;
        $making = $product->is_made_to_order ? (int) ($product->production_days ?: Setting::get('default_production_days', 3)) : 1;
        $date = app(DeliveryDateService::class)->addWorkingDays(Carbon::today(), $making + (int) Setting::get('delivery_days', 2));
        [$shipping] = app(PriceCalculator::class)->shipping(max(1, $this->offer->final * $this->qty), $this->pincode);

        $this->pincodeResult = [
            'date' => $date->format('D, j M'),
            'shipping' => $shipping,
            'cod' => Setting::bool('cod_enabled') && $product->allow_cod && $product->personalizationFields->isEmpty(),
            'open_box' => Setting::bool('open_box_enabled') && $product->open_box_allowed,
        ];
    }

    public function addToCart(bool $buyNow = false)
    {
        if ($this->needsVariant()) {
            $this->addError('choice', 'This combination isn’t available. Please pick another option.');

            return null;
        }

        $this->validate($this->rules(), $this->messages());

        $answers = $this->answers;
        foreach ($this->photos as $fieldId => $files) {
            $answers[$fieldId] = $files;
        }

        try {
            app(CartService::class)->add($this->product, $this->variant, $this->qty, $answers);
        } catch (RuntimeException $e) {
            $this->dispatch('toast', title: $e->getMessage(), type: 'error');

            return null;
        }

        $this->dispatch('cart-updated');

        if ($buyNow) {
            return $this->redirectRoute(\Illuminate\Support\Facades\Route::has('checkout') ? 'checkout' : 'cart', navigate: false);
        }

        $this->reset('answers', 'photos', 'qty');
        $this->dispatch('toast', title: 'Added to your cart', body: $this->product->name, link: route('cart'), linkText: 'View cart & checkout →');

        return null;
    }

    protected function rules(): array
    {
        $rules = [
            'qty' => ['required', 'integer', 'min:1', 'max:'.min(20, $this->stock() ?? 20)],
        ];

        foreach ($this->product->personalizationFields as $field) {
            $key = "answers.{$field->id}";
            $required = $field->is_required ? 'required' : 'nullable';

            match ($field->type) {
                FieldType::Text, FieldType::Textarea => $rules[$key] = [$required, 'string', 'max:'.($field->max_length ?: ($field->type === FieldType::Text ? 40 : 500))],
                FieldType::Select => $rules[$key] = [$required, \Illuminate\Validation\Rule::in(collect($field->options ?? [])->pluck('label')->all())],
                // Past dates are fine (an anniversary); far-off years are typos.
                FieldType::Date => $rules[$key] = [$required, 'date_format:Y-m-d', 'after_or_equal:'.self::EARLIEST_DATE, 'before_or_equal:'.self::latestDate()],
                FieldType::Photo => null,
            };
        }

        return $rules + $this->photoRules(strict: true);
    }

    protected function photoRules(bool $strict = false): array
    {
        $rules = [];

        foreach ($this->product->personalizationFields->where('type', FieldType::Photo) as $field) {
            $min = $field->is_required ? max(1, (int) $field->min_files) : 0;
            $max = max(1, (int) ($field->max_files ?: 1));
            $rules["photos.{$field->id}"] = array_filter([$strict && $min > 0 ? 'required' : 'nullable', 'array', $strict && $min > 0 ? "min:{$min}" : null, "max:{$max}"]);
            $rules["photos.{$field->id}.*"] = ['file', 'mimes:jpg,jpeg,png,webp,heic,heif', 'max:10240'];
        }

        return $rules;
    }

    protected function messages(): array
    {
        $messages = [];

        foreach ($this->product->personalizationFields as $field) {
            $messages["answers.{$field->id}.required"] = "Please fill in “{$field->label}”.";
            $messages["answers.{$field->id}.max"] = "“{$field->label}” can be at most :max letters.";
            $messages["answers.{$field->id}.in"] = "Please choose an option for “{$field->label}”.";
            $messages["answers.{$field->id}.date_format"] = "Please pick a date for “{$field->label}”.";
            $messages["answers.{$field->id}.after_or_equal"] = "Please check the year in “{$field->label}”.";
            $messages["answers.{$field->id}.before_or_equal"] = "Please check the year in “{$field->label}”.";
            $messages["photos.{$field->id}.required"] = "Please add your photo(s) for “{$field->label}”.";
            $messages["photos.{$field->id}.min"] = "“{$field->label}” needs at least :min photos.";
            $messages["photos.{$field->id}.max"] = "“{$field->label}” takes at most :max photos.";
            $messages["photos.{$field->id}.*.mimes"] = 'Photos must be JPG, PNG, WEBP or HEIC.';
            $messages["photos.{$field->id}.*.max"] = 'Each photo can be up to 10 MB.';
        }

        return $messages;
    }

    public function render()
    {
        return view('livewire.product-buy-box', [
            'groups' => $this->attributeGroups(),
            'fields' => $this->product->personalizationFields,
            'stock' => $this->stock(),
        ]);
    }
}
