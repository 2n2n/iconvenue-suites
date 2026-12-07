@extends('layouts.admin')

@section('page-title', 'Activity Log')

{{-- Admin-only Activity Log. @see docs/decisions/2026-12-07-activity-log.md --}}
@section('main-content')
@php
    $severityDot = ['critical' => 'bg-danger/15 border border-danger/30', 'notice' => 'bg-warning/15 border border-warning/30', 'info' => 'bg-surface-raised'];
    $severityText = ['critical' => 'Critical', 'notice' => 'Notice', 'info' => 'Info'];
    $maxDay = max(1, collect($summary['days'])->max('count'));
    $grouped = collect($entries->items())->groupBy('day_label');
    $moduleUrl = fn (?string $m) => route('admin.activity-logs.index', array_filter(array_merge($filters, ['module' => $m, 'page' => null]), fn ($v) => $v !== null && $v !== ''));
@endphp

<div class="flex flex-col lg:flex-row lg:items-end lg:justify-between gap-3 mb-5">
    <div>
        <div class="flex items-center gap-2 flex-wrap">
            <span class="text-xs font-semibold text-warning bg-warning/10 border border-warning/30 rounded-full px-3 py-0.5">Admin only</span>
            <span class="text-sm text-fg-muted">Every change and sign-in, with who did it and what changed. Kept for at least 2 years.</span>
        </div>
    </div>
    <a href="{{ route('admin.activity-logs.export', array_filter($filters)) }}" dusk="activity-export"
       class="inline-flex items-center justify-center px-4 py-2 rounded-lg bg-surface-raised text-warning text-sm font-semibold hover:bg-surface-raised">
        <x-hi name="document-arrow-down" class="mr-2" />Export CSV
    </a>
</div>

{{-- Summary figures --}}
<div class="grid grid-cols-2 lg:grid-cols-4 gap-3 mb-4">
    <div class="bg-surface rounded-lg border border-line p-4" dusk="stat-events-today">
        <div class="text-sm text-fg-muted">Events today</div>
        <div class="text-2xl font-bold">{{ number_format($summary['events_today']) }}</div>
        <div class="text-xs text-fg-muted">vs {{ $summary['daily_average'] }} a day on the other days shown</div>
    </div>
    <div class="bg-surface rounded-lg border border-line p-4">
        <div class="text-sm text-fg-muted">Staff active today</div>
        <div class="text-2xl font-bold">{{ $summary['active_staff_today'] }} <span class="text-base font-medium text-fg-muted">of {{ $summary['staff_total'] }}</span></div>
        <div class="text-xs text-fg-muted">Signed-in users who did something</div>
    </div>
    <div class="bg-surface rounded-lg border {{ $summary['failed_sign_ins'] > 0 ? 'border-danger/30' : 'border-line' }} p-4" dusk="stat-failed-sign-ins">
        <div class="text-sm text-fg-muted">Failed sign-ins (24h)</div>
        <div class="text-2xl font-bold {{ $summary['failed_sign_ins'] > 0 ? 'text-danger' : '' }}">{{ $summary['failed_sign_ins'] }}</div>
        <a href="{{ route('admin.activity-logs.index', ['module' => 'auth', 'severity' => 'critical', 'from' => now()->subDay()->toDateString(), 'to' => now()->toDateString()]) }}" class="text-xs text-warning underline" dusk="show-failed-sign-ins">Show them</a>
    </div>
    <div class="bg-surface rounded-lg border border-line p-4">
        <div class="text-sm text-fg-muted">Payment events today</div>
        <div class="text-2xl font-bold">{{ $summary['payment_events_today'] }}</div>
        <div class="text-xs text-fg-muted">Recorded, verified, rejected or deleted</div>
    </div>
</div>

