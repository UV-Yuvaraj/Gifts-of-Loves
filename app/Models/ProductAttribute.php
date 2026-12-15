<?php

namespace App\Models;

use App\Models\Concerns\LogsAdminActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Size, Material, Gift Box… (table: attributes) */
class ProductAttribute extends Model
{
    use LogsAdminActivity;

    protected $table = 'attributes';

    protected $fillable = ['name'];

    public function values(): HasMany
    {
        return $this->hasMany(AttributeValue::class, 'attribute_id')->orderBy('sort_order');
    }
}
