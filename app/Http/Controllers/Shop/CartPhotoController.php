<?php

namespace App\Http\Controllers\Shop;

use App\Http\Controllers\Controller;
use App\Models\CartItemPersonalization;
use App\Services\CartService;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** A customer's own uploaded photo in their cart (private storage; only the cart's owner may open it). */
class CartPhotoController extends Controller
{
    public function __invoke(CartItemPersonalization $personalization, int $index, CartService $cart): StreamedResponse
    {
        abort_unless($cart->owns($personalization->cartItem), 404);

        $path = ($personalization->file_paths ?? [])[$index] ?? null;
        abort_if(! $path || ! Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->response($path, null, ['Cache-Control' => 'private, max-age=3600']);
    }
}
