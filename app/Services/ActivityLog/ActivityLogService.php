<?php

declare(strict_types=1);

namespace App\Services\ActivityLog;

use App\Models\Booking;
use App\Models\BookingPlatform;
use App\Models\CarouselImage;
use App\Models\ContactSetting;
use App\Models\Payment;
use App\Models\SuitePlatformRate;
use App\Models\User;
use App\Models\Venue;
use App\Models\VenueAddon;
use App\Models\VenuePackage;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Spatie\Activitylog\Models\Activity;

/**
 * Reads the admin Activity Log: filtered lists, summary figures, severity and readable change rows.
 *
 * @see docs/decisions/2026-12-07-activity-log.md
 * @see docs/modules/activity-log.md
 */
final class ActivityLogService
{
    /** Log names (modules) and their labels, in the order the filter shows them. */
    public const MODULES = [
        'bookings' => 'Bookings',
        'payments' => 'Payments',
        'clients' => 'Clients',
        'auth' => 'Sign-ins',
        'rates' => 'Room rates',
        'venues' => 'Venues & suites',
        'addons' => 'Add-ons',
        'staff' => 'Staff',
        'settings' => 'Settings',
        'carousel' => 'Carousel',
        'reports' => 'Reports',
        'system' => 'System',
    ];

    public const SEVERITIES = ['critical', 'notice', 'info'];

    public const PER_PAGE = 50;

    private const CRITICAL_EVENTS = ['deleted', 'login_failed', 'bulk_delete'];

    private const MONEY_FIELDS = [
        'total_amount', 'original_amount', 'discount_amount', 'amount', 'rate', 'rate_per_night',
        'price_per_day', 'price_morning', 'price_afternoon', 'price_evening', 'price',
    ];

    private const HIDDEN_FIELDS = ['id', 'created_at', 'updated_at', 'deleted_at'];

    private const FIELD_LABELS = [
        'venue_id' => 'Venue/suite',
        'package_id' => 'Package',
        'booking_platform_id' => 'Platform',
        'role_id' => 'Role',
        'is_active' => 'Active',
        'booking_date' => 'Date',
        'end_date' => 'End date',
        'number_of_days' => 'Days',
        'payment_status' => 'Payment status',
        'discount_percentage' => 'Discount %',
        'stock_quantity' => 'Stock',
        'user_id' => 'Created by',
    ];

    private const DETAIL_LABELS = [
        'bookings_affected' => 'Bookings changed',
        'addon_ids' => 'Add-on IDs',
        'report' => 'Report',
        'from' => 'From',
        'to' => 'To',
        'rows' => 'Rows',
        'sent' => 'Sent',
        'failed' => 'Failed',
        'event_date' => 'Event date',
    ];

    /**
     * One page of log entries matching the filters, newest first, each turned into a display row.
     *
     * @see docs/decisions/2026-12-07-activity-log.md
     *
     * @param  array{q: ?string, module: ?string, causer: ?string, severity: ?string, from: string, to: string}  $filters
     * @return LengthAwarePaginator<int, array<string, mixed>>
     */
    public function page(array $filters): LengthAwarePaginator
    {
        $page = $this->query($filters)->paginate(self::PER_PAGE)->withQueryString();
        $this->loadSubjects($page->getCollection());

        return $page->through(fn (Activity $activity): array => $this->describe($activity));
    }

    /**
     * Every entry matching the filters, as flat CSV rows, read in chunks so a large export stays light.
     *
     * @see docs/decisions/2026-12-07-activity-log.md
     *
     * @param  array{q: ?string, module: ?string, causer: ?string, severity: ?string, from: string, to: string}  $filters
     * @return iterable<int, list<string>>
     */
    public function exportRows(array $filters): iterable
    {
        yield ['Date', 'Time', 'Who', 'Role', 'Module', 'Severity', 'Action', 'Record', 'Changes', 'IP', 'Device'];

        foreach ($this->query($filters)->lazyById(500)->chunk(500) as $chunk) {
            $activities = new EloquentCollection($chunk->all());
            $this->loadSubjects($activities);

            foreach ($activities as $activity) {
                $row = $this->describe($activity);
                yield [
                    $row['date'], $row['time'], $row['actor'], $row['role'], $row['module_label'], $row['severity'],
                    $row['action'], $row['subject'],
                    collect($row['changes'])->map(fn (array $c): string => "{$c['label']}: {$c['old']} → {$c['new']}")->implode('; '),
                    $row['ip'], $row['device'],
                ];
            }
        }
    }

