@extends('layouts.admin')

@section('page-title', 'Reports & Analytics')

@section('main-content')
<!-- Header -->
<div class="mb-6">
    <h1 class="text-2xl font-bold text-fg">Reports & Analytics</h1>
    <p class="text-fg-muted text-sm mt-1">Overview of bookings and revenue</p>
</div>

<!-- Date Filter -->
<div class="bg-surface border border-line rounded-lg shadow p-6 mb-6">
    <form action="{{ route('admin.reports.index') }}" method="GET" class="flex flex-wrap items-end gap-4">
        <div>
            <label class="block text-fg font-semibold mb-2">Start Date</label>
            <input type="date" name="start_date" value="{{ $startDate->format('Y-m-d') }}" 
                class="px-4 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-accent/40">
        </div>
        <div>
            <label class="block text-fg font-semibold mb-2">End Date</label>
            <input type="date" name="end_date" value="{{ $endDate->format('Y-m-d') }}" 
                class="px-4 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-accent/40">
        </div>
        <button type="submit" class="bg-accent text-on-accent px-6 py-2 rounded-lg hover:bg-accent-hover transition">
            <x-hi name="funnel" class="mr-2" />Filter
        </button>
        <a href="{{ route('admin.reports.export', ['start_date' => $startDate->format('Y-m-d'), 'end_date' => $endDate->format('Y-m-d')]) }}" 
           class="bg-success/15 border border-success/30 text-success px-6 py-2 rounded-lg hover:shadow-lg transition-all duration-200 font-semibold">
            <x-hi name="table-cells" class="mr-2" />Export to Excel
        </a>
    </form>
</div>

<!-- Statistics Cards -->
<div class="grid md:grid-cols-4 gap-6 mb-8">
    <div class="bg-surface border border-line rounded-lg shadow p-6">
        <div class="flex items-center justify-between">
            <div>
                <p class="text-fg-muted text-sm">Total Bookings</p>
                <p class="text-3xl font-bold text-accent tabular-nums">{{ number_format($bookingStats['total']) }}</p>
            </div>
            <x-hi name="calendar-days" class="text-accent text-4xl" />
        </div>
    </div>

    <div class="bg-surface border border-line rounded-lg shadow p-6">
        <div class="flex items-center justify-between">
            <div>
                <p class="text-fg-muted text-sm">Confirmed</p>
                <p class="text-3xl font-bold text-success tabular-nums">{{ number_format($bookingStats['confirmed']) }}</p>
            </div>
            <x-hi name="check-circle" class="text-success text-4xl" />
        </div>
    </div>

    <div class="bg-surface border border-line rounded-lg shadow p-6">
        <div class="flex items-center justify-between">
            <div>
                <p class="text-fg-muted text-sm">Pending</p>
                <p class="text-3xl font-bold text-warning tabular-nums">{{ number_format($bookingStats['pending']) }}</p>
            </div>
            <x-hi name="clock" class="text-warning text-4xl" />
        </div>
    </div>

    <div class="bg-surface border border-line rounded-lg shadow p-6">
        <div class="flex items-center justify-between">
            <div>
                <p class="text-fg-muted text-sm">Cancelled</p>
                <p class="text-3xl font-bold text-danger tabular-nums">{{ number_format($bookingStats['cancelled']) }}</p>
            </div>
            <x-hi name="x-circle" class="text-danger text-4xl" />
        </div>
    </div>
</div>

