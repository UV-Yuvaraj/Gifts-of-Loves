<?php

namespace Database\Seeders;

use App\Enums\AdminRole;
use App\Enums\ShippingRuleType;
use App\Models\Admin;
use App\Models\AttributeValue;
use App\Models\Category;
use App\Models\Faq;
use App\Models\Page;
use App\Models\ProductAttribute;
use App\Models\Setting;
use App\Models\ShippingRule;
use Illuminate\Database\Seeder;

/**
 * Real starting data for the shop (safe for production):
 * the first super admin, the category tree from idea.png, attributes,
 * shipping rules, policy pages, FAQ and default settings.
 *
 * Demo products/customers/orders: php artisan db:seed --class=DemoSeeder
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        Admin::firstOrCreate(
            ['email' => config('shop.admin.email')],
            [
                'name' => config('shop.admin.name'),
                'password' => config('shop.admin.password'),
                'role' => AdminRole::SuperAdmin,
                'is_active' => true,
            ],
        );

        $this->categories();
        $this->attributes();
        $this->shippingRules();
        $this->pages();
        $this->faqs();

        Setting::put(collect(Setting::DEFAULTS)
            ->reject(fn ($v, $key) => Setting::where('key', $key)->exists())
            ->all());

        if (app()->environment('local')) {
            $this->call(DemoSeeder::class);
        }
    }

    protected function categories(): void
    {
        // ARCHITECTURE.md §6.1
        $tree = [
            'Calendars 2027' => [],
            'Photo Frames' => ['Mini Photo Frames'],
            'Mini Albums' => [],
            'Keychains' => ['Photo Keychains', 'Wooden Name Keychains'],
            'Name Bracelets' => [],
            'Leather Name-Customized' => [],
            'Hampers' => [],
            'Vintage Gifts' => [],
            '2027 Planners' => [],
        ];

        $sort = 0;
        foreach ($tree as $parent => $children) {
            $p = Category::firstOrCreate(['name' => $parent, 'parent_id' => null], ['sort_order' => $sort++, 'is_active' => true]);

            foreach ($children as $i => $child) {
                Category::firstOrCreate(['name' => $child, 'parent_id' => $p->id], ['sort_order' => $i, 'is_active' => true]);
            }
        }
    }

    protected function attributes(): void
    {
        $sets = [
            'Size' => ['4×6', '5×7', '6×8', '8×10', 'A4'],
            'Material' => ['Wood', 'Acrylic', 'Leather', 'Metal'],
            'Gift box' => ['With gift box', 'Without box'],
            'Colour' => ['Rose gold', 'Silver', 'Gold', 'Tan brown'],
        ];

        foreach ($sets as $name => $values) {
            $attribute = ProductAttribute::firstOrCreate(['name' => $name]);

            foreach ($values as $i => $value) {
                AttributeValue::firstOrCreate(['attribute_id' => $attribute->id, 'value' => $value], ['sort_order' => $i]);
            }
        }
    }

    protected function shippingRules(): void
    {
        if (ShippingRule::exists()) {
            return;
        }

        ShippingRule::create(['name' => 'Free shipping above ₹999', 'type' => ShippingRuleType::FreeAbove, 'threshold' => 999, 'sort_order' => 0]);
        ShippingRule::create(['name' => 'Standard delivery', 'type' => ShippingRuleType::Flat, 'amount' => 79, 'sort_order' => 1]);
    }

    protected function pages(): void
    {
        $pages = [
            'About us' => '<h2>Made by hand, sent with love</h2><p>Gifts of Loves turns your names, dates and photos into keepsakes: frames, albums, keychains, bracelets and hampers, crafted one at a time.</p>',
            'Shipping policy' => '<p>Ready-made items ship in 1–2 working days. Personalized items are made to order and usually ship in 2–4 working days. Delivery across India takes 3–7 days. Shipping is free above ₹999.</p>',
            'Refund & returns' => '<p>Because every personalized gift is made just for you, we can only replace or refund items that arrive damaged or wrong. Please share an unboxing photo within 48 hours of delivery.</p>',
            'Privacy policy' => '<p>Your photos are stored privately, used only to make your order, and deleted after delivery. We use PostHog to understand how the shop is used. We never sell your data.</p>',
            'Terms & conditions' => '<p>By ordering you confirm you own the rights to the photos you upload. Colours may vary slightly from screen to print.</p>',
        ];

        foreach ($pages as $title => $content) {
            Page::firstOrCreate(['title' => $title], ['content' => $content, 'is_active' => true]);
        }
    }

    protected function faqs(): void
    {
        if (Faq::exists()) {
            return;
        }

        $faqs = [
            'How do I send my photos?' => 'Upload them right on the product page before adding to cart. No WhatsApp needed. You can also add missing photos later from My Orders.',
            'How long does a personalized gift take?' => 'Most gifts are made in 2–4 working days, then shipped. The product page shows “Ready in X days”.',
            'Can I track my order?' => 'Yes. Open My Orders → Track, or use the Track Order page with your order number and phone.',
            'Do you offer Cash on Delivery?' => 'Personalized gifts are prepaid only. Some ready-made items allow COD; it is shown on the product page.',
            'Can I cancel my order?' => 'You can cancel until we start making it. After that, the gift is already personalized for you.',
            'Do you deliver outside India?' => 'Right now we deliver across India only.',
        ];

        $i = 0;
        foreach ($faqs as $q => $a) {
            Faq::create(['question' => $q, 'answer' => $a, 'sort_order' => $i++]);
        }
    }
}
