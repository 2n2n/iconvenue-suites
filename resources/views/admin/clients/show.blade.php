@extends('layouts.admin')

@section('page-title', 'Client – ' . $client['name'])

@section('main-content')
<div class="mb-6 flex items-center justify-between">
    <a href="{{ route('admin.clients.index') }}" class="text-fg-muted hover:text-fg flex items-center gap-2">
        <x-hi name="arrow-left" /> Back to Clients
    </a>
</div>

@if(session('success'))
<div class="mb-4 bg-success/10 border border-success/30 text-success px-4 py-3 rounded-lg">
    {{ session('success') }}
</div>
@endif

{{-- Client Info Card --}}
<div class="bg-surface border border-line rounded-lg shadow p-6 mb-6 flex items-center gap-6">
    <div class="w-16 h-16 rounded-full bg-accent/10 flex items-center justify-center text-accent text-2xl font-bold">
        {{ strtoupper(substr($client['name'], 0, 1)) }}
    </div>
    <div>
        <h2 class="text-xl font-bold text-fg" dusk="client-name">{{ $client['name'] }}</h2>
        <div class="text-sm text-fg-muted mt-1" dusk="client-email-line">
            <x-hi name="envelope" class="mr-1" />{{ $client['email'] ?? 'No email' }}
        </div>
        <div class="text-sm text-fg-muted mt-1" dusk="client-phone-line">
            <x-hi name="phone" class="mr-1" />{{ $client['phone'] }}
        </div>
    </div>
    <div class="ml-auto flex flex-col items-end gap-3">
        <div class="text-right">
            <div class="text-2xl font-bold text-accent">{{ $bookings->count() }}</div>
            <div class="text-sm text-fg-muted">Total Bookings</div>
            <div class="text-lg font-semibold text-fg mt-1">
                ₱{{ number_format($bookings->sum('total_amount'), 2) }}
            </div>
            <div class="text-sm text-fg-muted">Total Spent</div>
        </div>
        @if(auth()->user()->isAdmin())
        <button onclick="document.getElementById('editModal').classList.remove('hidden')" dusk="client-edit"
                class="inline-flex items-center px-4 py-2 bg-accent text-on-accent text-sm font-semibold rounded-lg hover:shadow-lg transition-all duration-200">
            <x-hi name="pencil-square" class="mr-2" />Edit Client
        </button>
        @endif
    </div>
</div>

{{-- Bookings Table --}}
<div class="bg-surface border border-line rounded-lg shadow overflow-hidden">
    <div class="px-6 py-4 border-b border-line">
        <h3 class="font-semibold text-fg">Booking History</h3>
    </div>
    <table class="min-w-full">
        <thead class="bg-surface-sunken">
            <tr>
                <th class="px-6 py-3 text-left text-xs font-medium text-fg-muted uppercase">Reference</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-fg-muted uppercase">Venue</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-fg-muted uppercase">Date</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-fg-muted uppercase">Amount</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-fg-muted uppercase">Status</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-fg-muted uppercase">Payment</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-fg-muted uppercase">Actions</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-line">
            @foreach($bookings as $booking)
            <tr class="hover:bg-surface-sunken transition">
                <td class="px-6 py-4">
                    <span class="font-mono text-sm font-semibold text-accent bg-accent/10 px-2 py-1 rounded">
                        {{ $booking->booking_reference }}
                    </span>
                </td>
                <td class="px-6 py-4 text-fg">
                    <div>{{ $booking->venue->name }}</div>
                    @if($booking->package)
                    <div class="text-xs text-accent mt-1">
                        <x-hi name="cube" class="mr-1" />{{ $booking->package->name }}
                    </div>
                    @endif
                </td>
                <td class="px-6 py-4 text-fg-muted">{{ $booking->booking_date->format('M d, Y') }}</td>
                <td class="px-6 py-4 text-fg font-medium">₱{{ number_format($booking->total_amount, 2) }}</td>
                <td class="px-6 py-4">
                    <span class="px-3 py-1 rounded-full text-xs font-semibold
                        @if($booking->status == 'confirmed') bg-success/10 text-success
                        @elseif($booking->status == 'pending') bg-warning/10 text-warning
                        @elseif($booking->status == 'cancelled') bg-danger/10 text-danger
                        @elseif($booking->status == 'completed') bg-accent/10 text-accent-hover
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
                    <a href="{{ route('admin.bookings.show', $booking) }}"
                       class="inline-flex items-center px-3 py-2 bg-info/15 border border-info/30 text-info text-xs font-semibold rounded-lg hover:shadow-lg transition-all duration-200">
                        <x-hi name="eye" class="mr-1" />View
                    </a>
                </td>
            </tr>
            @endforeach
        </tbody>
    </table>
