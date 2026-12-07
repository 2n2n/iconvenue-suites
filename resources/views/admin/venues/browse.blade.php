@extends('layouts.admin')

@section('page-title', 'Manage Venue Availability')

@section('main-content')
<div class="mb-6">
    <p class="text-fg-muted">Manage the availability status of venues and their packages for customer bookings.</p>
</div>

@if(session('success'))
<div class="mb-6 bg-success/10 border border-success/30 text-success px-4 py-3 rounded">
    {{ session('success') }}
</div>
@endif

@if($venues->count() > 0)
<div class="grid md:grid-cols-2 lg:grid-cols-3 gap-6">
    @foreach($venues as $venue)
    <div class="bg-surface border border-line rounded-lg shadow-lg overflow-hidden {{ $venue->is_active ? 'border-l-4 border-success' : 'border-l-4 border-danger' }}">
        <!-- Image -->
        <div class="relative h-48 bg-surface-raised">
            @if($venue->images && count($venue->images) > 0)
            <img src="{{ \App\Helpers\ImageHelper::getImageUrl($venue->images[0]) }}" 
                 alt="{{ $venue->name }}" 
                 class="w-full h-full object-cover {{ !$venue->is_active ? 'opacity-50 grayscale' : '' }}">
            @else
            <div class="w-full h-full flex items-center justify-center bg-accent/10 {{ !$venue->is_active ? 'opacity-50 grayscale' : '' }}">
                <x-hi name="building-office-2" class="text-6xl text-accent" />
            </div>
            @endif
            
            <!-- Status Badge -->
            <div class="absolute top-3 right-3">
                <span class="px-3 py-1 {{ $venue->is_active ? 'bg-success/15 border border-success/30' : 'bg-danger/15 border border-danger/30' }} text-fg rounded-full text-xs font-semibold shadow-lg">
                    <x-hi :name="$venue->is_active ? 'check-circle' : 'x-circle'" class="mr-1" />
                    {{ $venue->is_active ? 'Available' : 'Not Available' }}
                </span>
            </div>
            
            <!-- Venue Type Badge -->
            <div class="absolute top-3 left-3">
                <span class="px-3 py-1 bg-accent text-on-accent rounded-full text-xs font-semibold shadow-lg">
                    <x-hi name="building-office-2" class="mr-1" />Venue
                </span>
            </div>
        </div>

        <!-- Content -->
        <div class="p-5">
            <div class="flex items-center justify-between mb-2">
                <h3 class="text-xl font-bold text-fg">{{ $venue->name }}</h3>
                
                <div class="flex items-center space-x-2">
                    <!-- Book Button -->
                    <a href="{{ route('admin.bookings.create', ['venue_id' => $venue->id]) }}" 
                       class="px-3 py-1 bg-accent/10 text-accent hover:bg-accent/20 rounded-full text-xs font-semibold transition-all duration-200">
                        <x-hi name="plus" class="mr-1" />
                        Book
                    </a>
                    
                    <!-- Venue Availability Toggle -->
                    <form action="{{ route('admin.venues.toggle-availability', $venue) }}" method="POST" class="inline">
                        @csrf
                        @method('PATCH')
                        <button type="submit" 
                                class="px-3 py-1 rounded-full text-xs font-semibold transition-all duration-200 {{ $venue->is_active ? 'bg-danger/10 text-danger hover:bg-danger/20' : 'bg-success/10 text-success hover:bg-success/20' }}"
                                onclick="return confirm('{{ $venue->is_active ? 'Make this venue unavailable?' : 'Make this venue available?' }}')">
                            <x-hi :name="$venue->is_active ? 'x-mark' : 'check'" class="mr-1" />
                            {{ $venue->is_active ? 'Set Unavailable' : 'Set Available' }}
                        </button>
                    </form>
                </div>
            </div>
            
            <p class="text-fg-muted text-sm mb-4 line-clamp-2">{{ $venue->description }}</p>

            <!-- Details -->
            <div class="space-y-2 mb-4">
                <div class="flex items-center text-sm text-fg-muted">
                    <x-hi name="users" class="w-5 text-accent" />
                    <span>Capacity: {{ $venue->capacity }} people</span>
                </div>
                <div class="flex items-center text-sm text-fg-muted">
                    <x-hi name="tag" class="w-5 text-accent" />
                    <span>₱{{ number_format($venue->price_per_day, 2) }}/day</span>
                </div>
            </div>

            <!-- Time-based Pricing -->
            @if($venue->price_morning || $venue->price_afternoon || $venue->price_evening)
            <div class="border-t pt-3 mb-4">
                <p class="text-xs font-semibold text-fg mb-2">Time Slot Pricing:</p>
                <div class="grid grid-cols-3 gap-2 text-xs">
                    @if($venue->price_morning)
                    <div class="text-center">
                        <p class="text-fg-muted">Morning</p>
                        <p class="font-semibold text-accent">₱{{ number_format($venue->price_morning, 0) }}</p>
                    </div>
                    @endif
                    @if($venue->price_afternoon)
                    <div class="text-center">
                        <p class="text-fg-muted">Afternoon</p>
                        <p class="font-semibold text-accent">₱{{ number_format($venue->price_afternoon, 0) }}</p>
                    </div>
                    @endif
                    @if($venue->price_evening)
                    <div class="text-center">
                        <p class="text-fg-muted">Evening</p>
                        <p class="font-semibold text-accent">₱{{ number_format($venue->price_evening, 0) }}</p>
                    </div>
                    @endif
                </div>
            </div>
            @endif

            <!-- Packages with Availability Toggle -->
            @if($venue->packages->count() > 0)
            <div class="border-t pt-3 mb-4">
                <p class="text-xs font-semibold text-fg mb-3">Event Packages:</p>
                <div class="space-y-2">
                    @foreach($venue->packages as $package)
                    <div class="flex items-center justify-between p-2 rounded {{ $package->is_active ? 'bg-success/10 border border-success/30' : 'bg-danger/10 border border-danger/30' }}">
                        <div class="flex-1">
                            <div class="flex items-center justify-between">
                                <span class="text-sm font-medium {{ $package->is_active ? 'text-success' : 'text-danger' }}">
                                    {{ $package->name }}
                                </span>
                                <span class="text-sm font-semibold {{ $package->is_active ? 'text-success' : 'text-danger' }}">
                                    ₱{{ number_format($package->price, 0) }}
                                </span>
                            </div>
                            <div class="flex items-center mt-1">
                                <span class="text-xs px-2 py-1 rounded {{ $package->is_active ? 'bg-success/10 text-success' : 'bg-danger/10 text-danger' }}">
                                    <x-hi :name="$package->is_active ? 'check-circle' : 'x-circle'" class="mr-1" />
                                    {{ $package->is_active ? 'Available' : 'Not Available' }}
                                </span>
                            </div>
                        </div>
                        
                        <!-- Package Toggle Button -->
                        <form action="{{ route('admin.venues.packages.toggle-availability', [$venue->id, $package->id]) }}" method="POST" class="ml-2">
                            @csrf
                            @method('PATCH')
                            <button type="submit" 
                                    class="px-2 py-1 rounded text-xs font-semibold transition-all duration-200 {{ $package->is_active ? 'bg-danger/10 text-danger hover:bg-danger/20' : 'bg-success/10 text-success hover:bg-success/20' }}"
                                    onclick="return confirm('{{ $package->is_active ? 'Make this package unavailable?' : 'Make this package available?' }}')">
                                <x-hi :name="$package->is_active ? 'x-mark' : 'check'" />
                            </button>
                        </form>
                    </div>
                    @endforeach
                </div>
            </div>
            @endif

            <!-- Amenities -->
            @if($venue->amenities && count($venue->amenities) > 0)
            <div class="border-t pt-3">
                <p class="text-xs font-semibold text-fg mb-2">Amenities:</p>
                <div class="flex flex-wrap gap-1">
                    @foreach($venue->amenities as $amenity)
                    <span class="px-2 py-1 bg-accent/10 text-accent rounded text-xs">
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
    <x-hi name="building-office-2" class="text-6xl text-fg-subtle mb-4" />
    <p class="text-fg-muted text-lg">No venues found.</p>
</div>
@endif
@endsection
