<?php

namespace App\Support;

use App\Enums\BannerPosition;
use App\Models\Banner;
use App\Models\Category;
use App\Models\Faq;
use App\Models\Page;
use App\Models\Product;
use App\Models\ProductCollection;
use App\Models\ProductImage;
use App\Models\Review;
use Closure;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Cache;

/**
 * Shop data that rarely changes, cached for every visitor (CLAUDE.md rule 3).
 *
 * Each cache is cleared when the admin saves or deletes one of its source models
 * (see SOURCES and watch()), and after drag-reordering a table (ClearsShopCacheOnReorder).
 * The 10-minute lifetime is only a safety net for changes that skip model events.
 * Prices, stock, shipping rules and discounts are never cached here.
 */
final class ShopCache
{
    public const CHROME = 'shop.chrome';             // menu, footer pages, menu collections

    public const BANNERS = 'shop.banners';           // every active banner, all positions

    public const FAQS = 'shop.faqs';                 // every active FAQ

    public const COLLECTIONS = 'shop.collections';   // every active collection (name, banner, schedule)

    public const HOME_CATEGORIES = 'shop.home.categories'; // home category tiles: cover photo + gift count

    public const HOME_REVIEWS = 'shop.home.reviews';  // home testimonials + rating summary

    /** Which caches each model feeds. */
    public const SOURCES = [
        Banner::class => [self::BANNERS],
        Faq::class => [self::FAQS],
        Page::class => [self::CHROME],
        Category::class => [self::CHROME, self::HOME_CATEGORIES],
        ProductCollection::class => [self::CHROME, self::COLLECTIONS],
        Product::class => [self::HOME_CATEGORIES],
        ProductImage::class => [self::HOME_CATEGORIES],
        Review::class => [self::HOME_REVIEWS],
    ];

    /** memo(): the shared cache is read once per request, however often a page asks. */
    public static function remember(string $key, Closure $build): mixed
    {
        return Cache::memo()->remember($key, now()->addMinutes(10), $build);
    }

    public static function forgetFor(string $model): void
    {
        foreach (self::SOURCES[$model] ?? [] as $key) {
            Cache::memo()->forget($key);
        }
    }

    /** Called once from AppServiceProvider. */
    public static function watch(): void
    {
        foreach (array_keys(self::SOURCES) as $model) {
            $model::saved(fn () => self::forgetFor($model));
            $model::deleted(fn () => self::forgetFor($model));
        }
    }

    /** Live banners for one spot, in admin order. Start/end dates are checked on every request. */
    public static function banners(BannerPosition $position): Collection
    {
        $now = now();

        return self::remember(self::BANNERS, fn () => Banner::query()->where('is_active', true)->orderBy('sort_order')->get())
            ->filter(fn (Banner $banner) => $banner->position === $position
                && (! $banner->starts_at || $banner->starts_at->lte($now))
                && (! $banner->ends_at || $banner->ends_at->gte($now)))
            ->values();
    }

    public static function faqs(): Collection
    {
        return self::remember(self::FAQS, fn () => Faq::query()->where('is_active', true)->orderBy('sort_order')->get());
    }

    /** Live collections in admin order. Start/end dates are checked on every request. */
    public static function liveCollections(): Collection
    {
        return self::remember(self::COLLECTIONS, fn () => ProductCollection::query()->where('is_active', true)->orderBy('sort_order')->get())
            ->filter->isLive()
            ->values();
    }
}
