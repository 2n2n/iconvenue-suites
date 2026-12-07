<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\ActivityLog\ActivityLogFilterRequest;
use App\Services\ActivityLog\ActivityLogService;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Admin-only Activity Log: who changed what, when, and every sign-in.
 *
 * @see docs/decisions/2026-12-07-activity-log.md
 */
final class ActivityLogController extends Controller
{
    public function __construct(private readonly ActivityLogService $log) {}

    /**
     * Shows the filtered log with summary figures and the events-per-day chart.
     *
     * @see docs/decisions/2026-12-07-activity-log.md
     */
    public function index(ActivityLogFilterRequest $request): View
    {
        $filters = $request->filters();

        return view('admin.activity-logs.index', [
            'filters' => $filters,
            'entries' => $this->log->page($filters),
            'summary' => $this->log->summary($filters['from'], $filters['to']),
            'actors' => $this->log->actors(),
            'modules' => ActivityLogService::MODULES,
        ]);
    }

    /**
     * Downloads every entry matching the current filters as CSV.
     *
     * @see docs/decisions/2026-12-07-activity-log.md
     */
    public function export(ActivityLogFilterRequest $request): StreamedResponse
    {
        $filters = $request->filters();

        return response()->streamDownload(function () use ($filters): void {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // UTF-8 BOM so Excel shows ₱ correctly
            foreach ($this->log->exportRows($filters) as $row) {
                fputcsv($out, $row);
            }
            fclose($out);
        }, "activity-log_{$filters['from']}_to_{$filters['to']}.csv", ['Content-Type' => 'text/csv']);
    }
}
