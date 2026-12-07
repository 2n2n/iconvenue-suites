<?php

declare(strict_types=1);

namespace App\Models\Concerns;

use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

/**
 * Records every create, update and delete of the model in the admin Activity Log.
 *
 * A model sets `protected string $activityLogName` (its module) and can set
 * `protected array $activityLogExcept` (attributes never to log). `updated_at` is never logged.
 *
 * @see docs/decisions/2026-12-07-activity-log.md
 */
trait RecordsActivity
{
    use LogsActivity;

    public function getActivitylogOptions(): LogOptions
    {
        $except = array_merge(['updated_at'], property_exists($this, 'activityLogExcept') ? $this->activityLogExcept : []);

        return LogOptions::defaults()
            ->useLogName(property_exists($this, 'activityLogName') ? $this->activityLogName : 'default')
            ->logAll()
            ->logExcept($except)
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }
}
