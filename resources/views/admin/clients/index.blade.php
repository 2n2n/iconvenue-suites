@extends('layouts.admin')

@section('page-title', 'Client Records')

@section('main-content')
<div class="mb-6 flex justify-between items-center">
    <h2 class="text-lg font-semibold text-fg">All Clients</h2>

    <form method="GET" class="flex">
        <input type="text"
               name="search"
               value="{{ $search }}"
               placeholder="Search by name, email, or phone..."
               class="px-4 py-2 border border-line-strong rounded-l-lg focus:outline-none focus:ring-2 focus:ring-accent/40 w-72">
        <button type="submit" class="bg-surface-raised text-fg px-4 py-2 rounded-r-lg hover:bg-surface-raised transition">
            <x-hi name="magnifying-glass" />
        </button>
        @if($search)
        <a href="{{ route('admin.clients.index') }}" class="ml-2 bg-surface-raised text-fg px-3 py-2 rounded-lg hover:bg-surface-raised transition">
            <x-hi name="x-mark" />
        </a>
        @endif
    </form>
</div>

<div class="bg-surface border border-line rounded-lg shadow overflow-hidden">
    <table class="min-w-full">
        <thead class="bg-surface-sunken">
            <tr>
                <th class="px-6 py-3 text-left text-xs font-medium text-fg-muted uppercase">Client</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-fg-muted uppercase">Phone</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-fg-muted uppercase">Total Bookings</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-fg-muted uppercase">Total Spent</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-fg-muted uppercase">Last Booking</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-fg-muted uppercase">Actions</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-line">
            @forelse($clients as $client)
            <tr class="hover:bg-surface-sunken transition">
                <td class="px-6 py-4">
                    <div class="font-semibold text-fg">{{ $client->client_name }}</div>
                    @if($client->hasClientEmail())
                    <div class="text-sm text-fg-muted">{{ $client->client_email }}</div>
                    @else
                    <div class="text-sm text-fg-subtle italic" dusk="client-no-email">No email</div>
                    @endif
                </td>
                <td class="px-6 py-4 text-fg-muted">{{ $client->client_phone }}</td>
                <td class="px-6 py-4">
                    <span class="bg-accent/10 text-accent text-xs font-semibold px-2 py-1 rounded-full">
                        {{ $client->total_bookings }} {{ Str::plural('booking', $client->total_bookings) }}
                    </span>
                </td>
                <td class="px-6 py-4 text-fg font-medium">
                    ₱{{ number_format($client->total_spent, 2) }}
                </td>
                <td class="px-6 py-4 text-fg-muted">
                    {{ \Carbon\Carbon::parse($client->last_booking_date)->format('M d, Y') }}
                </td>
                <td class="px-6 py-4">
                    <a href="{{ route('admin.clients.show', $client->client_key) }}" dusk="client-view-bookings"
                       class="inline-flex items-center px-3 py-2 bg-info/15 border border-info/30 text-info text-xs font-semibold rounded-lg hover:shadow-lg transition-all duration-200">
                        <x-hi name="eye" class="mr-1" />View Bookings
                    </a>
                </td>
            </tr>
            @empty
            <tr>
                <td colspan="6" class="px-6 py-8 text-center text-fg-muted">
                    <x-hi name="users" class="text-3xl mb-2 block text-fg-subtle" />
                    No clients found{{ $search ? ' for "' . $search . '"' : '' }}
                </td>
            </tr>
            @endforelse
        </tbody>
    </table>
</div>

<div class="mt-6">
    {{ $clients->appends(['search' => $search])->links() }}
</div>
@endsection
