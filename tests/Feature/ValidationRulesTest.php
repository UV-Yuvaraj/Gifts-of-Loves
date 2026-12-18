<?php

namespace Tests\Feature;

use App\Enums\AdminRole;
use App\Enums\FieldType;
use App\Filament\Pages\AnnouncementBar;
use App\Filament\Resources\CouponResource\Pages\CreateCoupon;
use App\Filament\Resources\CustomerResource\Pages\EditCustomer;
use App\Filament\Resources\ProductResource\Pages\EditProduct;
use App\Filament\Resources\ProductResource\RelationManagers\VariantsRelationManager;
use App\Filament\Resources\ShippingRuleResource\Pages\ManageShippingRules;
use App\Livewire\ProductBuyBox;
use App\Models\Admin;
use App\Models\Banner;
use App\Models\Faq;
use App\Models\Order;
use App\Models\Page;
use App\Models\Product;
use App\Models\User;
use App\Rules\SafeLink;
use App\Support\IndianPhone;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

/** Values the admin and the shop must refuse, and admin-entered content that must not run in the shop. */
class ValidationRulesTest extends TestCase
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

    private function asAdmin(): void
    {
        $this->actingAs(Admin::where('role', AdminRole::SuperAdmin)->firstOrFail(), 'admin');
    }

    public function test_product_refuses_negative_stock_and_weight_and_a_zero_price(): void
    {
        $this->asAdmin();
        $product = Product::where('track_stock', true)->where('is_made_to_order', false)->firstOrFail();

        Livewire::test(EditProduct::class, ['record' => $product->getRouteKey()])
            ->fillForm(['price' => 0, 'stock_qty' => -5, 'weight_grams' => -100])
            ->call('save')
            ->assertHasFormErrors(['price' => 'min', 'stock_qty' => 'min', 'weight_grams' => 'min']);
    }

    public function test_variant_refuses_a_negative_price_an_mrp_below_it_and_negative_stock(): void
    {
        $this->asAdmin();
        $product = Product::query()->firstOrFail();

        Livewire::test(VariantsRelationManager::class, ['ownerRecord' => $product, 'pageClass' => EditProduct::class])
            ->callTableAction('create', data: ['price' => -10, 'compare_at_price' => 5, 'stock_qty' => -1])
            ->assertHasTableActionErrors(['price' => 'min', 'stock_qty' => 'min']);

        Livewire::test(VariantsRelationManager::class, ['ownerRecord' => $product, 'pageClass' => EditProduct::class])
            ->callTableAction('create', data: ['price' => 500, 'compare_at_price' => 400, 'stock_qty' => 3])
            ->assertHasTableActionErrors(['compare_at_price' => 'gt']);
    }

    public function test_coupon_refuses_negative_minimum_order_and_cap(): void
    {
        $this->asAdmin();

        Livewire::test(CreateCoupon::class)
            ->fillForm(['code' => 'NEGATIVE1', 'type' => 'percent', 'value' => 10, 'max_discount' => -50, 'min_order_value' => -100])
            ->call('create')
            ->assertHasFormErrors(['max_discount' => 'min', 'min_order_value' => 'min']);
    }

    public function test_shipping_rule_refuses_a_negative_charge_and_bad_pincode_prefixes(): void
    {
        $this->asAdmin();

        Livewire::test(ManageShippingRules::class)
            ->callAction('create', data: ['name' => 'Bad', 'type' => 'flat', 'amount' => -50])
            ->assertHasActionErrors(['amount' => 'min']);

        Livewire::test(ManageShippingRules::class)
            ->callAction('create', data: ['name' => 'Bad zone', 'type' => 'zone', 'amount' => 50, 'pincode_prefixes' => ['60a']])
            ->assertHasActionErrors();
    }

    public function test_links_must_be_a_site_path_or_an_http_address(): void
    {
        foreach (['/collection/valentines-day-edition', 'https://example.com/a?b=1'] as $ok) {
            $this->assertTrue(SafeLink::passes($ok), $ok);
        }
        foreach (['javascript:alert(1)', 'JavaScript:alert(1)', 'data:text/html,x', '//evil.example', '/\\evil.example', ' /x', 'https://'] as $bad) {
            $this->assertFalse(SafeLink::passes($bad), $bad);
        }

        $this->asAdmin();
        Livewire::test(AnnouncementBar::class)
            ->fillForm(['announcement_link' => 'javascript:alert(1)'])
            ->call('save')
            ->assertHasFormErrors(['announcement_link']);
    }

    public function test_a_bad_link_already_saved_is_not_printed(): void
    {
        Banner::query()->update(['link' => 'javascript:alert(1)']);

        $this->get('/')->assertOk()->assertDontSee('javascript:alert(1)', false);
    }

    public function test_faq_answers_are_shown_as_text_not_html(): void
    {
        Faq::query()->firstOrFail()->update(['answer' => "Line one\n<img src=x onerror=alert(1)>"]);

        $this->get('/faq')->assertOk()
            ->assertDontSee('<img src=x onerror', false)
            ->assertSee('&lt;img src=x onerror=alert(1)&gt;', false)
            ->assertSee('Line one<br />', false);
        $this->get('/')->assertOk()->assertDontSee('<img src=x onerror', false);
    }

    public function test_page_content_and_product_descriptions_are_sanitised(): void
    {
        $page = Page::query()->where('is_active', true)->firstOrFail();
        $page->update(['content' => '<h2>Hello</h2><p onclick="alert(1)">Hi <a href="javascript:alert(1)">x</a></p><script>alert(1)</script>']);

        $this->get(route('page', $page))->assertOk()
            ->assertSee('<h2>Hello</h2>', false)
            ->assertDontSee('onclick', false)
            ->assertDontSee('javascript:alert', false)
            ->assertDontSee('<script>alert(1)', false);

        $product = Product::active()->firstOrFail();
        $product->update(['description' => '<p>Nice</p><img src=x onerror=alert(1)>']);

        $this->get(route('product', $product))->assertOk()->assertSee('<p>Nice</p>', false)->assertDontSee('onerror', false);
    }

    public function test_a_product_name_cannot_close_the_structured_data_script(): void
    {
        $product = Product::active()->firstOrFail();
        $product->update(['name' => 'Frame</script><script>alert(1)</script>']);

        $this->get(route('product', $product))->assertOk()->assertDontSee('</script><script>alert(1)', false);
    }

    public function test_admin_customer_phone_is_checked_and_stored_as_ten_digits(): void
    {
        $this->asAdmin();
        $customer = User::query()->firstOrFail();

        Livewire::test(EditCustomer::class, ['record' => $customer->getRouteKey()])
            ->fillForm(['phone' => '12345'])
            ->call('save')
            ->assertHasFormErrors(['phone']);

        Livewire::test(EditCustomer::class, ['record' => $customer->getRouteKey()])
            ->fillForm(['phone' => '+91 98420 12399'])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame('9842012399', $customer->fresh()->phone);
    }

    public function test_contact_and_track_accept_phone_numbers_written_with_spaces_or_country_code(): void
    {
        Mail::fake();

        $this->post(route('contact.send'), [
            'name' => 'Priya', 'email' => 'priya@example.test', 'phone' => '+91 98420 12345', 'message' => 'Do you make bulk orders?',
        ])->assertSessionHasNoErrors();

        $order = Order::query()->whereNotNull('shipping_address')->latest('id')->firstOrFail();
        $phone = $order->shipping_address['phone'];
        $spaced = '+91 '.substr($phone, 0, 5).' '.substr($phone, 5);

        $this->get(route('track', ['order' => $order->order_number, 'phone' => $spaced]))
            ->assertOk()->assertSessionHasNoErrors()->assertSee($order->order_number);
        $this->get(route('track', ['order' => $order->order_number, 'phone' => '12345']))->assertSessionHasErrors('phone');

        $this->assertSame('9842012345', IndianPhone::tenDigits('098420-12345'));
    }

    public function test_personalisation_dates_must_be_in_a_sensible_range(): void
    {
        $product = Product::active()->whereHas('personalizationFields', fn ($q) => $q->where('type', FieldType::Date))->first();
        if (! $product) {
            $product = Product::active()->firstOrFail();
            $product->personalizationFields()->create(['label' => 'Their date', 'type' => FieldType::Date, 'is_required' => false, 'sort_order' => 99]);
        }
        $field = $product->personalizationFields()->where('type', FieldType::Date)->firstOrFail();

        foreach (['0001-01-01', '2999-12-31', 'not-a-date'] as $bad) {
            Livewire::test(ProductBuyBox::class, ['product' => $product])
                ->set("answers.{$field->id}", $bad)
                ->call('addToCart')
                ->assertHasErrors("answers.{$field->id}");
        }

        Livewire::test(ProductBuyBox::class, ['product' => $product])
            ->set("answers.{$field->id}", '2024-11-19')
            ->call('addToCart')
            ->assertHasNoErrors("answers.{$field->id}");
    }
}
