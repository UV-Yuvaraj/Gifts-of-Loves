<?php

use App\Models\Order;
use App\Services\DeliveryDateService;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** The date we promise the customer ("Deliver by"). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->date('expected_delivery_at')->nullable()->after('delivered_at');
            $table->index('expected_delivery_at');
        });

        // Fill it in for orders that already exist.
        $dates = app(DeliveryDateService::class);

        Order::query()->with(['items.product', 'latestShipment'])->whereNull('delivered_at')->each(function (Order $order) use ($dates) {
            $order->forceFill([
                'expected_delivery_at' => $order->latestShipment?->expected_delivery_at ?? $dates->estimate($order),
            ])->saveQuietly();
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropIndex(['expected_delivery_at']);
            $table->dropColumn('expected_delivery_at');
        });
    }
};