{{-- Events per day --}}
<div class="bg-surface rounded-lg border border-line p-4 mb-4">
    <div class="flex justify-between flex-wrap gap-2 mb-2">
        <h2 class="font-semibold text-fg">Events per day</h2>
        <span class="text-xs text-fg-muted">{{ \Illuminate\Support\Carbon::parse($filters['from'])->format('M j') }} – {{ \Illuminate\Support\Carbon::parse($filters['to'])->format('M j, Y') }}</span>
    </div>
    <div class="overflow-x-auto">
        <div class="flex items-end gap-2 h-32" style="min-width: {{ count($summary['days']) * 36 }}px">
            @foreach($summary['days'] as $day)
                <div class="flex-1 flex flex-col justify-end h-full text-center" title="{{ $day['date'] }}: {{ $day['count'] }}">
                    <div class="text-xs font-semibold tabular-nums">{{ $day['count'] }}</div>
                    <div class="rounded-t {{ $day['today'] ? 'bg-warning/15 border border-warning/30' : 'bg-surface-raised' }}" style="height: {{ max(2, round($day['count'] / $maxDay * 96)) }}px"></div>
                </div>
            @endforeach
        </div>
        <div class="flex gap-2 border-t border-line pt-1 text-xs text-fg-muted" style="min-width: {{ count($summary['days']) * 36 }}px">
            @foreach($summary['days'] as $day)<div class="flex-1 text-center whitespace-nowrap">{{ $day['label'] }}</div>@endforeach
        </div>
    </div>
</div>

