<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasDescription;
use Filament\Support\Contracts\HasLabel;

enum AdminRole: string implements HasColor, HasDescription, HasLabel
{
    case SuperAdmin = 'super_admin';
    case Manager = 'manager';
    case OrderStaff = 'order_staff';

    public function getLabel(): string
    {
        return match ($this) {
            self::SuperAdmin => 'Super Admin',
            self::Manager => 'Manager',
            self::OrderStaff => 'Order Staff',
        };
    }

    public function getDescription(): string
    {
        return match ($this) {
            self::SuperAdmin => 'Everything, including settings, staff and payment keys',
            self::Manager => 'Products, prices, discounts, orders, customers, content, reports',
            self::OrderStaff => 'Orders and delivery only',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::SuperAdmin => 'primary',
            self::Manager => 'info',
            self::OrderStaff => 'gray',
        };
    }

    /** Admin areas this role may open (ARCHITECTURE.md §3.3). */
    public function areas(): array
    {
        return match ($this) {
            self::SuperAdmin => ['*'],
            self::Manager => ['catalog', 'promotions', 'orders', 'customers', 'content', 'reports', 'reviews'],
            self::OrderStaff => ['orders'],
        };
    }
}