<!-- Revenue Statistics -->
<div class="grid md:grid-cols-2 gap-6 mb-8">
    <div class="bg-surface border border-line rounded-lg shadow p-6">
        <h3 class="text-xl font-bold mb-4 text-fg">Revenue Summary</h3>
        <div class="space-y-4">
            <div class="flex justify-between items-center border-b pb-3 gap-4">
                <span class="text-fg-muted font-medium">Total Verified Revenue</span>
                <span class="text-2xl font-bold text-success tabular-nums whitespace-nowrap">₱{{ number_format($revenueStats['total'], 2) }}</span>
            </div>
            <div class="flex justify-between items-center border-b pb-3 gap-4">
                <span class="text-fg-muted font-medium">Pending Payments</span>
                <span class="text-xl font-bold text-warning tabular-nums whitespace-nowrap">₱{{ number_format($revenueStats['pending'], 2) }}</span>
            </div>

            {{-- Breakdown by payment method --}}
            @if($revenueStats['by_method']->count() > 0)
            <div class="pt-1">
                <p class="text-xs font-semibold text-fg-muted uppercase tracking-wider mb-3">Breakdown by Payment Method</p>
                <div class="space-y-3">
                    @foreach($revenueStats['by_method'] as $item)
                    @php
                        $icons = [
                            'gcash'         => ['icon' => 'device-phone-mobile',    'color' => 'text-info',    'bg' => 'bg-info/10',    'badge' => 'bg-info/10 text-info'],
                            'paymaya'       => ['icon' => 'wallet',         'color' => 'text-success',   'bg' => 'bg-success/10',   'badge' => 'bg-success/10 text-success'],
                            'maya'          => ['icon' => 'wallet',         'color' => 'text-success',   'bg' => 'bg-success/10',   'badge' => 'bg-success/10 text-success'],
                            'cash'          => ['icon' => 'banknotes', 'color' => 'text-success', 'bg' => 'bg-success/10 border border-success/30', 'badge' => 'bg-success/15 border border-success/30 text-success', 'total' => 'bg-surface text-success border border-success/30 shadow-sm'],
                            'bank transfer' => ['icon' => 'building-library',     'color' => 'text-accent',  'bg' => 'bg-accent/10',  'badge' => 'bg-accent/10 text-accent-hover'],
                            'credit card'   => ['icon' => 'credit-card',    'color' => 'text-accent',  'bg' => 'bg-accent/10',  'badge' => 'bg-accent/10 text-accent-hover'],
                            'other'         => ['icon' => 'document-text',        'color' => 'text-fg-muted',    'bg' => 'bg-surface-sunken',    'badge' => 'bg-surface-sunken text-fg'],
                            'unspecified'   => ['icon' => 'question-mark-circle','color' => 'text-fg-subtle',    'bg' => 'bg-surface-sunken',    'badge' => 'bg-surface-sunken text-fg'],
                        ];
                        $key = strtolower(trim($item->method));
                        $style = $icons[$key] ?? ['icon' => 'document-text', 'color' => 'text-fg-muted', 'bg' => 'bg-surface-sunken', 'badge' => 'bg-surface-sunken text-fg', 'total' => 'text-fg'];
                        $isCash = $key === 'cash';
                    @endphp
                    <div class="{{ $style['bg'] }} rounded-lg px-3 py-3">
                        <div class="flex items-start justify-between gap-4">
                            <div class="flex items-start gap-2 min-w-0 flex-1">
                                <x-hi :name="$style['icon']" class="{{ $style['color'] }} mt-1 flex-shrink-0" />
                                <div class="min-w-0 flex-1">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="px-2 py-0.5 rounded-full text-xs font-bold {{ $style['badge'] }}">
                                            @if($isCash)
                                                <x-hi name="banknotes" class="mr-1" />Cash
                                            @else
                                                {{ ucwords($item->method) }}
                                            @endif
                                        </span>
                                        <span class="text-xs text-fg-muted">({{ number_format($item->count) }} payment{{ $item->count > 1 ? 's' : '' }})</span>
                                    </div>
                                    @if($item->clients->count() > 0)
                                    <div class="mt-2 space-y-1">
                                        @foreach($item->clients as $client)
                                        <div class="flex items-center justify-between gap-3 text-xs">
                                            <span class="{{ $isCash ? 'text-success' : 'text-fg' }} font-medium truncate opacity-100">{{ $client['name'] }}</span>
                                            <span class="{{ $isCash ? 'text-success font-bold bg-surface border border-line px-1.5 py-0.5 rounded' : 'text-fg' }} tabular-nums whitespace-nowrap flex-shrink-0 opacity-100">₱{{ number_format($client['amount'], 2) }}</span>
                                        </div>
                                        @endforeach
                                    </div>
                                    @endif
                                </div>
                            </div>
                            <span class="text-base font-extrabold tabular-nums whitespace-nowrap flex-shrink-0 opacity-100 px-2.5 py-1 rounded-md {{ $style['total'] ?? 'text-fg' }}">₱{{ number_format($item->total, 2) }}</span>
                        </div>
                    </div>
                    @endforeach
                </div>
            </div>
            @endif
        </div>
    </div>

    {{-- Bookings & revenue by rate source (Regular / booking platform) --}}
    <div class="bg-surface border border-line rounded-lg shadow p-6" dusk="report-by-platform">
        <h3 class="text-xl font-bold mb-1 text-fg flex items-center">
            <x-hi name="globe-alt" class="mr-2 text-accent" />
            By Booking Platform
        </h3>
        <p class="text-xs text-fg-muted mb-4">Bookings created in this period (excluding cancelled) and verified payments received, by rate source.</p>
        @if($revenueStats['by_platform']->isNotEmpty())
        <div class="overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead>
                    <tr class="text-left text-xs text-fg-muted uppercase border-b">
                        <th class="py-2 pr-4">Platform</th>
                        <th class="py-2 pr-4 text-right">Bookings</th>
                        <th class="py-2 pr-4 text-right">Booked Total</th>
                        <th class="py-2 text-right">Verified Revenue</th>
                    </tr>
                </thead>
                <tbody class="divide-y">
                    @foreach($revenueStats['by_platform'] as $row)
                    <tr dusk="report-platform-row-{{ \Illuminate\Support\Str::slug($row->label) }}">
                        <td class="py-2 pr-4 font-semibold text-fg">{{ $row->label }}</td>
                        <td class="py-2 pr-4 text-right tabular-nums">{{ number_format($row->count) }}</td>
                        <td class="py-2 pr-4 text-right tabular-nums whitespace-nowrap">₱{{ number_format($row->booked_total, 2) }}</td>
                        <td class="py-2 text-right tabular-nums whitespace-nowrap font-bold text-success">₱{{ number_format($row->revenue, 2) }}</td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @else
        <p class="text-fg-muted text-sm">No bookings in this period.</p>
        @endif
    </div>

    <div class="bg-surface border border-line rounded-lg shadow p-6">
        <h3 class="text-xl font-bold mb-4 text-fg flex items-center">
            <x-hi name="building-office-2" class="mr-2 text-accent" />
            Top Performing Venues
        </h3>
        <div class="space-y-3">
            @forelse($topVenues as $venue)
            <div class="flex justify-between items-center border-b pb-2">
                <div>
                    <p class="font-semibold text-fg">{{ $venue->name }}</p>
                    <p class="text-sm text-fg-muted">{{ $venue->bookings_count }} booking(s)</p>
                </div>
                <span class="px-3 py-1 bg-accent/10 text-accent-hover rounded-full text-sm font-semibold">
                    #{{ $loop->iteration }}
                </span>
            </div>
            @empty
            <p class="text-fg-muted text-center py-4">No venue bookings in this period</p>
            @endforelse
        </div>
    </div>