    /**
     * Figures for the top of the page and the events-per-day chart over the selected range.
     *
     * @see docs/decisions/2026-12-07-activity-log.md
     *
     * @return array{events_today: int, daily_average: int, active_staff_today: int, staff_total: int, failed_sign_ins: int, payment_events_today: int, days: list<array{label: string, date: string, count: int, today: bool}>}
     */
    public function summary(string $from, string $to): array
    {
        $today = now()->toDateString();
        $start = Carbon::parse($from)->startOfDay();
        $end = Carbon::parse($to)->endOfDay();
        if ($start->diffInDays($end) > 30) {
            $start = $end->copy()->subDays(30)->startOfDay();
        }

        // DATE() works on both MariaDB and SQLite; grouping in SQL avoids loading every row.
        $counts = Activity::query()
            ->whereBetween('created_at', [$start, $end])
            ->selectRaw('DATE(created_at) as day, COUNT(*) as total')
            ->groupBy('day')
            ->pluck('total', 'day');

        $days = [];
        for ($day = $start->copy(); $day->lte($end); $day->addDay()) {
            $date = $day->toDateString();
            $days[] = [
                'label' => $date === $today ? 'Today' : $day->format('D j'),
                'date' => $date,
                'count' => (int) ($counts[$date] ?? 0),
                'today' => $date === $today,
            ];
        }

        $others = collect($days)->reject(fn (array $d): bool => $d['today']);

        return [
            'events_today' => Activity::query()->whereDate('created_at', $today)->count(),
            'daily_average' => (int) round((float) $others->avg('count')),
            'active_staff_today' => Activity::query()->whereDate('created_at', $today)
                ->where('causer_type', (new User)->getMorphClass())->distinct()->count('causer_id'),
            'staff_total' => User::query()->where('is_active', true)->count(),
            'failed_sign_ins' => Activity::query()->where('event', 'login_failed')
                ->where('created_at', '>=', now()->subDay())->count(),
            'payment_events_today' => Activity::query()->where('log_name', 'payments')
                ->whereDate('created_at', $today)->count(),
            'days' => $days,
        ];
    }

    /**
     * Everyone who can appear as "who" in the filter: staff and admins by name.
     *
     * @see docs/decisions/2026-12-07-activity-log.md
     *
     * @return Collection<int, User>
     */
    public function actors(): Collection
    {
        return User::query()->orderBy('name')->get(['id', 'name']);
    }

    /**
     * How much attention an entry needs.
     *
     * - critical: deletions, failed sign-ins, staff access or role changes.
     * - notice: status changes, rate and setting changes, bulk add-on changes.
     * - info: everything else.
     *
     * Mirrors applySeverity() so the filter and the dot on each row always agree.
     *
     * @see docs/decisions/2026-12-07-activity-log.md
     */
    public function severity(Activity $activity): string
    {
        $changed = array_keys((array) ($activity->properties['attributes'] ?? []));

        if (in_array($activity->event, self::CRITICAL_EVENTS, true)
            || ($activity->log_name === 'staff' && $activity->event === 'updated'
                && array_intersect($changed, ['is_active', 'role_id']) !== [])) {
            return 'critical';
        }

        if (in_array($activity->event, ['bulk_activate', 'bulk_deactivate'], true)
            || in_array($activity->log_name, ['rates', 'settings'], true)
            || ($activity->event === 'updated' && in_array('status', $changed, true))) {
            return 'notice';
        }

        return 'info';
    }

