<?php

namespace App\Models;

use App\Models\Concerns\GeneratesSlug;
use App\Models\Concerns\LogsAdminActivity;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Category extends Model
{
    use GeneratesSlug, LogsAdminActivity;

    protected $fillable = ['parent_id', 'name', 'slug', 'image', 'description', 'sort_order', 'is_active', 'seo_title', 'seo_description'];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('sort_order');
    }

    public function products(): BelongsToMany
    {
        return $this->belongsToMany(Product::class);
    }

    public function primaryProducts(): HasMany
    {
        return $this->hasMany(Product::class, 'primary_category_id');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /** "Keychains › Photo Keychains" */
    public function getFullNameAttribute(): string
    {
        $names = [$this->name];
        $parent = $this->parent;
        $guard = 0;

        while ($parent && $guard++ < 5) {
            array_unshift($names, $parent->name);
            $parent = $parent->parent;
        }

        return implode(' › ', $names);
    }

    /** Options for selects, shown as a tree. */
    public static function treeOptions(): array
    {
        $all = static::query()->orderBy('sort_order')->orderBy('name')->get(['id', 'name', 'parent_id']);
        $byParent = $all->groupBy(fn ($c) => $c->parent_id ?? 0);
        $options = [];

        $walk = function ($parentId, $depth) use (&$walk, $byParent, &$options) {
            foreach ($byParent->get($parentId, []) as $category) {
                $options[$category->id] = str_repeat('— ', $depth).$category->name;
                $walk($category->id, $depth + 1);
            }
        };

        $walk(0, 0);

        return $options;
    }
}
