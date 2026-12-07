@extends('layouts.admin')

@section('page-title', 'Suites Management')

@section('main-content')
<div class="mb-6 flex justify-between items-center">
    <a href="{{ route('admin.suites.create') }}" class="bg-accent text-on-accent px-6 py-3 rounded-lg hover:bg-accent-hover transition">
        <x-hi name="plus" class="mr-2" />Add New Suite
    </a>
</div>

<!-- Info Box -->
<div class="bg-info/10 border-l-4 border-info rounded-lg p-4 mb-6">
    <div class="flex items-start">
        <x-hi name="information-circle" class="text-accent text-xl mr-3 mt-1" />
        <div>
            <h3 class="font-semibold text-info mb-1">Suite Booking Information</h3>
            <p class="text-sm text-info">
                Suites use standard 22-hour booking periods with <strong>Check-in at 2:00 PM</strong> and <strong>Check-out at 12:00 PM</strong> the next day.
            </p>
        </div>
    </div>
</div>

<div class="bg-surface border border-line rounded-lg shadow overflow-hidden">
    <table class="min-w-full">
        <thead class="bg-surface-sunken">
            <tr>
                <th class="px-6 py-3 text-left text-xs font-medium text-fg-muted uppercase">Name</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-fg-muted uppercase">Room No.</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-fg-muted uppercase">Capacity</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-fg-muted uppercase">Regular Rate / Night</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-fg-muted uppercase">Status</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-fg-muted uppercase">Actions</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-line">
            @forelse($suites as $suite)
            <tr>
                <td class="px-6 py-4">
                    <div class="flex items-center">
                        <x-hi name="home-modern" class="text-accent text-xl mr-3" />
                        <div class="font-semibold text-fg">{{ $suite->name }}</div>
                    </div>
                </td>
                <td class="px-6 py-4 text-fg-muted">
                    @if($suite->room_number)
                        <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold bg-info/10 text-info">
                            <x-hi name="key" class="mr-1" />{{ $suite->room_number }}
                        </span>
                    @else
                        <span class="text-fg-subtle text-xs">—</span>
                    @endif
                </td>
                <td class="px-6 py-4 text-fg-muted">{{ $suite->capacity }} guests</td>
                <td class="px-6 py-4 text-fg-muted">₱{{ number_format($suite->price_per_day, 2) }}</td>
                <td class="px-6 py-4">
                    <span class="px-3 py-1 rounded-full text-xs font-semibold {{ $suite->is_active ? 'bg-success/10 text-success' : 'bg-danger/10 text-danger' }}">
                        {{ $suite->is_active ? 'Active' : 'Inactive' }}
                    </span>
                </td>
                <td class="px-6 py-4">
                    <div class="flex flex-wrap gap-2">
                        <!-- Book Button -->
                        <a href="{{ route('admin.bookings.create', ['venue_id' => $suite->id]) }}" 
                           class="inline-flex items-center px-3 py-2 bg-info/15 border border-info/30 text-info text-xs font-semibold rounded-lg hover:shadow-lg transition-all duration-200" 
                           title="Create Booking">
                            <x-hi name="plus" class="mr-1" />Book
                        </a>
                        
                        <!-- Availability Toggle -->
                        <form action="{{ route('admin.venues.toggle-availability', $suite) }}" method="POST" class="inline">
                            @csrf
                            @method('PATCH')
                            <button type="submit" 
                                    class="inline-flex items-center px-3 py-2 text-xs font-semibold rounded-lg transition-all duration-200 {{ $suite->is_active ? 'bg-danger/15 border border-danger/30 text-danger hover:shadow-lg' : 'bg-success/15 border border-success/30 text-success hover:shadow-lg' }}"
                                    title="{{ $suite->is_active ? 'Set Unavailable' : 'Set Available' }}"
                                    onclick="return confirm('{{ $suite->is_active ? 'Make this suite unavailable for bookings?' : 'Make this suite available for bookings?' }}')">
                                <x-hi :name="$suite->is_active ? 'x-mark' : 'check'" class="mr-1" />
                                {{ $suite->is_active ? 'Set Unavailable' : 'Set Available' }}
                            </button>
                        </form>
                        
                        <!-- Edit Button -->
                        <a href="{{ route('admin.suites.edit', $suite) }}" 
                           class="inline-flex items-center px-3 py-2 bg-info/15 border border-info/30 text-info text-xs font-semibold rounded-lg hover:shadow-lg transition-all duration-200" 
                           title="Edit Suite">
                            <x-hi name="pencil-square" class="mr-1" />Edit
                        </a>

                        <!-- Platform Rates Button -->
                        <a href="{{ route('admin.rates.index') }}#suite-{{ $suite->id }}"
                           dusk="suite-rates-{{ $suite->id }}"
                           class="inline-flex items-center px-3 py-2 bg-accent text-on-accent text-xs font-semibold rounded-lg hover:shadow-lg transition-all duration-200"
                           title="Rates per booking platform">
                            <x-hi name="tag" class="mr-1" />Rates
                        </a>
                        
                        <!-- Delete Button -->
                        <form action="{{ route('admin.suites.destroy', $suite) }}" method="POST" class="inline">
                            @csrf
                            @method('DELETE')
                            <button type="submit" 
                                    class="inline-flex items-center px-3 py-2 bg-danger/15 border border-danger/30 text-danger text-xs font-semibold rounded-lg hover:shadow-lg transition-all duration-200" 
                                    title="Delete Suite"
                                    onclick="return confirm('Permanently delete this suite? This will also delete all associated bookings. This action cannot be undone.')">
                                <x-hi name="trash" class="mr-1" />Delete
                            </button>
                        </form>
                    </div>
                </td>
            </tr>
            @empty
            <tr>
                <td colspan="6" class="px-6 py-12 text-center">
                    <x-hi name="home-modern" class="text-fg-subtle text-6xl mb-4" />
                    <p class="text-fg-muted text-xl">No suites found</p>
                    <a href="{{ route('admin.suites.create') }}" class="inline-block mt-4 bg-accent text-on-accent px-6 py-3 rounded-lg hover:bg-accent-hover transition">
                        <x-hi name="plus" class="mr-2" />Add Your First Suite
                    </a>
                </td>
            </tr>
            @endforelse
        </tbody>
    </table>
</div>

<div class="mt-6">
    {{ $suites->links() }}
</div>
@endsection
