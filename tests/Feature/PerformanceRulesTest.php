<?php

namespace Tests\Feature;

use App\Enums\AdminRole;
use App\Enums\BannerPosition;
use App\Enums\ProductStatus;
use App\Filament\Resources\CategoryResource\Pages\ListCategories;
use App\Livewire\ProductBuyBox;
use App\Models\Admin;
use App\Models\Banner;
use App\Models\Category;
use App\Models\Faq;
use App\Models\Product;
use App\Services\Catalog;
use App\Support\ShopCache;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

/** The performance rules in CLAUDE.md: fewer queries, shop caches that stay correct, server-checked quantities. */
class PerformanceRulesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        Storage::fake('public');
        Storage::fake('local');

        $this->seed(DatabaseSeeder::class);
        $this->seed(DemoSeeder::class);
    }

    public function test_home_category_tiles_count_the_same_gifts_as_the_category_page(): void
    {
        $catalog = app(Catalog::class);

        foreach ($this->get('/')->assertOk()->viewData('categories') as $tile) {
            $this->assertSame(
                $catalog->inCategory(Category::findOrFail($tile->id))->count(),
                $tile->gift_count,
                "Gift count for {$tile->name}",
            );
            $this->assertNotEmpty($tile->cover);
        }
    }

    public function test_home_category_count_follows_a_product_saved_in_the_admin(): void
    {
        $category = Category::active()->whereNull('parent_id')->orderBy('sort_order')->firstOrFail();
        $before = collect($this->get('/')->viewData('categories'))->firstWhere('id', $category->id)->gift_count;

        // A gift from elsewhere is also listed here (extra category), then saved, as the product form does.
        $product = Product::active()->where('primary_category_id', '!=', $category->id)
            ->whereDoesntHave('categories', fn ($q) => $q->whereKey($category->id))->firstOrFail();
        $product->categories()->attach($category->id);
        $product->save();

        app()->forgetScopedInstances();
        $after = collect($this->get('/')->viewData('categories'))->firstWhere('id', $category->id)->gift_count;

        $this->assertSame($before + 1, $after);
    }

    public function test_shop_caches_are_cleared_when_the_admin_changes_their_data(): void
    {
        $faq = Faq::where('is_active', true)->firstOrFail();
        $this->get('/faq')->assertSee($faq->question);

        $faq->update(['question' => 'Can you gift-wrap two items together?']);
        app()->forgetScopedInstances();
        $this->get('/faq')->assertSee('Can you gift-wrap two items together?');

        Banner::create(['title' => 'Diwali hampers are here', 'position' => BannerPosition::HomeHero, 'image' => 'banners/diwali.jpg', 'is_active' => true]);
        app()->forgetScopedInstances();
        $this->get('/')->assertSee('Diwali hampers are here');

        // Banners outside their dates stay hidden, even when served from the cache.
        Banner::create(['title' => 'Next year sale', 'position' => BannerPosition::HomeHero, 'image' => 'banners/later.jpg', 'is_active' => true, 'starts_at' => now()->addYear()]);
        app()->forgetScopedInstances();
        $this->get('/')->assertDontSee('Next year sale');
    }

    public function test_drag_reordering_categories_clears_the_shop_menu_cache(): void
    {
        $this->get('/')->assertOk();
        $this->assertTrue(Cache::has(ShopCache::CHROME));

        $this->actingAs(Admin::where('role', AdminRole::SuperAdmin)->firstOrFail(), 'admin');
        $ids = Category::whereNull('parent_id')->orderByDesc('sort_order')->pluck('id')->map(fn ($id) => (string) $id)->all();

        Livewire::test(ListCategories::class)->call('reorderTable', $ids);

        $this->assertFalse(Cache::has(ShopCache::CHROME));
        $this->assertFalse(Cache::has(ShopCache::HOME_CATEGORIES));
    }

    public function test_buy_box_quantity_set_from_the_page_stays_within_stock(): void
    {
        $product = Product::active()->whereDoesntHave('variants')->firstOrFail();
        $product->update(['is_made_to_order' => false, 'track_stock' => true, 'stock_qty' => 3]);

        Livewire::test(ProductBuyBox::class, ['product' => $product])
            ->set('qty', 9)->assertSet('qty', 3)
            ->set('qty', 0)->assertSet('qty', 1);
    }

    public function test_shop_pages_read_each_cache_once_and_load_a_fixed_number_of_queries(): void
    {
        $this->get('/')->assertOk(); // fill the caches

        foreach (['/', '/faq', '/category/'.Category::active()->value('slug')] as $url) {
            app()->forgetScopedInstances();
            DB::enableQueryLog();
            $this->get($url)->assertOk();
            $queries = collect(DB::getQueryLog())->pluck('query');
            DB::disableQueryLog();
            DB::flushQueryLog();

            $repeated = $queries->countBy()->filter(fn ($n) => $n > 2);
            $this->assertEmpty($repeated, "$url repeats a query:\n".$repeated->keys()->implode("\n"));
        }
    }

    public function test_draft_products_are_left_out_of_home_category_counts(): void
    {
        $product = Product::active()->whereHas('primaryCategory', fn ($q) => $q->whereNull('parent_id'))->firstOrFail();
        $category = $product->primaryCategory;
        $before = collect($this->get('/')->viewData('categories'))->firstWhere('id', $category->id)->gift_count;

        $product->update(['status' => ProductStatus::Draft]);
        app()->forgetScopedInstances();

        $after = collect($this->get('/')->viewData('categories'))->firstWhere('id', $category->id)->gift_count;
        $this->assertSame($before - 1, $after);
    }
}
