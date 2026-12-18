<?php

namespace App\Services;

use App\Enums\FieldType;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** Shop listings: what customers can see, filtered and sorted (category, collection, search pages). */
class Catalog
{
    public const SORTS = [
        'popular' => 'Most loved',
        'new' => 'Newest',
        'price_asc' => 'Price: low to high',
        'price_desc' => 'Price: high to low',
        'rating' => 'Top rated',
    ];

    public const PER_PAGE = 16;

    /** Active products with what a card needs. */
    public function visible(): Builder
    {
        return Product::query()
            ->active()
            ->with(['images', 'primaryCategory:id,name,slug', 'categories:id', 'personalizationFields:id,product_id,type']);
    }

    public function inCategory(Category $category): Builder
    {
        $ids = $this->categoryTree($category);

        return $this->visible()->where(fn (Builder $q) => $q
            ->whereIn('primary_category_id', $ids)
            ->orWhereHas('categories', fn ($c) => $c->whereIn('categories.id', $ids)));
    }

    /** Active categories grouped by parent, loaded once per request (this class is scoped). */
    private ?\Illuminate\Support\Collection $childrenByParent = null;

    /** The category and everything below it. */
    public function categoryTree(Category $category): array
    {
        $children = $this->childrenByParent ??= DB::table('categories')->where('is_active', true)->get(['id', 'parent_id'])->groupBy('parent_id');
        $ids = [$category->id];
        $queue = [$category->id];

        while ($queue) {
            $id = array_shift($queue);
            foreach ($children[$id] ?? [] as $child) {
                $ids[] = $child->id;
                $queue[] = $child->id;
            }
        }

        return $ids;
    }

    public function search(Builder $query, string $term): Builder
    {
        $words = collect(preg_split('/\s+/', Str::of($term)->squish()->lower()->toString()))
            ->filter(fn ($w) => mb_strlen($w) >= 2)
            ->take(6);

        foreach ($words as $word) {
            $like = '%'.str_replace(['%', '_'], ['\%', '\_'], $word).'%';

            $query->where(fn (Builder $q) => $q
                ->where('name', 'like', $like)
                ->orWhere('short_description', 'like', $like)
                ->orWhere('sku', 'like', $like)
                ->orWhereHas('primaryCategory', fn ($c) => $c->where('name', 'like', $like))
                ->orWhereHas('tags', fn ($t) => $t->where('name', 'like', $like)));
        }

        return $query;
    }

    /** Apply the filter bar (?min=&max=&stock=1&personal=1&sale=1&sort=). */
    public function apply(Builder $query, Request $request): Builder
    {
        $query
            ->when($request->filled('min'), fn ($q) => $q->where('price', '>=', (float) $request->input('min')))
            ->when($request->filled('max'), fn ($q) => $q->where('price', '<=', (float) $request->input('max')))
            ->when($request->boolean('stock'), fn ($q) => $q->where(fn ($q) => $q
                ->where('is_made_to_order', true)->orWhere('track_stock', false)->orWhere('stock_qty', '>', 0)))
            ->when($request->boolean('personal'), fn ($q) => $q->whereHas('personalizationFields'))
            ->when($request->boolean('photo'), fn ($q) => $q->whereHas('personalizationFields', fn ($f) => $f->where('type', FieldType::Photo)))
            ->when($request->boolean('sale'), fn ($q) => $q->whereColumn('compare_at_price', '>', 'price'));

        return $this->sort($query, (string) $request->input('sort', 'popular'));
    }

    public function sort(Builder $query, string $sort): Builder
    {
        return match ($sort) {
            'new' => $query->latest('created_at'),
            'price_asc' => $query->orderBy('price'),
            'price_desc' => $query->orderByDesc('price'),
            'rating' => $query->orderByDesc('avg_rating')->orderByDesc('review_count'),
            default => $query
                ->withSum(['orderItems as sold' => fn ($q) => $q->whereHas('order', fn ($o) => $o->whereIn('status', \App\Enums\OrderStatus::revenue()))], 'qty')
                ->orderByDesc('is_featured')
                ->orderByDesc('sold')
                ->orderByDesc('review_count')
                ->latest('id'),
        };
    }

    public function paginate(Builder $query): LengthAwarePaginator
    {
        return $query->paginate(self::PER_PAGE)->withQueryString();
    }

    /** @return Collection<int, Product> */
    public function bestSellers(int $limit = 8): Collection
    {
        return $this->sort($this->visible(), 'popular')->limit($limit)->get();
    }

    /** @return Collection<int, Product> */
    public function newArrivals(int $limit = 8): Collection
    {
        return $this->visible()->latest('created_at')->limit($limit)->get();
    }

    /** @return Collection<int, Product> */
    public function related(Product $product, int $limit = 8): Collection
    {
        $related = $this->visible()
            ->whereKeyNot($product->id)
            ->where('primary_category_id', $product->primary_category_id)
            ->inRandomOrder()
            ->limit($limit)
            ->get();

        if ($related->count() < $limit) {
            $related = $related->concat(
                $this->sort($this->visible(), 'popular')->whereKeyNot([$product->id, ...$related->modelKeys()])->limit($limit - $related->count())->get()
            );
        }

        return $related;
    }

    /** Lowest and highest price for the price filter. */
    public function priceRange(Builder $query): array
    {
        $range = (clone $query)->reorder()->toBase()->selectRaw('min(price) as lo, max(price) as hi')->first();

        return [(int) floor((float) ($range->lo ?? 0)), (int) ceil((float) ($range->hi ?? 0))];
    }
}
