<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Collection prices: an extra % off per product inside a collection
 * (hand-picked), or one % for the whole collection (rule-based).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('collection_product', function (Blueprint $table) {
            $table->decimal('discount_percent', 5, 2)->default(0)->after('sort_order');
        });

        Schema::table('collections', function (Blueprint $table) {
            $table->decimal('discount_percent', 5, 2)->default(0)->after('rules');
        });
    }

    public function down(): void
    {
        Schema::table('collections', function (Blueprint $table) {
            $table->dropColumn('discount_percent');
        });

        Schema::table('collection_product', function (Blueprint $table) {
            $table->dropColumn('discount_percent');
        });
    }
};
