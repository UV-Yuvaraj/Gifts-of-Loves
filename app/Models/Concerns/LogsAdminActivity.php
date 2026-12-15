<?php

namespace App\Models\Concerns;

use App\Models\ActivityLog;
use Illuminate\Database\Eloquent\Model;

/**
 * Records every create / update / delete made by a signed-in admin
 * in the activity_log table (ARCHITECTURE.md §7.1 and §12).
 */
trait LogsAdminActivity
{
    public static function bootLogsAdminActivity(): void
    {
        static::created(fn (Model $model) => ActivityLog::record('created', $model));
        static::updated(fn (Model $model) => ActivityLog::record('updated', $model));
        static::deleted(fn (Model $model) => ActivityLog::record('deleted', $model));
    }
}
