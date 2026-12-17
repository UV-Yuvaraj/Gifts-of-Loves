<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // ── Delivery profiles (our own riders / delivery partners) ──────
        Schema::create('delivery_partners', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('phone', 20);
            $table->string('email')->nullable();
            $table->string('photo')->nullable();
            $table->string('vehicle_type')->nullable();
            $table->string('vehicle_number', 20)->nullable();
            $table->boolean('is_active')->default(true);
            $table->boolean('does_open_box')->default(true);
            $table->text('notes')->nullable();
            $table->decimal('rating_avg', 3, 2)->default(0);
            $table->unsignedInteger('rating_count')->default(0);
            $table->timestamps();
        });

        // One pincode belongs to one delivery partner: orders to it are assigned automatically.
        Schema::create('delivery_pincodes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('delivery_partner_id')->constrained()->cascadeOnDelete();
            $table->string('pincode', 6)->unique();
            $table->timestamps();
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->foreignId('delivery_partner_id')->nullable()->after('payment_status')->constrained()->nullOnDelete();
            $table->string('delivery_assignment', 10)->nullable()->after('delivery_partner_id'); // auto | manual
            $table->timestamp('delivery_assigned_at')->nullable()->after('delivery_assignment');
            $table->boolean('open_box_delivery')->default(false)->after('delivery_assigned_at');
            $table->decimal('open_box_fee', 10, 2)->default(0)->after('open_box_delivery');
            $table->string('open_box_result', 12)->nullable()->after('open_box_fee'); // accepted | rejected
        });

        Schema::create('delivery_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('delivery_partner_id')->nullable()->constrained()->nullOnDelete();
            $table->string('event', 30);
            $table->text('note')->nullable();
            $table->foreignId('admin_id')->nullable()->constrained('admins')->nullOnDelete();
            $table->timestamps();
            $table->index(['delivery_partner_id', 'created_at']);
        });

        Schema::create('delivery_reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->unique()->constrained()->cascadeOnDelete();
            $table->foreignId('delivery_partner_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedTinyInteger('rating');
            $table->text('comment')->nullable();
            $table->timestamps();
        });

        // ── Customer birthdays ─────────────────────────────────────────
        Schema::table('users', function (Blueprint $table) {
            $table->date('date_of_birth')->nullable()->after('phone');
            $table->boolean('birthday_wishes')->default(true)->after('date_of_birth');
            $table->unsignedSmallInteger('last_birthday_wish_year')->nullable()->after('birthday_wishes');
        });

        // ── Admin profile: photo and phone ─────────────────────────────
        Schema::table('admins', function (Blueprint $table) {
            $table->string('avatar')->nullable()->after('email');
            $table->string('phone', 20)->nullable()->after('avatar');
        });

        // ── Coupons limited to collections ─────────────────────────────
        Schema::create('coupon_collection', function (Blueprint $table) {
            $table->foreignId('coupon_id')->constrained()->cascadeOnDelete();
            $table->foreignId('collection_id')->constrained('collections')->cascadeOnDelete();
            $table->primary(['coupon_id', 'collection_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('coupon_collection');

        Schema::table('admins', function (Blueprint $table) {
            $table->dropColumn(['avatar', 'phone']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['date_of_birth', 'birthday_wishes', 'last_birthday_wish_year']);
        });

        Schema::dropIfExists('delivery_reviews');
        Schema::dropIfExists('delivery_logs');

        Schema::table('orders', function (Blueprint $table) {
            $table->dropConstrainedForeignId('delivery_partner_id');
            $table->dropColumn(['delivery_assignment', 'delivery_assigned_at', 'open_box_delivery', 'open_box_fee', 'open_box_result']);
        });

        Schema::dropIfExists('delivery_pincodes');
        Schema::dropIfExists('delivery_partners');
    }
};
