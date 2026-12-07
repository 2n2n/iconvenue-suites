<?php

namespace App\Models;

use App\Models\Concerns\RecordsActivity;
use Illuminate\Database\Eloquent\Model;

class CarouselImage extends Model
{
    use RecordsActivity;

    /** Activity Log module (docs/decisions/2026-12-07-activity-log.md). */
    protected string $activityLogName = 'carousel';

    protected $fillable = [
        'image_path',
        'title',
        'order',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'order' => 'integer',
    ];
}
