<?php

namespace App\Models;

use App\Services\DeliveryAssignmentService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DeliveryPincode extends Model
{
    protected $fillable = ['delivery_partner_id', 'pincode'];

    protected static function booted(): void
    {
        // New pincode for a rider: orders already waiting for that pincode go to them.
        static::created(function (DeliveryPincode $pincode) {
            if ($pincode->partner) {
                app(DeliveryAssignmentService::class)->assignWaitingOrders($pincode->partner, [$pincode->pincode]);
            }
        });
    }

    public function partner(): BelongsTo
    {
        return $this->belongsTo(DeliveryPartner::class, 'delivery_partner_id');
    }
}