    /**
     * Turns an entry into what the page shows: who, what, which record, and each field's old → new value.
     *
     * @see docs/decisions/2026-12-07-activity-log.md
     *
     * @return array{id: int, date: string, day_label: string, time: string, actor: string, initials: string, role: string, is_system: bool, action: string, subject: string, subject_url: ?string, module: string, module_label: string, severity: string, changes: list<array{label: string, old: string, new: string}>, details: list<array{label: string, value: string}>, ip: string, device: string}
     */
    public function describe(Activity $activity): array
    {
        $causer = $activity->causer;
        $properties = $activity->properties;
        $actor = match (true) {
            $causer instanceof User => $causer->name,
            $activity->event === 'login_failed' => 'Unknown',
            default => 'System',
        };
        $role = match (true) {
            $causer instanceof User => $causer->isAdmin() ? 'Admin' : 'Staff',
            $activity->event === 'login_failed' => 'Not signed in',
            default => 'Scheduler',
        };
        $created = $activity->created_at ?? now();

        return [
            'id' => (int) $activity->id,
            'date' => $created->toDateString(),
            'day_label' => $this->dayLabel($created),
            'time' => $created->format('g:i A'),
            'actor' => $actor,
            'initials' => $causer instanceof User
                ? Str::upper(collect(explode(' ', $causer->name))->map(fn ($p) => Str::substr($p, 0, 1))->take(2)->implode(''))
                : ($actor === 'Unknown' ? '?' : 'SY'),
            'role' => $role,
            'is_system' => ! $causer instanceof User,
            'action' => $this->action($activity),
            'subject' => $this->subjectLabel($activity),
            'subject_url' => $activity->subject instanceof Booking ? route('admin.bookings.show', $activity->subject) : null,
            'module' => (string) $activity->log_name,
            'module_label' => self::MODULES[$activity->log_name] ?? Str::headline((string) $activity->log_name),
            'severity' => $this->severity($activity),
            'changes' => $this->changes($activity),
            'details' => collect(self::DETAIL_LABELS)
                ->filter(fn ($label, $key) => $properties->has($key))
                ->map(fn ($label, $key) => ['label' => $label, 'value' => $this->formatValue($key, $properties[$key])])
                ->values()->all(),
            'ip' => (string) ($properties['ip'] ?? ''),
            'device' => $this->device((string) ($properties['user_agent'] ?? '')),
        ];
    }

    /**
     * @param  array{q: ?string, module: ?string, causer: ?string, severity: ?string, from: string, to: string}  $filters
     */
    private function query(array $filters): Builder
    {
        $query = Activity::query()
            ->with(['causer' => fn ($q) => $q->with('role'), 'subject'])
            ->whereBetween('created_at', [Carbon::parse($filters['from'])->startOfDay(), Carbon::parse($filters['to'])->endOfDay()])
            ->latest('id');

        if ($filters['module']) {
            $query->where('log_name', $filters['module']);
        }

        if ($filters['causer'] === 'system') {
            $query->whereNull('causer_id');
        } elseif ($filters['causer']) {
            $query->where('causer_type', (new User)->getMorphClass())->where('causer_id', (int) $filters['causer']);
        }

        if ($filters['severity']) {
            $this->applySeverity($query, $filters['severity']);
        }

        if ($filters['q']) {
            $term = '%'.addcslashes($filters['q'], '%_\\').'%';
            $query->where(function (Builder $q) use ($term): void {
                $q->where('description', 'like', $term)
                    ->orWhere('properties', 'like', $term)
                    ->orWhereHasMorph('causer', [User::class], fn (Builder $u) => $u->where('name', 'like', $term)->orWhere('email', 'like', $term))
                    ->orWhereHasMorph('subject', [Booking::class], fn (Builder $b) => $b->withTrashed()
                        ->where(fn (Builder $w) => $w->where('booking_reference', 'like', $term)->orWhere('client_name', 'like', $term)))
                    ->orWhereHasMorph('subject', [Payment::class], fn (Builder $p) => $p->whereHas('booking', fn (Builder $b) => $b->withTrashed()->where('booking_reference', 'like', $term)));
            });
        }

        return $query;
    }

