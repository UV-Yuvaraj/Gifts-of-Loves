<?php

namespace App\Http\Controllers\Shop;

use App\Enums\BannerPosition;
use App\Http\Controllers\Controller;
use App\Models\Banner;
use App\Models\Category;
use App\Services\Catalog;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class CategoryController extends Controller
{
    public function __invoke(Request $request, Category $category, Catalog $catalog): View
    {
        abort_unless($category->is_active, 404);

        $base = $catalog->inCategory($category);

        return view('shop.listing', [
            'kind' => 'category',
            'heading' => $category->name,
            'description' => $category->description,
            'image' => $category->image,
            'category' => $category,
            'trail' => $this->trail($category),
            'subcategories' => $category->children()->where('is_active', true)->get(),
            'banner' => Banner::query()->where('position', BannerPosition::CategoryTop)->where('is_active', true)
                ->where(fn ($q) => $q->whereNull('starts_at')->orWhere('starts_at', '<=', now()))
                ->where(fn ($q) => $q->whereNull('ends_at')->orWhere('ends_at', '>=', now()))
                ->orderBy('sort_order')->first(),
            'range' => $catalog->priceRange($base),
            'products' => $catalog->paginate($catalog->apply($base, $request)),
            'seoTitle' => $category->seo_title ?: $category->name,
            'seoDescription' => $category->seo_description ?: $category->description,
        ]);
    }

    /** Home › Keychains › Photo Keychains */
    private function trail(Category $category): array
    {
        $trail = [];
        $node = $category->parent;

        while ($node) {
            array_unshift($trail, ['label' => $node->name, 'url' => route('category', $node)]);
            $node = $node->parent;
        }

        return $trail;
    }
}
