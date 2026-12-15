<?php

namespace App\Models;

use App\Models\Concerns\LogsAdminActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

/**
 * Simple key/value store settings (store name, GST no., WhatsApp no., COD on/off…).
 * Secret keys (Razorpay etc.) are NOT stored here: they live only in .env.
 */
class Setting extends Model
{
    use LogsAdminActivity;

    protected $fillable = ['key', 'value'];

    public const CACHE_KEY = 'settings.all';

    public const DEFAULTS = [
        'store_name' => 'Gifts of Loves',
        'store_tagline' => 'Personalized gifts, handmade with love',
        'store_email' => 'hello@giftsofloves.in',
        'store_phone' => '',
        'whatsapp_number' => '',
        'store_address' => '',
        'instagram_url' => '',
        'gst_number' => '',
        'gst_inclusive' => '1',
        'default_gst_rate' => '12',
        'cod_enabled' => '0',
        'cod_fee' => '0',
        'low_stock_threshold' => '5',
        'default_production_days' => '3',
        'order_alert_email' => '',
        'invoice_prefix' => 'GOL-INV',
        'invoice_footer' => 'Thank you for choosing Gifts of Loves. Every gift carries a story. ♥',
        'announcement_active' => '1',
        'announcement_text' => 'Free shipping on orders above ₹999 · Handmade with love in India',
        'announcement_link' => '',
        'announcement_bg' => '#9f1239',
        'email_footer' => 'Made with love by the Gifts of Loves team.',
        'email_signoff' => 'With love, Team Gifts of Loves',
    ];

    public static function get(string $key, mixed $default = null): mixed
    {
        $all = static::allCached();

        return $all[$key] ?? $default ?? static::DEFAULTS[$key] ?? null;
    }

    public static function bool(string $key): bool
    {
        return filter_var(static::get($key), FILTER_VALIDATE_BOOLEAN);
    }

    public static function allCached(): array
    {
        return Cache::rememberForever(self::CACHE_KEY, function () {
            if (! Schema::hasTable('settings')) {
                return [];
            }

            return static::query()->pluck('value', 'key')->all();
        });
    }

    /** Save one or many settings. Booleans are stored as "1" / "0". */
    public static function put(array $values): void
    {
        foreach ($values as $key => $value) {
            if (is_bool($value)) {
                $value = $value ? '1' : '0';
            }

            static::updateOrCreate(['key' => $key], ['value' => is_array($value) ? json_encode($value) : $value]);
        }

        Cache::forget(self::CACHE_KEY);
    }
}
