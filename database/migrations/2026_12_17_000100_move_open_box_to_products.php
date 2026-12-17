<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Open-box delivery belongs to the gift, not to the rider: a photo frame can be
 * opened at the door, a sealed hamper or a cake cannot.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->boolean('open_box_allowed')->default(false)->after('allow_cod');
            // Empty = use the store's fee from Settings › Delivery.
            $table->decimal('open_box_fee', 10, 2)->nullable()->after('open_box_allowed');
        });

        Schema::table('delivery_partners', function (Blueprint $table) {
            $table->dropColumn('does_open_box');
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn(['open_box_allowed', 'open_box_fee']);
        });

        Schema::table('delivery_partners', function (Blueprint $table) {
            $table->boolean('does_open_box')->default(true);
        });
    }
};
