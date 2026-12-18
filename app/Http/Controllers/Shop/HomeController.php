<?php

namespace App\Http\Controllers\Shop;

use App\Enums\BannerPosition;
use App\Enums\ProductStatus;
use App\Enums\ReviewStatus;
use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductCollection;
use App\Models\Review;
use App\Services\Catalog;
use App\Support\ShopCache;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class HomeController extends Controller
{
    public function __invoke(Catalog $catalog): View
    {
        $collections = ShopCache::liveCollections();
        $reviews = ShopCache::remember(ShopCache::HOME_REVIEWS, fn () => [
            'reviews' => Review::query()->where('status', ReviewStatus::Approved)->where('rating', '>=', 4)->whereNotNull('body')
                ->with(['user:id,name', 'product:id,name,slug'])->latest()->limit(9)->get(),
            'ratingStats' => Review::query()->where('status', ReviewStatus::Approved)->selectRaw('count(*) as total, avg(rating) as average')->first(),
        ]);

        return view('shop.home', [
            'heroes' => ShopCache::banners(BannerPosition::HomeHero),
            'strips' => ShopCache::banners(BannerPosition::HomeMiddle),
            'categories' => ShopCache::remember(ShopCache::HOME_CATEGORIES, fn () => $this->categoriesWithCovers($catalog)),
            'bestSellers' => $catalog->bestSellers(8),
            'newArrivals' => $catalog->newArrivals(8),
            'featured' => $collections->take(2)->map(fn (ProductCollection $c) => [
                'collection' => $c,
                'products' => $catalog->visible()->whereIn('products.id', $c->resolveProducts()->select('products.id'))->limit(8)->get(),
            ])->filter(fn ($c) => $c['products']->isNotEmpty())->values(),
            'collections' => $collections,
            'underBudget' => $catalog->sort($catalog->visible()->where('price', '<=', 299), 'popular')->limit(8)->get(),
            'reviews' => $reviews['reviews'],
            'faqs' => ShopCache::faqs()->take(6),
            'ratingStats' => $reviews['ratingStats'],
        ]);
    }

    /**
     * Top-level categories, each with a cover (its own image, else a photo of one of its gifts)
     * and its gift count. Runs a fixed number of queries however many categories there are.
     */
    private function categoriesWithCovers(Catalog $catalog)
    {
        $categories = Category::query()->active()->whereNull('parent_id')->orderBy('sort_order')->get();

        // Every active gift and the categories it sits in: its main one plus any extra ones.
        $products = Product::query()->active()->orderBy('id')->get(['id', 'primary_category_id', 'is_featured']);
        $extra = DB::table('category_product')
            ->join('products', 'products.id', '=', 'category_product.product_id')
            ->where('products.status', ProductStatus::Active)
            ->get(['category_product.product_id', 'category_product.category_id'])
            ->groupBy('product_id');
        $hasImages = DB::table('product_images')->distinct()->pluck('product_id')->flip();

        $coverIds = [];

        foreach ($categories as $category) {
            $tree = array_flip($catalog->categoryTree($category));
            $inTree = $products->filter(fn (Product $p) => isset($tree[$p->primary_category_id])
                || collect($extra[$p->id] ?? [])->contains(fn ($row) => isset($tree[$row->category_id])));

            $category->gift_count = $inTree->count();

            if (! $category->image) {
                // Same pick as before: a featured gift first, with at least one photo.
                $coverIds[$category->id] = $inTree->filter(fn (Product $p) => isset($hasImages[$p->id]))
                    ->sortByDesc('is_featured')->first()?->id;
            }
        }

        $covers = Product::query()->with('images')->findMany(array_filter($coverIds))->keyBy('id');

        return $categories->each(function (Category $category) use ($coverIds, $covers) {
            $image = $covers->get($coverIds[$category->id] ?? null)?->images->sortByDesc('is_primary')->first();

            $category->cover = $category->image
                ? Storage::disk('public')->url($category->image)
                : ($image ? $image->sizeUrl(800) : asset('images/placeholder-gift.svg'));
        });
    }
}
