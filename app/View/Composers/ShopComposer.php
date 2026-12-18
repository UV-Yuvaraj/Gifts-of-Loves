<?php

namespace App\View\Composers;

use App\Models\Category;
use App\Models\Page;
use App\Models\Setting;
use App\Support\ShopCache;
use Illuminate\View\View;

/** Menu, footer links and store details for every shop page (cached; cleared when the admin saves). */
class ShopComposer
{
    public const CACHE_KEY = ShopCache::CHROME;

    public function compose(View $view): void
    {
        $chrome = ShopCache::remember(self::CACHE_KEY, fn () => [
            'menu' => Category::query()->active()->whereNull('parent_id')->orderBy('sort_order')
                ->with(['children' => fn ($q) => $q->where('is_active', true)])
                ->get(['id', 'name', 'slug', 'image', 'parent_id']),
            'footerPages' => Page::query()->where('is_active', true)->orderBy('title')->get(['id', 'title', 'slug']),
        ]);

        $view->with($chrome + [
            // Filtered on every request so a collection appears and disappears on its exact start/end time.
            'menuCollections' => ShopCache::liveCollections()->take(4),
            'store' => [
                'name' => Setting::get('store_name'),
                'tagline' => Setting::get('store_tagline'),
                'email' => Setting::get('store_email'),
                'phone' => Setting::get('store_phone'),
                'whatsapp' => preg_replace('/\D/', '', (string) Setting::get('whatsapp_number')),
                'address' => Setting::get('store_address'),
                'instagram' => Setting::get('instagram_url'),
                'logo' => Setting::logoUrl(),
            ],
            'announcement' => Setting::bool('announcement_active') && filled(Setting::get('announcement_text')) ? [
                'text' => Setting::get('announcement_text'),
                'link' => Setting::get('announcement_link'),
                'bg' => Setting::get('announcement_bg') ?: '#9f1239',
            ] : null,
        ]);
    }
}
