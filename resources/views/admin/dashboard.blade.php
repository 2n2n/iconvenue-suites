@extends('layouts.admin')

@section('page-title', 'Dashboard')

@section('main-content')
@if($stats['awaiting_approval'] > 0)
{{-- Past events awaiting admin approval (docs/decisions/2026-12-07-encode-past-events.md) --}}
<a href="{{ route('admin.bookings.index', ['approval' => 'pending']) }}" dusk="awaiting-approval-alert"
   class="flex items-center justify-between bg-warning/10 border border-warning/30 rounded-lg p-4 mb-6 text-warning hover:bg-warning/10 transition">
    <span><x-hi name="arrow-uturn-left" class="mr-2" /><strong>{{ $stats['awaiting_approval'] }}</strong> past {{ \Illuminate\Support\Str::plural('event', $stats['awaiting_approval']) }} encoded by staff {{ $stats['awaiting_approval'] === 1 ? 'is' : 'are' }} awaiting your approval</span>
    <span class="text-sm font-semibold">Review <x-hi name="arrow-right" class="ml-1" /></span>
</a>
@endif
<!-- Stats Cards -->
<div class="grid md:grid-cols-4 gap-6 mb-8">
    <div class="bg-surface border border-line rounded-lg shadow p-6">
        <div class="flex items-center justify-between">
            <div>
                <p class="text-fg-muted text-sm">Total Venues</p>
                <p class="text-3xl font-bold text-accent">{{ $stats['total_venues'] }}</p>
            </div>
            <x-hi name="building-office-2" class="text-accent text-4xl" />
        </div>
    </div>

    <div class="bg-surface border border-line rounded-lg shadow p-6">
        <div class="flex items-center justify-between">
            <div>
                <p class="text-fg-muted text-sm">Total Bookings</p>
                <p class="text-3xl font-bold text-accent">{{ $stats['total_bookings'] }}</p>
            </div>
            <x-hi name="calendar-days" class="text-accent text-4xl" />
        </div>
    </div>

    <div class="bg-surface border border-line rounded-lg shadow p-6">
        <div class="flex items-center justify-between">
            <div>
                <p class="text-fg-muted text-sm">Pending Bookings</p>
                <p class="text-3xl font-bold text-warning">{{ $stats['pending_bookings'] }}</p>
            </div>
            <x-hi name="clock" class="text-warning text-4xl" />
        </div>
    </div>

    <div class="bg-surface border border-line rounded-lg shadow p-6">
        <div class="flex items-center justify-between">
            <div>
                <p class="text-fg-muted text-sm">Total Revenue</p>
                <p class="text-3xl font-bold text-success">₱{{ number_format($stats['total_revenue'], 2) }}</p>
            </div>
            <x-hi name="banknotes" class="text-success text-4xl" />
        </div>
    </div>
</div>

<!-- Recent Bookings & Upcoming -->
<div class="grid md:grid-cols-2 gap-6">
    <!-- Recent Bookings -->
    <div class="bg-surface border border-line rounded-lg shadow">
        <div class="p-6 border-b">
            <h3 class="text-xl font-bold text-fg">Recent Bookings</h3>
        </div>
        <div class="p-6">
            @if($recentBookings->count() > 0)
            <div class="space-y-4">
                @foreach($recentBookings->take(5) as $booking)
                <a href="{{ route('admin.bookings.show', $booking->id) }}" class="flex justify-between items-center border-b pb-3 hover:bg-surface-sunken transition-colors duration-150 rounded px-2 py-1 -mx-2 -my-1 cursor-pointer border-l-4
                    @if($booking->status == 'confirmed') border-l-success
                    @elseif($booking->status == 'pending') border-l-warning
                    @elseif($booking->status == 'cancelled') border-l-danger
                    @else border-l-info
                    @endif">
                    <div class="flex-1">
                        <div class="flex items-center gap-2 mb-1">
                            <p class="font-semibold text-fg">{{ $booking->client_name }}</p>
                            @if($booking->venue->type === 'suite')
                                <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-info/10 text-info">
                                    <x-hi name="home-modern" class="mr-1 text-xs" />
                                    Suite
                                </span>
                            @else
                                <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-accent/10 text-accent-hover">
                                    <x-hi name="building-office-2" class="mr-1 text-xs" />
                                    Venue
                                </span>
                            @endif
                        </div>
                        <p class="text-sm text-fg-muted">{{ $booking->venue->name }}</p>
                        <p class="text-xs text-fg-muted">{{ $booking->booking_date->format('M d, Y') }}</p>
                    </div>
                    <span class="px-3 py-1 rounded-full text-xs font-semibold
                        @if($booking->status == 'confirmed') bg-success/10 text-success
                        @elseif($booking->status == 'pending') bg-warning/10 text-warning
                        @elseif($booking->status == 'cancelled') bg-danger/10 text-danger
                        @else bg-info/10 text-info
                        @endif">
                        {{ ucfirst($booking->status) }}
                    </span>
                </a>
                @endforeach
            </div>
            @else
            <p class="text-fg-muted text-center">No recent bookings</p>
            @endif
        </div>
    </div>

    <!-- Upcoming Bookings -->
    <div class="bg-surface border border-line rounded-lg shadow">
        <div class="p-6 border-b">
            <h3 class="text-xl font-bold text-fg">Upcoming Bookings</h3>
        </div>
        <div class="p-6">
            @if($upcomingBookings->count() > 0)
            <div class="space-y-4">
                @foreach($upcomingBookings as $booking)
                <a href="{{ route('admin.bookings.show', $booking->id) }}" class="flex justify-between items-center border-b pb-3 hover:bg-surface-sunken transition-colors duration-150 rounded px-2 py-1 -mx-2 -my-1 cursor-pointer border-l-4 border-l-accent">
                    <div class="flex-1">
                        <div class="flex items-center gap-2 mb-1">
                            <p class="font-semibold text-fg">{{ $booking->client_name }}</p>
                            @if($booking->venue->type === 'suite')
                                <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-info/10 text-info">
                                    <x-hi name="home-modern" class="mr-1 text-xs" />
                                    Suite
                                </span>
                            @else
                                <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-accent/10 text-accent-hover">
                                    <x-hi name="building-office-2" class="mr-1 text-xs" />
                                    Venue
                                </span>
                            @endif
                        </div>
                        <p class="text-sm text-fg-muted">{{ $booking->venue->name }}</p>
                        <p class="text-xs text-fg-muted">{{ $booking->booking_date->format('M d, Y') }}</p>
                    </div>
                    <span class="px-3 py-1 rounded-full text-xs font-semibold bg-accent/10 text-accent-hover">
                        {{ $booking->booking_date->diffForHumans() }}
                    </span>
                </a>
                @endforeach
            </div>
            @else
            <p class="text-fg-muted text-center">No upcoming bookings</p>
            @endif
        </div>
    </div>
</div>
@endsection
