<?php

declare(strict_types=1);

namespace App\Http\Requests\ActivityLog;

use App\Services\ActivityLog\ActivityLogService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Filters for the admin Activity Log list and its CSV export. The route already sits in the admin-only group.
 *
 * @see docs/decisions/2026-12-07-activity-log.md
 */
final class ActivityLogFilterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->isAdmin();
    }

    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:100'],
            'module' => ['nullable', Rule::in(array_keys(ActivityLogService::MODULES))],
            'causer' => ['nullable', 'string', 'max:20'],
            'severity' => ['nullable', Rule::in(ActivityLogService::SEVERITIES)],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
        ];
    }

    /**
     * The validated filters, with the date range defaulting to the last 7 days (today included).
     *
     * @see docs/decisions/2026-12-07-activity-log.md
     *
     * @return array{q: ?string, module: ?string, causer: ?string, severity: ?string, from: string, to: string}
     */
    public function filters(): array
    {
        $data = $this->validated();

        return [
            'q' => isset($data['q']) ? trim($data['q']) : null,
            'module' => $data['module'] ?? null,
            'causer' => $data['causer'] ?? null,
            'severity' => $data['severity'] ?? null,
            'from' => $data['from'] ?? now()->subDays(6)->toDateString(),
            'to' => $data['to'] ?? now()->toDateString(),
        ];
    }
}