</div>

<!-- Top Suites Section -->
<div class="grid md:grid-cols-1 gap-6 mb-8">
    <div class="bg-surface border border-line rounded-lg shadow p-6">
        <h3 class="text-xl font-bold mb-4 text-fg flex items-center">
            <x-hi name="home-modern" class="mr-2 text-accent" />
            Top Performing Suites
        </h3>
        <div class="grid md:grid-cols-2 gap-4">
            @forelse($topSuites as $suite)
            <div class="flex justify-between items-center border-b pb-2">
                <div>
                    <p class="font-semibold text-fg">{{ $suite->name }}</p>
                    <p class="text-sm text-fg-muted">{{ $suite->bookings_count }} booking(s)</p>
                </div>
                <span class="px-3 py-1 bg-info/10 text-info rounded-full text-sm font-semibold">
                    #{{ $loop->iteration }}
                </span>
            </div>
            @empty
            <p class="text-fg-muted text-center py-4 col-span-2">No suite bookings in this period</p>
            @endforelse
        </div>
    </div>
</div>

<!-- Verified Payments -->
<div class="bg-surface border border-line rounded-lg shadow mb-8">
    <div class="p-6 border-b">
        <h3 class="text-xl font-bold text-fg">Payment Records</h3>
        <p class="text-sm text-fg-muted mt-1">Verified payments with client name and payment method</p>
    </div>
    <div class="overflow-x-auto">
        <table class="min-w-full">
            <thead class="bg-surface-sunken">
                <tr>
                    <th class="px-6 py-3 text-left text-xs font-medium text-fg-muted uppercase">Client</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-fg-muted uppercase">Venue/Suite</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-fg-muted uppercase">Method</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-fg-muted uppercase">Reference No.</th>
                    <th class="px-6 py-3 text-right text-xs font-medium text-fg-muted uppercase">Amount</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-fg-muted uppercase">Date</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-line">
                @forelse($verifiedPayments as $payment)
                @php
                    $methodKey = strtolower(trim($payment->payment_method ?: 'Unspecified'));
                    $isCash = $methodKey === 'cash';
                @endphp
                <tr>
                    <td class="px-6 py-4">
                        <div class="font-semibold text-fg">{{ $payment->booking->client_name ?? 'Unknown' }}</div>
                        <div class="text-xs text-fg-muted tabular-nums">{{ $payment->booking->client_phone ?? '' }}</div>
                    </td>
                    <td class="px-6 py-4 text-fg-muted">{{ $payment->booking->venue->name ?? 'N/A' }}</td>
                    <td class="px-6 py-4">
                        @if($isCash)
                        <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-bold bg-success/10 text-success">
                            <x-hi name="banknotes" class="mr-1" />Cash
                        </span>
                        @elseif($payment->payment_method)
                        <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold bg-surface-sunken text-fg">
                            {{ $payment->payment_method }}
                        </span>
                        @else
                        <span class="text-xs text-fg-subtle">Unspecified</span>
                        @endif
                    </td>
                    <td class="px-6 py-4 text-fg-muted font-mono text-sm">
                        {{ $payment->reference_number ?: '—' }}
                    </td>
                    <td class="px-6 py-4 text-right tabular-nums whitespace-nowrap">
                        <span class="inline-block font-extrabold opacity-100 {{ $isCash ? 'text-success bg-success/10 border border-success/30 px-2.5 py-1 rounded-md' : 'text-fg' }}">₱{{ number_format($payment->amount, 2) }}</span>
                    </td>
                    <td class="px-6 py-4 text-fg-muted whitespace-nowrap">{{ $payment->created_at->format('M d, Y') }}</td>
                </tr>
                @empty
                <tr>
                    <td colspan="6" class="px-6 py-4 text-center text-fg-muted">No verified payments found for this period</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<!-- Recent Bookings Table -->
