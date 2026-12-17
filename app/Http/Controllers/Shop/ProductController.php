<?php

namespace App\Http\Controllers\Shop;

use App\Enums\ProductStatus;
use App\Enums\ReviewStatus;
use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Services\Catalog;
use Illuminate\Contracts\View\View;

class ProductController extends Controller
{
    public function __invoke(Product $product, Catalog $catalog): View
    {
        abort_unless($product->status === ProductStatus::Active, 404);

        $product->load([
            'images', 'primaryCategory.parent', 'categories:id',
            'variants' => fn ($q) => $q->where('is_active', true)->with('attributeValues.attribute'),
            'personalizationFields',
        ]);

        $reviews = $product->reviews()->where('status', ReviewStatus::Approved)->with('user:id,name')->latest()->get();

        return view('shop.product', [
            'product' => $product,
            'reviews' => $reviews,
            'ratingBars' => collect([5, 4, 3, 2, 1])->mapWithKeys(fn ($star) => [$star => $reviews->where('rating', $star)->count()]),
            'related' => $catalog->related($product),
        ]);
    }
}
