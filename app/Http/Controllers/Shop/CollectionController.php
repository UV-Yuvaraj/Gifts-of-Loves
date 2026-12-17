<?php

namespace App\Http\Controllers\Shop;

use App\Http\Controllers\Controller;
use App\Models\ProductCollection;
use App\Services\Catalog;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class CollectionController extends Controller
{
    public function __invoke(Request $request, ProductCollection $collection, Catalog $catalog): View
    {
        abort_unless($collection->isLive(), 404);

        $base = $catalog->visible()->whereIn('products.id', $collection->resolveProducts()->select('products.id'));

        return view('shop.listing', [
            'kind' => 'collection',
            'heading' => $collection->name,
            'description' => $collection->description,
            'image' => $collection->banner_image,
            'collection' => $collection,
            'trail' => [],
            'subcategories' => collect(),
            'banner' => null,
            'range' => $catalog->priceRange($base),
            'products' => $catalog->paginate($catalog->apply($base, $request)),
            'seoTitle' => $collection->name,
            'seoDescription' => $collection->description,
        ]);
    }
}
