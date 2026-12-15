<?php

namespace App\Models;

use App\Enums\ShippingRuleType;
use App\Models\Concerns\LogsAdminActivity;
use Illuminate\Database\Eloquent\Model;

class ShippingRule extends Model
{
    use LogsAdminActivity;

    protected $fillable = ['name', 'type', 'amount', 'threshold', 'pincode_prefixes', 'sort_order', 'is_active'];

    protected $casts = [
        'type' => ShippingRuleType::class,
        'amount' => 'decimal:2',
        'threshold' => 'decimal:2',
        'pincode_prefixes' => 'array',
        'is_active' => 'boolean',
    ];
}
