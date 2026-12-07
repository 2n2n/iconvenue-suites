@extends('layouts.admin')

@section('page-title', 'Venues Management')

@section('main-content')
<div class="mb-6 flex justify-between items-center">
    <div class="flex space-x-4">
        <a href="{{ route('admin.venues.create') }}" class="bg-accent text-on-accent px-6 py-3 rounded-lg hover:bg-accent-hover transition">
            <x-hi name="plus" class="mr-2" />Add New Venue
        </a>
    </div>
</div>

<!-- Info Box -->
<div class="bg-accent/10 border-l-4 border-accent rounded-lg p-4 mb-6">
    <div class="flex items-start">
        <x-hi name="information-circle" class="text-accent text-xl mr-3 mt-1" />
        <div>
            <h3 class="font-semibold text-accent-hover mb-1">Venues Management</h3>
            <p class="text-sm text-accent-hover">
                Manage all <strong>Venues</strong> here. You can create event packages (Birthday, Wedding, Corporate, etc.) with custom pricing per venue.
            </p>
        </div>
    </div>
</div>

<div class="bg-surface border border-line rounded-lg shadow overflow-hidden">
    <table class="min-w-full">
        <thead class="bg-surface-sunken">
            <tr>
                <th class="px-6 py-3 text-left text-xs font-medium text-fg-muted uppercase">Name</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-fg-muted uppercase">Capacity</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-fg-muted uppercase">Price/Day</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-fg-muted uppercase">Status</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-fg-muted uppercase">Actions</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-line">
            @forelse($venues as $venue)
            <tr>
                <td class="px-6 py-4">
                    <div class="flex items-center">
                        <x-hi name="building-office-2" class="text-accent text-xl mr-3" />
                        <div class="font-semibold text-fg">{{ $venue->name }}</div>
                    </div>
                </td>
                <td class="px-6 py-4 text-fg-muted">{{ $venue->capacity }} guests</td>
                <td class="px-6 py-4 text-fg-muted">₱{{ number_format($venue->price_per_day, 2) }}</td>
                <td class="px-6 py-4">
                    <span class="px-3 py-1 rounded-full text-xs font-semibold {{ $venue->is_active ? 'bg-success/10 text-success' : 'bg-danger/10 text-danger' }}">
                        {{ $venue->is_active ? 'Active' : 'Inactive' }}
                    </span>
                </td>
                <td class="px-6 py-4">
                    <div class="flex flex-wrap gap-2">
                        <!-- Book Button -->
                        <a href="{{ route('admin.bookings.create', ['venue_id' => $venue->id]) }}" 
                           class="inline-flex items-center px-3 py-2 bg-accent text-on-accent text-xs font-semibold rounded-lg hover:shadow-lg transition-all duration-200" 
                           title="Create Booking">
                            <x-hi name="plus" class="mr-1" />Book
                        </a>
                        
                        <!-- Availability Toggle -->
                        <form action="{{ route('admin.venues.toggle-availability', $venue) }}" method="POST" class="inline">
                            @csrf
                            @method('PATCH')
                            <button type="submit" 
                                    class="inline-flex items-center px-3 py-2 text-xs font-semibold rounded-lg transition-all duration-200 {{ $venue->is_active ? 'bg-danger/15 border border-danger/30 text-danger hover:shadow-lg' : 'bg-success/15 border border-success/30 text-success hover:shadow-lg' }}"
                                    title="{{ $venue->is_active ? 'Set Unavailable' : 'Set Available' }}"
                                    onclick="return confirm('{{ $venue->is_active ? 'Make this venue unavailable for bookings?' : 'Make this venue available for bookings?' }}')">
                                <x-hi :name="$venue->is_active ? 'x-mark' : 'check'" class="mr-1" />
                                {{ $venue->is_active ? 'Set Unavailable' : 'Set Available' }}
                            </button>
                        </form>
                        
                        <!-- Edit Button -->
                        <a href="{{ route('admin.venues.edit', $venue) }}" 
                           class="inline-flex items-center px-3 py-2 bg-info/15 border border-info/30 text-info text-xs font-semibold rounded-lg hover:shadow-lg transition-all duration-200" 
                           title="Edit Venue">
                            <x-hi name="pencil-square" class="mr-1" />Edit
                        </a>
                        
                        <!-- Manage Packages Button -->
                        <a href="{{ route('admin.venues.packages', $venue) }}" 
                           class="inline-flex items-center px-3 py-2 bg-accent text-on-accent text-xs font-semibold rounded-lg hover:shadow-lg transition-all duration-200" 
                           title="Manage Event Packages">
                            <x-hi name="archive-box" class="mr-1" />Packages
                        </a>
                        
                        <!-- Delete Button -->
                        <form action="{{ route('admin.venues.destroy', $venue) }}" method="POST" class="inline">
                            @csrf
                            @method('DELETE')
                            <button type="submit" 
                                    class="inline-flex items-center px-3 py-2 bg-danger/15 border border-danger/30 text-danger text-xs font-semibold rounded-lg hover:shadow-lg transition-all duration-200" 
                                    title="Delete Venue"
                                    onclick="return confirm('Permanently delete this venue? This will also delete all associated bookings and packages. This action cannot be undone.')">
                                <x-hi name="trash" class="mr-1" />Delete
                            </button>
                        </form>
                    </div>
                </td>
            </tr>
            @empty
            <tr>
                <td colspan="5" class="px-6 py-12 text-center">
                    <x-hi name="building-office-2" class="text-fg-subtle text-6xl mb-4" />
                    <p class="text-fg-muted text-xl">No venues found</p>
                    <a href="{{ route('admin.venues.create') }}" class="inline-block mt-4 bg-accent text-on-accent px-6 py-3 rounded-lg hover:bg-accent-hover transition">
                        <x-hi name="plus" class="mr-2" />Add Your First Venue
                    </a>
                </td>
            </tr>
            @endforelse
        </tbody>
    </table>
</div>

<div class="mt-6">
    {{ $venues->links() }}
</div>
@endsection
