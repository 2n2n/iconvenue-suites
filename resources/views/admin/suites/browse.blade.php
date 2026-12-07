@extends('layouts.admin')

@section('page-title', 'Manage Suite Availability')

@section('main-content')
<div class="mb-6">
    <p class="text-fg-muted">Manage the availability status of suites for customer bookings.</p>
</div>

@if(session('success'))
<div class="mb-6 bg-success/10 border border-success/30 text-success px-4 py-3 rounded">
    {{ session('success') }}
</div>
@endif

@if($suites->count() > 0)
<div class="grid md:grid-cols-2 lg:grid-cols-3 gap-6">
    @foreach($suites as $suite)
    <div class="bg-surface border border-line rounded-lg shadow-lg overflow-hidden {{ $suite->is_active ? 'border-l-4 border-success' : 'border-l-4 border-danger' }}">
        <!-- Image -->
        <div class="relative h-48 bg-surface-raised">
            @if($suite->images && count($suite->images) > 0)
            <img src="{{ \App\Helpers\ImageHelper::getImageUrl($suite->images[0]) }}" 
                 alt="{{ $suite->name }}" 
                 class="w-full h-full object-cover {{ !$suite->is_active ? 'opacity-50 grayscale' : '' }}">
            @else
            <div class="w-full h-full flex items-center justify-center bg-info/10 {{ !$suite->is_active ? 'opacity-50 grayscale' : '' }}">
                <x-hi name="home-modern" class="text-6xl text-info" />
            </div>
            @endif
            
            <!-- Status Badge -->
            <div class="absolute top-3 right-3">
                <span class="px-3 py-1 {{ $suite->is_active ? 'bg-success/15 border border-success/30' : 'bg-danger/15 border border-danger/30' }} text-fg rounded-full text-xs font-semibold shadow-lg">
                    <x-hi :name="$suite->is_active ? 'check-circle' : 'x-circle'" class="mr-1" />
                    {{ $suite->is_active ? 'Available' : 'Not Available' }}
                </span>
            </div>
            
            <!-- Suite Type Badge -->
            <div class="absolute top-3 left-3">
                <span class="px-3 py-1 bg-accent text-on-accent rounded-full text-xs font-semibold shadow-lg">
                    <x-hi name="home-modern" class="mr-1" />Suite
                </span>
            </div>
        </div>

        <!-- Content -->
        <div class="p-5">
            <div class="flex items-center justify-between mb-2">
                <h3 class="text-xl font-bold text-fg">{{ $suite->name }}</h3>
                
                <div class="flex items-center space-x-2">
                    <!-- Book Button -->
                    <a href="{{ route('admin.bookings.create', ['venue_id' => $suite->id]) }}" 
                       class="px-3 py-1 bg-info/10 text-accent hover:bg-info/20 rounded-full text-xs font-semibold transition-all duration-200">
                        <x-hi name="plus" class="mr-1" />
                        Book
                    </a>
                    
                    <!-- Suite Availability Toggle -->
                    <form action="{{ route('admin.venues.toggle-availability', $suite) }}" method="POST" class="inline">
                        @csrf
                        @method('PATCH')
                        <button type="submit" 
                                class="px-3 py-1 rounded-full text-xs font-semibold transition-all duration-200 {{ $suite->is_active ? 'bg-danger/10 text-danger hover:bg-danger/20' : 'bg-success/10 text-success hover:bg-success/20' }}"
                                onclick="return confirm('{{ $suite->is_active ? 'Make this suite unavailable?' : 'Make this suite available?' }}')">
                            <x-hi :name="$suite->is_active ? 'x-mark' : 'check'" class="mr-1" />
                            {{ $suite->is_active ? 'Set Unavailable' : 'Set Available' }}
                        </button>
                    </form>
                </div>
            </div>
            
            <p class="text-fg-muted text-sm mb-4 line-clamp-2">{{ $suite->description }}</p>

            <!-- Details -->
            <div class="space-y-2 mb-4">
                <div class="flex items-center text-sm text-fg-muted">
                    <x-hi name="users" class="w-5 text-accent" />
                    <span>Capacity: {{ $suite->capacity }} people</span>
                </div>
                <div class="flex items-center text-sm text-fg-muted">
                    <x-hi name="tag" class="w-5 text-accent" />
                    <span>₱{{ number_format($suite->price_per_day, 2) }}/22 hours</span>
                </div>
                <div class="flex items-center text-sm text-fg-muted">
                    <x-hi name="clock" class="w-5 text-accent" />
                    <span>Check-in: 2PM | Check-out: 12PM</span>
                </div>
            </div>

            <!-- Amenities -->
            @if($suite->amenities && count($suite->amenities) > 0)
            <div class="border-t pt-3">
                <p class="text-xs font-semibold text-fg mb-2">Amenities:</p>
                <div class="flex flex-wrap gap-1">
                    @foreach($suite->amenities as $amenity)
                    <span class="px-2 py-1 bg-info/10 text-accent rounded text-xs">
                        {{ $amenity }}
                    </span>
                    @endforeach
                </div>
            </div>
            @endif
        </div>
    </div>
    @endforeach
</div>
@else
<div class="bg-surface border border-line rounded-lg shadow p-12 text-center">
    <x-hi name="home-modern" class="text-6xl text-fg-subtle mb-4" />
    <p class="text-fg-muted text-lg">No suites found.</p>
</div>
@endif
@endsection
