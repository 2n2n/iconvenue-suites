<?php

namespace App\Models;

use App\Models\Concerns\RecordsActivity;
use Illuminate\Database\Eloquent\Model;

class ContactSetting extends Model
{
    use RecordsActivity;

    /** Activity Log module (docs/decisions/2026-12-07-activity-log.md). */
    protected string $activityLogName = 'settings';

    protected $fillable = [
        'phone', 'email', 'facebook', 'messenger',
        'whatsapp', 'address', 'business_hours', 'google_form_url',
    ];
}
