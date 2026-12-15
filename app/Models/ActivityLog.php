<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Str;

class ActivityLog extends Model
{
    protected $table = 'activity_log';

    protected $fillable = ['admin_id', 'action', 'subject_type', 'subject_id', 'description', 'changes', 'ip_address'];

    protected $casts = [
        'changes' => 'array',
    ];

    /** Columns never written to the log. */
    protected const HIDDEN = ['password', 'remember_token', 'two_factor_secret', 'updated_at', 'created_at'];

    public static function record(string $action, Model $model): void
    {
        $admin = auth('admin')->user();

        if (! $admin) {
            return; // only admin-panel actions are logged
        }

        $changes = null;

        if ($action === 'updated') {
            $new = collect($model->getChanges())->except(self::HIDDEN);

            if ($new->isEmpty()) {
                return;
            }

            $changes = [
                'old' => collect($model->getOriginal())->only($new->keys())->map(fn ($v) => self::short($v))->all(),
                'new' => $new->map(fn ($v) => self::short($v))->all(),
            ];
        }

        $label = $model->getAttribute('name')
            ?? $model->getAttribute('title')
            ?? $model->getAttribute('code')
            ?? $model->getAttribute('order_number')
            ?? $model->getAttribute('key')
            ?? '#'.$model->getKey();

        static::create([
            'admin_id' => $admin->getKey(),
            'action' => $action,
            'subject_type' => $model->getMorphClass(),
            'subject_id' => $model->getKey(),
            'description' => Str::headline(class_basename($model))." “{$label}” {$action}",
            'changes' => $changes,
            'ip_address' => request()?->ip(),
        ]);
    }

    protected static function short(mixed $value): mixed
    {
        if ($value instanceof \BackedEnum) {
            return $value->value;
        }

        if (is_string($value) && mb_strlen($value) > 200) {
            return mb_substr(strip_tags($value), 0, 200).'…';
        }

        return $value;
    }

    public function admin(): BelongsTo
    {
        return $this->belongsTo(Admin::class);
    }

    public function subject(): MorphTo
    {
        return $this->morphTo();
    }
}
