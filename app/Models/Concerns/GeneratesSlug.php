<?php

namespace App\Models\Concerns;

use Illuminate\Support\Str;

/**
 * Fills the "slug" column from the name (or title) when it is left empty,
 * adding -2, -3… until it is unique.
 */
trait GeneratesSlug
{
    public static function bootGeneratesSlug(): void
    {
        static::saving(function ($model) {
            if (blank($model->slug)) {
                $model->slug = static::uniqueSlug((string) $model->{$model->slugSource()}, $model->getKey());
            }
        });
    }

    public function slugSource(): string
    {
        return 'name';
    }

    public static function uniqueSlug(string $value, mixed $ignoreId = null): string
    {
        $base = Str::slug($value) ?: Str::lower(Str::random(6));
        $slug = $base;
        $i = 2;

        while (static::query()->where('slug', $slug)->when($ignoreId, fn ($q) => $q->whereKeyNot($ignoreId))->exists()) {
            $slug = "{$base}-{$i}";
            $i++;
        }

        return $slug;
    }
}
