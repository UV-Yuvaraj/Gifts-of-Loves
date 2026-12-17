<?php

namespace App\Http\Controllers\Shop;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Services\Catalog;
use App\Services\PriceCalculator;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class SearchController extends Controller
{
    public function index(Request $request, Catalog $catalog): View
    {
        $term = Str::limit(trim((string) $request->input('q')), 80, '');
        $base = $catalog->search($catalog->visible(), $term);

        return view('shop.listing', [
            'kind' => 'search',
            'heading' => $term !== '' ? 'Results for “'.$term.'”' : 'All gifts',
            'description' => null,
            'image' => null,
            'term' => $term,
            'trail' => [],
            'subcategories' => collect(),
            'banner' => null,
            'range' => $catalog->priceRange($base),
            'products' => $catalog->paginate($catalog->apply($base, $request)),
            'seoTitle' => $term !== '' ? 'Search: '.$term : 'All gifts',
            'seoDescription' => null,
        ]);
    }

    /** Live suggestions under the search box. */
    public function suggest(Request $request, Catalog $catalog, PriceCalculator $prices): JsonResponse
    {
        $term = Str::limit(trim((string) $request->input('q')), 80, '');

        if (mb_strlen($term) < 2) {
            return response()->json(['products' => [], 'categories' => []]);
        }

        $products = $catalog->search($catalog->visible(), $term)->limit(6)->get()->map(function ($product) use ($prices) {
            $image = $product->images->sortByDesc('is_primary')->first();

            return [
                'name' => $product->name,
                'url' => route('product', $product),
                'image' => $image ? $image->sizeUrl(300) : asset('images/placeholder-gift.svg'),
                'price' => inr($prices->offer($product)->final, false),
                'category' => $product->primaryCategory?->name,
            ];
        });

        $categories = Category::query()->active()->where('name', 'like', '%'.$term.'%')->limit(4)->get()
            ->map(fn ($c) => ['name' => $c->name, 'url' => route('category', $c)]);

        return response()->json(['products' => $products, 'categories' => $categories]);
    }
}