{{-- Filters --}}
<form method="GET" action="{{ route('admin.activity-logs.index') }}" class="bg-surface rounded-lg border border-line p-4 mb-3" dusk="activity-filters">
    @if($filters['module'])<input type="hidden" name="module" value="{{ $filters['module'] }}">@endif
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3">
        <div class="lg:col-span-2">
            <label for="q" class="block text-xs font-medium text-fg mb-1">Search</label>
            <input id="q" name="q" type="search" value="{{ $filters['q'] }}" placeholder="Reference, client, user or email" dusk="activity-search"
                   class="w-full border border-line-strong rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-warning/40 focus:outline-none">
        </div>
        <div>
            <label for="causer" class="block text-xs font-medium text-fg mb-1">Who</label>
            <select id="causer" name="causer" dusk="activity-causer" class="w-full border border-line-strong rounded-lg px-3 py-2 text-sm">
                <option value="">Everyone</option>
                <option value="system" @selected($filters['causer'] === 'system')>System / not signed in</option>
                @foreach($actors as $actor)
                    <option value="{{ $actor->id }}" @selected((string) $filters['causer'] === (string) $actor->id)>{{ $actor->name }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="severity" class="block text-xs font-medium text-fg mb-1">Severity</label>
            <select id="severity" name="severity" dusk="activity-severity" class="w-full border border-line-strong rounded-lg px-3 py-2 text-sm">
                <option value="">All</option>
                @foreach($severityText as $key => $label)
                    <option value="{{ $key }}" @selected($filters['severity'] === $key)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="from" class="block text-xs font-medium text-fg mb-1">From</label>
            <input id="from" name="from" type="date" value="{{ $filters['from'] }}" dusk="activity-from" class="w-full border border-line-strong rounded-lg px-3 py-2 text-sm">
        </div>
        <div>
            <label for="to" class="block text-xs font-medium text-fg mb-1">To</label>
            <input id="to" name="to" type="date" value="{{ $filters['to'] }}" dusk="activity-to" class="w-full border border-line-strong rounded-lg px-3 py-2 text-sm">
        </div>
    </div>
    @if($errors->any())
        <p class="text-sm text-danger mt-2">{{ $errors->first() }}</p>
    @endif
    <div class="flex flex-wrap items-center gap-2 mt-3">
        <button type="submit" dusk="activity-apply" class="px-4 py-2 rounded-lg bg-warning/15 border border-warning/30 text-fg text-sm font-semibold hover:bg-warning/25">Apply filters</button>
        <a href="{{ route('admin.activity-logs.index') }}" class="px-3 py-2 text-sm text-fg underline" dusk="activity-clear">Clear</a>
    </div>
</form>

<div class="flex flex-wrap gap-2 mb-3" aria-label="Modules">
    <a href="{{ $moduleUrl(null) }}" dusk="module-all"
       class="px-3 py-1.5 rounded-full text-sm border {{ ! $filters['module'] ? 'bg-surface-raised text-warning border-line-strong' : 'bg-surface border border-line text-fg border-line-strong hover:border-warning/30' }}">All</a>
    @foreach($modules as $key => $label)
        <a href="{{ $moduleUrl($key) }}" dusk="module-{{ $key }}"
           class="px-3 py-1.5 rounded-full text-sm border {{ $filters['module'] === $key ? 'bg-surface-raised text-warning border-line-strong' : 'bg-surface border border-line text-fg border-line-strong hover:border-warning/30' }}">{{ $label }}</a>
    @endforeach
</div>

{{-- Timeline --}}
<div class="bg-surface rounded-lg border border-line overflow-hidden" dusk="activity-list">
    @forelse($grouped as $day => $rows)
        <div class="px-4 py-2 bg-warning/60 border-b border-line text-sm font-semibold text-fg">{{ $day }}</div>
        @foreach($rows as $row)
            <div x-data="{ open: false }" class="border-b border-line" dusk="activity-row-{{ $row['id'] }}">
                <button type="button" @click="open = !open" :aria-expanded="open.toString()" dusk="activity-toggle-{{ $row['id'] }}"
                        class="w-full text-left grid grid-cols-[76px_minmax(0,1fr)_auto] gap-3 px-4 py-3 hover:bg-warning/40 items-start">
                    <span class="flex items-center gap-2 text-sm text-fg-muted tabular-nums whitespace-nowrap">
                        <span class="w-2 h-2 rounded-full {{ $severityDot[$row['severity']] }}" title="{{ $severityText[$row['severity']] }}"></span>{{ $row['time'] }}
                    </span>
                    <span class="min-w-0">
                        <span class="flex flex-wrap items-center gap-x-2 gap-y-1 text-sm">
                            <span class="w-6 h-6 rounded-full inline-flex items-center justify-center text-[11px] font-bold {{ $row['is_system'] ? ($row['actor'] === 'Unknown' ? 'bg-danger/10 text-danger' : 'bg-surface-raised text-fg') : 'bg-accent/10 text-accent-hover' }}">{{ $row['initials'] }}</span>
                            <strong>{{ $row['actor'] }}</strong>
                            <span class="text-xs text-fg-muted border border-line rounded px-1.5">{{ $row['role'] }}</span>
                            <span>{{ $row['action'] }}</span>
                            @if($row['subject'] !== '')<span class="font-semibold text-warning break-all">{{ $row['subject'] }}</span>@endif
                        </span>
                        @if($row['ip'] || $row['device'])
                            <span class="block text-xs text-fg-muted mt-0.5">{{ collect([$row['ip'], $row['device']])->filter()->implode(' · ') }}</span>
                        @endif
                    </span>
                    <span class="text-xs text-fg bg-surface-sunken rounded px-2 py-0.5 whitespace-nowrap">{{ $row['module_label'] }}</span>
                </button>
                <div x-show="open" style="display: none" class="mx-4 sm:ml-[104px] mb-3 p-3 bg-surface-sunken border border-line rounded-lg text-sm" dusk="activity-detail-{{ $row['id'] }}">
                    @forelse($row['changes'] as $change)
                        <div class="grid grid-cols-[minmax(110px,180px)_minmax(0,1fr)] gap-3 py-0.5">
                            <span class="text-fg-muted">{{ $change['label'] }}</span>
                            <span class="break-words"><span class="text-danger line-through">{{ $change['old'] }}</span> → <span class="text-success font-semibold">{{ $change['new'] }}</span></span>
                        </div>
                    @empty
                        @if(empty($row['details']))<p class="text-fg-muted">No field changes recorded for this entry.</p>@endif
                    @endforelse
                    @foreach($row['details'] as $detail)
                        <div class="grid grid-cols-[minmax(110px,180px)_minmax(0,1fr)] gap-3 py-0.5"><span class="text-fg-muted">{{ $detail['label'] }}</span><span>{{ $detail['value'] }}</span></div>
                    @endforeach
                    <div class="mt-2 flex flex-wrap gap-x-4 text-xs text-fg-muted">
                        <span>{{ $severityText[$row['severity']] }}</span>
                        @if($row['subject_url'])<a href="{{ $row['subject_url'] }}" class="text-warning underline">Open booking</a>@endif
                    </div>
                </div>
            </div>
        @endforeach
    @empty
        <div class="p-10 text-center text-fg-muted" dusk="activity-empty">
            No activity matches these filters.
            <a href="{{ route('admin.activity-logs.index') }}" class="text-warning font-semibold underline ml-1">Clear filters</a>
        </div>
    @endforelse
</div>

<div class="mt-4">{{ $entries->links() }}</div>
@endsection