    /** SQL twin of severity(). JSON keys are matched as text so it runs the same on MariaDB and SQLite. */
    private function applySeverity(Builder $query, string $severity): void
    {
        $critical = function (Builder $q): void {
            $q->whereIn('event', self::CRITICAL_EVENTS)
                ->orWhere(fn (Builder $s) => $s->where('log_name', 'staff')->where('event', 'updated')
                    ->where(fn (Builder $k) => $k->where('properties', 'like', '%"attributes":{%"is_active"%')
                        ->orWhere('properties', 'like', '%"attributes":{%"role_id"%')));
        };
        $notice = function (Builder $q): void {
            $q->whereIn('event', ['bulk_activate', 'bulk_deactivate'])
                ->orWhereIn('log_name', ['rates', 'settings'])
                ->orWhere(fn (Builder $s) => $s->where('event', 'updated')->where('properties', 'like', '%"status"%'));
        };

        match ($severity) {
            'critical' => $query->where($critical),
            'notice' => $query->whereNot($critical)->where($notice),
            default => $query->whereNot($critical)->whereNot($notice),
        };
    }

    /** Eager-loads what subject labels read, so a page of entries is a fixed number of queries. */
    private function loadSubjects(EloquentCollection $activities): void
    {
        $activities->loadMorph('subject', [
            Payment::class => ['booking'],
            SuitePlatformRate::class => ['venue', 'platform'],
        ]);
    }

    private function action(Activity $activity): string
    {
        if (! in_array($activity->description, ['created', 'updated', 'deleted'], true)) {
            return (string) $activity->description;
        }

        $noun = match (true) {
            $activity->subject_type === (new Booking)->getMorphClass() => 'booking',
            $activity->subject_type === (new Payment)->getMorphClass() => 'payment',
            $activity->subject_type === (new Venue)->getMorphClass() => ($activity->subject?->type === 'suite' ? 'suite' : 'venue'),
            $activity->subject_type === (new VenuePackage)->getMorphClass() => 'package',
            $activity->subject_type === (new SuitePlatformRate)->getMorphClass() => 'room rate',
            $activity->subject_type === (new BookingPlatform)->getMorphClass() => 'booking platform',
            $activity->subject_type === (new VenueAddon)->getMorphClass() => 'add-on',
            $activity->subject_type === (new User)->getMorphClass() => 'staff account',
            $activity->subject_type === (new ContactSetting)->getMorphClass() => 'contact details',
            $activity->subject_type === (new CarouselImage)->getMorphClass() => 'carousel image',
            default => 'record',
        };

        $changed = array_keys((array) ($activity->properties['attributes'] ?? []));
        if ($activity->description === 'updated' && in_array('status', $changed, true)) {
            return "changed the status of {$noun}";
        }

        return "{$activity->description} {$noun}";
    }

    private function subjectLabel(Activity $activity): string
    {
        $subject = $activity->subject;
        $props = $activity->properties;
        $values = array_merge((array) ($props['old'] ?? []), (array) ($props['attributes'] ?? []));

        if ($activity->event === 'login_failed') {
            return (string) ($props['email'] ?? '');
        }
        if (in_array($activity->event, ['login', 'logout'], true)) {
            return '';
        }
        if ($activity->log_name === 'clients') {
            return (string) ($props['old']['client_name'] ?? $props['attributes']['client_name'] ?? 'client');
        }
        if ($activity->log_name === 'reports') {
            return ($props['report'] ?? 'Report').' report, '.($props['from'] ?? '').' to '.($props['to'] ?? '');
        }

        return match (true) {
            $subject instanceof Booking => (string) $subject->booking_reference,
            $subject instanceof Payment => '₱'.number_format((float) $subject->amount, 2).' on '.($subject->booking?->booking_reference ?? 'booking #'.$subject->booking_id),
            $subject instanceof SuitePlatformRate => ($subject->venue?->name ?? 'Suite').' · '.($subject->platform?->name ?? 'platform'),
            $subject instanceof User => (string) $subject->email,
            $subject instanceof ContactSetting => 'Contact details',
            $subject instanceof CarouselImage => (string) ($subject->title ?: 'Image #'.$subject->id),
            $subject !== null && isset($subject->name) => (string) $subject->name,
            default => (string) ($values['booking_reference'] ?? $values['name'] ?? $values['email']
                ?? ($activity->subject_id ? '#'.$activity->subject_id : '')),
        };
    }

