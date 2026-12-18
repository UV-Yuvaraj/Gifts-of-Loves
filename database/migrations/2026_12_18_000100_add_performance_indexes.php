<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Indexes for the columns the shop and admin filter and sort by (CLAUDE.md rule 2).
 *
 * Text search uses LIKE '%word%', which an ordinary index cannot speed up, so search-only
 * columns get no index here. Exact lookups (slug, sku, order number, coupon code, phone,
 * email) already have unique indexes. Tiny settings-style tables (banners, FAQs, pages,
 * shipping rules, discounts) are cached instead, see App\Support\ShopCache.
 */
return new class extends Migration
{
    /** Filter + sort pairs: equality column first. Indexes that start with a foreign key also serve that key. */
    private const INDEXES = [
        'products' => [
            ['status', 'created_at'],   // shop "Newest", home new arrivals
            ['status', 'price'],        // shop price sorts, "Under ₹299"
            ['status', 'avg_rating'],   // shop "Top rated"
            ['updated_at'],             // admin products, default sort
            ['name'],                   // admin products, sort by name
        ],
        'product_images' => [
            ['product_id', 'sort_order'],
        ],
        'personalization_fields' => [
            ['product_id', 'sort_order'],
        ],
        'categories' => [
            ['parent_id', 'sort_order'], // shop menu, category tree
        ],
        'orders' => [
            ['user_id', 'placed_at'],          // My Account, customer's orders in admin
            ['delivery_partner_id', 'status'], // rider app, delivery team counts
            ['delivered_at'],                  // dashboard "delivered this week", rider stats
            ['grand_total'],                   // admin orders, sort by total
        ],
        'order_status_history' => [
            ['order_id', 'created_at'],
        ],
        'shipments' => [
            ['order_id', 'shipped_at'],
        ],
        'shipment_events' => [
            ['shipment_id', 'event_time'],
        ],
        'reviews' => [
            ['product_id', 'status'], // product page, rating recount
            ['status', 'created_at'], // admin reviews, home testimonials
            ['rating'],               // admin reviews, sort by rating
        ],
        'coupon_redemptions' => [
            ['coupon_id', 'user_id'], // per-customer coupon limit at checkout
        ],
        'users' => [
            ['created_at'],    // admin customers, default sort
            ['name'],          // admin customers, sort by name
            ['date_of_birth'], // admin customers, sort by birthday
        ],
        'coupons' => [
            ['created_at'], // admin coupons, default sort
            ['ends_at'],    // admin coupons, sort by expiry
        ],
        'activity_log' => [
            ['created_at'], // admin activity log, default sort
        ],
    ];

    /**
     * Foreign keys not already covered above. MySQL and MariaDB index foreign keys
     * by themselves; SQLite and PostgreSQL do not, so these are added there only.
     */
    private const FOREIGN_KEYS = [
        'addresses' => ['user_id'],
        'carts' => ['user_id'],
        'cart_items' => ['cart_id', 'product_id'],
        'cart_item_personalizations' => ['cart_item_id'],
        'order_items' => ['order_id', 'product_id'],
        'order_item_personalizations' => ['order_item_id'],
        'payments' => ['order_id'],
        'refunds' => ['order_id'],
        'product_variants' => ['product_id'],
        'category_product' => ['product_id'],   // its primary key starts with category_id
        'collection_product' => ['product_id'], // its primary key starts with collection_id
        'coupon_product' => ['product_id'],
        'product_tag' => ['tag_id'],
        'wishlists' => ['product_id'],
        'delivery_logs' => ['order_id'],
        'delivery_pincodes' => ['delivery_partner_id'],
        'delivery_reviews' => ['delivery_partner_id'],
    ];

    public function up(): void
    {
        foreach ($this->indexes() as $table => $sets) {
            Schema::table($table, function ($blueprint) use ($table, $sets) {
                foreach ($sets as $columns) {
                    $blueprint->index($columns, $this->name($table, $columns));
                }
            });
        }
    }

    public function down(): void
    {
        foreach ($this->indexes() as $table => $sets) {
            Schema::table($table, function ($blueprint) use ($table, $sets) {
                foreach ($sets as $columns) {
                    $blueprint->dropIndex($this->name($table, $columns));
                }
            });
        }
    }

    /** @return array<string, array<int, array<int, string>>> */
    private function indexes(): array
    {
        $indexes = self::INDEXES;

        if (! in_array(DB::connection()->getDriverName(), ['mysql', 'mariadb'], true)) {
            foreach (self::FOREIGN_KEYS as $table => $columns) {
                foreach ($columns as $column) {
                    $indexes[$table][] = [$column];
                }
            }
        }

        return $indexes;
    }

    private function name(string $table, array $columns): string
    {
        return $table.'_'.implode('_', $columns).'_perf_index';
    }
};
