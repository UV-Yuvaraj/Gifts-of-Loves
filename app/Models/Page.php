<?php

namespace App\Models;

use App\Models\Concerns\GeneratesSlug;
use App\Models\Concerns\LogsAdminActivity;
use Illuminate\Database\Eloquent\Model;

/** About, Shipping, Refund, Privacy, Terms… */
class Page extends Model
{
    use GeneratesSlug, LogsAdminActivity;

    protected $fillable = ['title', 'slug', 'content', 'seo_title', 'seo_description', 'is_active'];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function slugSource(): string
    {
        return 'title';
    }
}
