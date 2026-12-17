<?php

use App\Enums\AdminRole;
use App\Enums\OrderStatus;
use App\Models\Admin;
use App\Models\Order;
use App\Services\OrderStatusService;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

use function Laravel\Prompts\password;
use function Laravel\Prompts\select;
use function Laravel\Prompts\text;

Artisan::command('admin:create', function () {
    $name = text('Name', required: true);
    $email = text('Email', required: true, validate: fn ($v) => Admin::where('email', $v)->exists() ? 'That email is already an admin.' : null);
    $role = select('Role', collect(AdminRole::cases())->mapWithKeys(fn ($r) => [$r->value => $r->getLabel()])->all(), default: AdminRole::SuperAdmin->value);
    $pass = password('Password (min 8 characters)', required: true, validate: fn ($v) => strlen($v) < 8 ? 'Use at least 8 characters.' : null);

    Admin::create(['name' => $name, 'email' => $email, 'role' => $role, 'password' => $pass, 'is_active' => true]);

    $this->info("Admin {$email} created. Sign in at ".url('/admin'));
})->purpose('Create an admin panel user');

// Unpaid orders release their stock after 30 minutes (ARCHITECTURE.md §7.5).
Artisan::command('orders:release-unpaid', function (OrderStatusService $statuses) {
    $count = 0;

    Order::query()
        ->where('status', OrderStatus::PendingPayment)
        ->where('created_at', '<', now()->subMinutes(30))
        ->each(function (Order $order) use ($statuses, &$count) {
            $statuses->transition($order, OrderStatus::PaymentFailed, 'Payment not completed within 30 minutes.', notify: false);
            $count++;
        });

    $this->info("Released {$count} unpaid order(s).");
})->purpose('Mark unpaid orders as failed and release their stock');

Schedule::command('orders:release-unpaid')->everyFiveMinutes();

Artisan::command('customers:birthday-wishes', function (\App\Services\BirthdayWishService $wishes) {
    ['sent' => $sent, 'skipped' => $skipped] = $wishes->sendForToday();
    $this->info("Birthday wishes sent: {$sent}".($skipped ? ", skipped: {$skipped} (no email/phone for the chosen channel, or SMS not configured)" : ''));
})->purpose('Send today’s automatic birthday wishes');

Schedule::command('customers:birthday-wishes')->dailyAt('09:00');