<div class="bg-surface border border-line rounded-lg shadow">
    <div class="p-6 border-b">
        <h3 class="text-xl font-bold text-fg">Booking Details</h3>
    </div>
    <div class="overflow-x-auto">
        <table class="min-w-full">
            <thead class="bg-surface-sunken">
                <tr>
                    <th class="px-6 py-3 text-left text-xs font-medium text-fg-muted uppercase">ID</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-fg-muted uppercase">Client</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-fg-muted uppercase">Venue/Suite</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-fg-muted uppercase">Type</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-fg-muted uppercase">Date</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-fg-muted uppercase">Time Slot</th>
                    <th class="px-6 py-3 text-right text-xs font-medium text-fg-muted uppercase">Amount</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-fg-muted uppercase">Status</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-fg-muted uppercase">Payment</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-fg-muted uppercase">Method</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-line">
                @forelse($recentBookings as $booking)
                @php
                    $verifiedMethods = $booking->payments
                        ->where('status', 'verified')
                        ->pluck('payment_method')
                        ->filter()
                        ->unique()
                        ->values();
                @endphp
                <tr>
                    <td class="px-6 py-4 text-fg-muted tabular-nums whitespace-nowrap">#{{ $booking->id }}</td>
                    <td class="px-6 py-4">
                        <div class="font-semibold text-fg">{{ $booking->client_name }}</div>
                        <div class="text-sm text-fg-muted tabular-nums whitespace-nowrap">{{ $booking->client_phone }}</div>
                    </td>
                    <td class="px-6 py-4 text-fg-muted">{{ $booking->venue->name }}</td>
                    <td class="px-6 py-4">
                        <span class="px-3 py-1 rounded-full text-xs font-semibold
                            @if($booking->venue->type == 'venue') bg-accent/10 text-accent-hover
                            @else bg-info/10 text-info
                            @endif">
                            <x-hi :name="$booking->venue->type == 'venue' ? 'building-office-2' : 'home-modern'" class="mr-1" />
                            {{ ucfirst($booking->venue->type) }}
                        </span>
                    </td>
                    <td class="px-6 py-4 text-fg-muted whitespace-nowrap">{{ $booking->booking_date->format('M d, Y') }}</td>
                    <td class="px-6 py-4 text-fg-muted">{{ $booking->getReportTimeSlotDisplay() }}</td>
                    <td class="px-6 py-4 text-right font-semibold text-fg tabular-nums whitespace-nowrap">₱{{ number_format($booking->total_amount, 2) }}</td>
                    <td class="px-6 py-4">
                        <span class="px-3 py-1 rounded-full text-xs font-semibold
                            @if($booking->status == 'confirmed') bg-success/10 text-success
                            @elseif($booking->status == 'pending') bg-warning/10 text-warning
                            @elseif($booking->status == 'cancelled') bg-danger/10 text-danger
                            @else bg-info/10 text-info
                            @endif">
                            {{ ucfirst($booking->status) }}
                        </span>
                    </td>
                    <td class="px-6 py-4">
                        <span class="px-3 py-1 rounded-full text-xs font-semibold
                            @if($booking->payment_status == 'paid') bg-success/10 text-success
                            @elseif($booking->payment_status == 'partial') bg-warning/10 text-warning
                            @else bg-danger/10 text-danger
                            @endif">
                            {{ ucfirst($booking->payment_status) }}
                        </span>
                    </td>
                    <td class="px-6 py-4">
                        @if($verifiedMethods->isEmpty())
                        <span class="text-xs text-fg-subtle">—</span>
                        @else
                        <div class="flex flex-wrap gap-1">
                            @foreach($verifiedMethods as $method)
                            @php $isCash = strtolower(trim($method)) === 'cash'; @endphp
                            @if($isCash)
                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-bold bg-success/10 text-success">
                                <x-hi name="banknotes" class="mr-1" />Cash
                            </span>
                            @else
                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-semibold bg-surface-sunken text-fg">
                                {{ $method }}
                            </span>
                            @endif
                            @endforeach
                        </div>
                        @endif
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="10" class="px-6 py-4 text-center text-fg-muted">No bookings found for this period</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="mt-6">
    {{ $recentBookings->links() }}
</div>
@endsection
