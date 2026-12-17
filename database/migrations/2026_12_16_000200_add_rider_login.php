<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Riders sign in to /rider with their phone number and a password the team sets. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('delivery_partners', function (Blueprint $table) {
            $table->boolean('can_login')->default(false)->after('does_open_box');
            $table->string('password')->nullable()->after('can_login');
            $table->rememberToken()->after('password');
            $table->timestamp('last_login_at')->nullable()->after('remember_token');
            $table->unique('phone');
        });

        // Who wrote a log line: the team, the rider (from the app) or the system.
        Schema::table('delivery_logs', function (Blueprint $table) {
            $table->string('source', 10)->default('team')->after('admin_id');
        });
    }

    public function down(): void
    {
        Schema::table('delivery_logs', function (Blueprint $table) {
            $table->dropColumn('source');
        });

        Schema::table('delivery_partners', function (Blueprint $table) {
            $table->dropUnique(['phone']);
            $table->dropColumn(['can_login', 'password', 'remember_token', 'last_login_at']);
        });
    }
};