    /** @return list<array{label: string, old: string, new: string}> */
    private function changes(Activity $activity): array
    {
        $new = (array) ($activity->properties['attributes'] ?? []);
        $old = (array) ($activity->properties['old'] ?? []);
        if ($activity->event === 'deleted' && $old === []) {
            [$old, $new] = [$new, []];
        }

        $rows = [];
        foreach (array_unique(array_merge(array_keys($old), array_keys($new))) as $field) {
            // On an update a real change always has an old value; a key missing from `old` is a DB default
            // read back after a create in the same request, not a change.
            if (in_array($field, self::HIDDEN_FIELDS, true)
                || ($activity->event === 'updated' && ! array_key_exists($field, $old))) {
                continue;
            }
            $before = $this->formatValue($field, $old[$field] ?? null);
            $after = $this->formatValue($field, $new[$field] ?? null);
            if ($before === $after) {
                continue;
            }
            $rows[] = [
                'label' => self::FIELD_LABELS[$field] ?? Str::ucfirst(str_replace('_', ' ', (string) $field)),
                'old' => $before,
                'new' => $after,
            ];
        }

        return $rows;
    }

    private function formatValue(string $field, mixed $value): string
    {
        if ($value === null || $value === '' || $value === []) {
            return '—';
        }
        if (is_bool($value)) {
            return $value ? 'Yes' : 'No';
        }
        if ($field === 'is_active' && in_array($value, [0, 1, '0', '1'], true)) {
            return (int) $value === 1 ? 'Yes' : 'No';
        }
        if (is_array($value)) {
            return Str::limit(implode(', ', array_map(fn ($v) => is_scalar($v) ? (string) $v : json_encode($v), $value)), 80);
        }
        if (str_ends_with($field, 'status') && is_string($value)) {
            return Str::headline($value);
        }
        if (in_array($field, self::MONEY_FIELDS, true) && is_numeric($value)) {
            return '₱'.number_format((float) $value, 2);
        }
        if (is_string($value) && preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}/', $value)) {
            $date = Carbon::parse($value)->timezone(config('app.timezone'));

            return $date->format('H:i:s') === '00:00:00' ? $date->format('M j, Y') : $date->format('M j, Y g:i A');
        }

        return Str::limit((string) $value, 80);
    }

    private function dayLabel(Carbon $date): string
    {
        return match (true) {
            $date->isToday() => 'Today · '.$date->format('D j M Y'),
            $date->isYesterday() => 'Yesterday · '.$date->format('D j M Y'),
            default => $date->format('l, j M Y'),
        };
    }

    /** "Chrome on Windows" from a user agent string; empty when there is none. */
    private function device(string $agent): string
    {
        if ($agent === '') {
            return '';
        }

        $browser = match (true) {
            str_contains($agent, 'Edg/') => 'Edge',
            str_contains($agent, 'Chrome/') => 'Chrome',
            str_contains($agent, 'Firefox/') => 'Firefox',
            str_contains($agent, 'Safari/') => 'Safari',
            default => 'Browser',
        };
        $os = match (true) {
            str_contains($agent, 'iPhone') || str_contains($agent, 'iPad') => 'iOS',
            str_contains($agent, 'Android') => 'Android',
            str_contains($agent, 'Windows') => 'Windows',
            str_contains($agent, 'Mac OS') => 'macOS',
            str_contains($agent, 'Linux') => 'Linux',
            default => '',
        };

        return $os === '' ? $browser : "{$browser} on {$os}";
    }
}
