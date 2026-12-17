<?php

namespace App\Http\Controllers\Shop;

use App\Enums\BannerPosition;
use App\Enums\ReviewStatus;
use App\Http\Controllers\Controller;
use App\Models\Banner;
use App\Models\Category;
use App\Models\Faq;
use App\Models\ProductCollection;
use App\Models\Review;
use App\Services\Catalog;
use Illuminate\Contracts\View\View;

class HomeController extends Controller
{
    public function __invoke(Catalog $catalog): View
    {
        $live = fn ($q) => $q->where('is_active', true)
            ->where(fn ($q) => $q->whereNull('starts_at')->orWhere('starts_at', '<=', now()))
            ->where(fn ($q) => $q->whereNull('ends_at')->orWhere('ends_at', '>=', now()));

        $collections = ProductCollection::query()->tap($live)->orderBy('sort_order')->get();

        return view('shop.home', [
            'heroes' => Banner::query()->where('position', BannerPosition::HomeHero)->tap($live)->orderBy('sort_order')->get(),
            'strips' => Banner::query()->where('position', BannerPosition::HomeMiddle)->tap($live)->orderBy('sort_order')->get(),
            'categories' => $this->categoriesWithCovers($catalog),
            'bestSellers' => $catalog->bestSellers(8),
            'newArrivals' => $catalog->newArrivals(8),
            'featured' => $collections->take(2)->map(fn (ProductCollection $c) => [
                'collection' => $c,
                'products' => $catalog->visible()->whereIn('products.id', $c->resolveProducts()->select('products.id'))->limit(8)->get(),
            ])->filter(fn ($c) => $c['products']->isNotEmpty())->values(),
            'collections' => $collections,
            'underBudget' => $catalog->sort($catalog->visible()->where('price', '<=', 299), 'popular')->limit(8)->get(),
            'reviews' => Review::query()->where('status', ReviewStatus::Approved)->where('rating', '>=', 4)->whereNotNull('body')
                ->with(['user:id,name', 'product:id,name,slug'])->latest()->limit(9)->get(),
            'faqs' => Faq::query()->where('is_active', true)->orderBy('sort_order')->limit(6)->get(),
            'ratingStats' => Review::query()->where('status', ReviewStatus::Approved)->selectRaw('count(*) as total, avg(rating) as average')->first(),
        ]);
    }

    /** Top-level categories, each with a cover: its own image, else a photo of one of its gifts. */
    private function categoriesWithCovers(Catalog $catalog)
    {
        return Category::query()->active()->whereNull('parent_id')->orderBy('sort_order')->get()
            ->map(function (Category $category) use ($catalog) {
                $product = $category->image ? null : $catalog->inCategory($category)->whereHas('images')->orderByDesc('is_featured')->first();
                $image = $product?->images->sortByDesc('is_primary')->first();

                $category->cover = $category->image
                    ? \Illuminate\Support\Facades\Storage::disk('public')->url($category->image)
                    : ($image ? $image->sizeUrl(800) : asset('images/placeholder-gift.svg'));
                $category->gift_count = $catalog->inCategory($category)->count();

                return $category;
            });
    }
}