</div>

{{-- Edit Client Modal (Admin only) --}}
@if(auth()->user()->isAdmin())
<div id="editModal" dusk="client-edit-modal" class="hidden fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50">
    <div class="bg-surface border border-line rounded-xl shadow-xl w-full max-w-md mx-4">
        <div class="flex items-center justify-between px-6 py-4 border-b border-line">
            <h3 class="text-lg font-semibold text-fg">Edit Client Info</h3>
            <button onclick="document.getElementById('editModal').classList.add('hidden')"
                    class="text-fg-subtle hover:text-fg-muted text-xl leading-none">&times;</button>
        </div>
        <form action="{{ route('admin.clients.update', $client['key']) }}" method="POST" class="px-6 py-5 space-y-4">
            @csrf
            @method('PUT')
            <div>
                <label class="block text-sm font-medium text-fg mb-1">Full Name</label>
                <input type="text" name="client_name" value="{{ old('client_name', $client['name']) }}"
                       dusk="client-edit-name" required
                       class="w-full px-4 py-2 border border-line-strong rounded-lg focus:outline-none focus:ring-2 focus:ring-accent/40">
                @error('client_name')<p class="text-danger text-xs mt-1">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="block text-sm font-medium text-fg mb-1">Email Address (optional)</label>
                <input type="email" name="client_email" value="{{ old('client_email', $client['email']) }}"
                       dusk="client-edit-email"
                       class="w-full px-4 py-2 border border-line-strong rounded-lg focus:outline-none focus:ring-2 focus:ring-accent/40">
                <p class="text-xs text-fg-muted mt-1">Needed for booking confirmation, payment and reminder emails.</p>
                @error('client_email')<p class="text-danger text-xs mt-1">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="block text-sm font-medium text-fg mb-1">Phone Number</label>
                <input type="text" name="client_phone" value="{{ old('client_phone', $client['phone']) }}"
                       dusk="client-edit-phone" required
                       class="w-full px-4 py-2 border border-line-strong rounded-lg focus:outline-none focus:ring-2 focus:ring-accent/40">
                @error('client_phone')<p class="text-danger text-xs mt-1">{{ $message }}</p>@enderror
            </div>
            <p class="text-xs text-fg-subtle">This will update the client info across all their bookings.</p>
            <div class="flex justify-end gap-3 pt-2">
                <button type="button"
                        onclick="document.getElementById('editModal').classList.add('hidden')"
                        class="px-4 py-2 bg-surface-sunken text-fg rounded-lg hover:bg-surface-raised transition text-sm">
                    Cancel
                </button>
                <button type="submit" dusk="client-edit-save"
                        class="px-4 py-2 bg-accent text-on-accent rounded-lg hover:shadow-lg transition text-sm font-semibold">
                    Save Changes
                </button>
            </div>
        </form>
    </div>
</div>

{{-- Re-open modal on validation error --}}
@if($errors->any())
<script>document.getElementById('editModal').classList.remove('hidden');</script>
@endif
@endif

@endsection
