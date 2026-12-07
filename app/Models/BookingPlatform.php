<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\RecordsActivity;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A third-party channel (Agoda, Booking.com, …) with its own suite rates.
 * "Regular rate" is not a row: a booking with no platform uses the suite's price_per_day.
 */
class BookingPlatform extends Model
{
    use RecordsActivity;

    /** Activity Log module (docs/decisions/2026-12-07-activity-log.md). */
    protected string $activityLogName = 'rates';

    protected $fillable = ['name', 'is_active', 'sort_order'];

    protected $casts = [
        'is_active' => 'boolean',
        'sort_order' => 'integer',
    ];

    public function rates(): HasMany
    {
        return $this->hasMany(SuitePlatformRate::class);
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderBy('name');
    }
}
