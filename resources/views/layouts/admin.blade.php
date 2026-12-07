@extends('layouts.app')

@section('content')
{{-- Admin shell: compact sidebar, 56px header, token palette, Heroicons.
     @see docs/decisions/2026-12-07-saas-design-tokens.md --}}
<div class="flex min-h-screen">
    <!-- Sidebar -->
    <aside class="w-56 bg-canvas border-r border-line sticky top-0 h-screen overflow-y-auto flex-shrink-0 flex flex-col">
        <div class="h-14 px-4 flex items-center gap-2.5 border-b border-line">
            <img src="{{ asset('images/logo.jpg') }}" alt="Icon Venue & Suites" class="size-7 rounded-md object-cover">
            <div class="min-w-0">
                <p class="text-sm font-semibold text-fg truncate">Icon Venue &amp; Suites</p>
                <p class="text-xs text-fg-subtle">{{ ucfirst(auth()->user()->role->name) }}</p>
            </div>
        </div>
        <nav class="px-2 py-3 flex flex-col gap-0.5" aria-label="Main">
            <x-admin.nav-link :href="route('admin.dashboard')" icon="chart-bar-square" :active="request()->routeIs('admin.dashboard')">Dashboard</x-admin.nav-link>
            <x-admin.nav-link :href="route('admin.bookings.index')" icon="calendar-days" :active="request()->routeIs('admin.bookings.index') || request()->routeIs('admin.bookings.show') || request()->routeIs('admin.bookings.edit')">Bookings</x-admin.nav-link>
            <x-admin.nav-link :href="route('admin.bookings.create')" icon="plus-circle" :active="request()->routeIs('admin.bookings.create')">New Booking</x-admin.nav-link>
            <x-admin.nav-link :href="route('admin.clients.index')" icon="user-group" :active="request()->routeIs('admin.clients.*')">Clients</x-admin.nav-link>
            <x-admin.nav-link :href="route('admin.payments.index')" icon="banknotes" :active="request()->routeIs('admin.payments.*')">Payments</x-admin.nav-link>

            @if(!auth()->user()->isAdmin())
            <p class="px-2.5 mt-4 mb-1 text-xs font-medium text-fg-subtle uppercase tracking-wider">Browse</p>
            <x-admin.nav-link :href="route('admin.venues.browse')" icon="building-office-2" :active="request()->routeIs('admin.venues.browse')">Manage Venues</x-admin.nav-link>
            <x-admin.nav-link :href="route('admin.suites.browse')" icon="home-modern" :active="request()->routeIs('admin.suites.browse')">Manage Suites</x-admin.nav-link>
            @endif

            @if(auth()->user()->isAdmin())
            <p class="px-2.5 mt-4 mb-1 text-xs font-medium text-fg-subtle uppercase tracking-wider">Admin Only</p>
            <x-admin.nav-link :href="route('admin.venues.index')" icon="building-office-2" :active="request()->routeIs('admin.venues.*') && request()->get('type') != 'suite'">Venues</x-admin.nav-link>
            <x-admin.nav-link :href="route('admin.suites.index')" icon="home-modern" :active="request()->routeIs('admin.suites.*')">Suites</x-admin.nav-link>
            <x-admin.nav-link :href="route('admin.rates.index')" dusk="nav-room-rates" icon="tag" :active="request()->routeIs('admin.rates.*') || request()->routeIs('admin.booking-platforms.*')">Room Rates</x-admin.nav-link>
            <x-admin.nav-link :href="route('admin.staff.index')" icon="users" :active="request()->routeIs('admin.staff.*')">Staff</x-admin.nav-link>
            <x-admin.nav-link :href="route('admin.reports.index')" icon="document-chart-bar" :active="request()->routeIs('admin.reports.*')">Reports</x-admin.nav-link>
            <x-admin.nav-link :href="route('admin.settings.index')" icon="cog-6-tooth" :active="request()->routeIs('admin.settings.*')">Settings</x-admin.nav-link>
            <x-admin.nav-link :href="route('admin.carousel.index')" icon="photo" :active="request()->routeIs('admin.carousel.*')">Carousel</x-admin.nav-link>
            <x-admin.nav-link :href="route('admin.addons.index')" icon="squares-plus" :active="request()->routeIs('admin.addons.*')">Add-ons</x-admin.nav-link>
            <x-admin.nav-link :href="route('admin.activity-logs.index')" dusk="nav-activity-log" icon="clipboard-document-list" :active="request()->routeIs('admin.activity-logs.*')">Activity Log</x-admin.nav-link>
            @endif
        </nav>
    </aside>

    <!-- Main Content -->
    <div class="flex-1 flex flex-col min-w-0">
        <!-- Top Bar -->
        <header class="h-14 px-6 flex items-center justify-between gap-4 bg-surface-sunken border-b border-line sticky top-0 z-30">
            <div class="min-w-0">
                <h1 class="text-xl font-semibold text-fg truncate">@yield('page-title')</h1>
                <p class="text-xs text-fg-subtle">Welcome back, {{ auth()->user()->name }}</p>
            </div>

            <!-- Profile Dropdown -->
            <div class="relative" x-data="{ open: false }">
                <button type="button" @click="open = !open" dusk="profile-menu" class="flex items-center gap-2 h-9 pl-1 pr-2 rounded-lg hover:bg-accent/10 transition-colors">
                    @if(auth()->user()->profile_image)
                    <img src="{{ asset('storage/' . auth()->user()->profile_image) }}"
                         alt="Profile"
                         class="size-7 rounded-full object-cover border border-line-strong">
                    @else
                    <span class="size-7 rounded-full bg-surface-raised border border-line-strong flex items-center justify-center text-xs font-semibold text-accent-hover">
                        {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
                    </span>
                    @endif
                    <span class="text-left leading-tight hidden sm:block">
                        <span class="block text-sm font-medium text-fg">{{ auth()->user()->name }}</span>
                        <span class="block text-xs text-fg-subtle">{{ ucfirst(auth()->user()->role->name) }}</span>
                    </span>
                    <x-heroicon-o-chevron-down class="size-3.5 text-fg-subtle" />
                </button>

                <!-- Dropdown Menu -->
                <div x-show="open"
                     @click.away="open = false"
                     x-transition:enter="transition ease-out duration-100"
                     x-transition:enter-start="opacity-0 scale-95"
                     x-transition:enter-end="opacity-100 scale-100"
                     x-transition:leave="transition ease-in duration-75"
                     x-transition:leave-start="opacity-100 scale-100"
                     x-transition:leave-end="opacity-0 scale-95"
                     class="absolute right-0 mt-1.5 w-56 bg-surface-raised border border-line rounded-xl shadow-xl p-1 z-50"
                     style="display: none;">

                    <div class="px-2.5 py-2 border-b border-line mb-1">
                        <p class="text-sm font-medium text-fg truncate">{{ auth()->user()->name }}</p>
                        <p class="text-xs text-fg-subtle truncate">{{ auth()->user()->email }}</p>
                    </div>

                    <a href="{{ route('admin.profile.edit') }}"
                       class="flex items-center gap-2.5 h-8 px-2.5 rounded-lg text-sm text-fg-muted hover:bg-accent/10 hover:text-fg">
                        <x-heroicon-o-user-circle class="size-4" />
                        <span>My Profile</span>
                    </a>

                    <form action="{{ route('logout') }}" method="POST">
                        @csrf
                        <button type="submit" dusk="logout-button"
                                class="btn-plain w-full flex items-center gap-2.5 h-8 px-2.5 rounded-lg text-sm text-danger hover:bg-danger/10">
                            <x-heroicon-o-arrow-right-start-on-rectangle class="size-4" />
                            <span>Logout</span>
                        </button>
                    </form>
                </div>
            </div>
        </header>

        <!-- Page Content -->
        <main class="flex-1 overflow-x-hidden p-6">
            <div class="fade-in">
                @yield('main-content')
            </div>
        </main>
    </div>

    <!-- Floating Price Display (Only for booking pages) -->
    @if(request()->routeIs('admin.bookings.create') && request()->filled('booking_date') && request()->filled('venue_id'))
    <div id="floatingPriceDisplay" class="floating-price-widget hidden">
        <div class="price-card bg-surface-raised border border-line-strong rounded-xl p-4 shadow-xl">
            <div class="text-center mb-4">
                <p class="text-xs font-medium uppercase tracking-wider text-fg-subtle mb-1">Estimated Price</p>
                <p class="text-2xl font-semibold text-fg tabular-nums" id="floatingDisplayPrice">₱0.00</p>
                <p class="text-xs text-fg-muted mt-0.5" id="floatingPriceDescription">Full day rental</p>
            </div>
            
            <!-- Price Breakdown -->
            <div id="floatingPriceBreakdown" class="border-t border-line pt-3 space-y-2 text-sm">
                <!-- Venue Price -->
                <div class="flex justify-between items-center">
                    <span class="text-fg-muted" id="floatingVenueLabel">Venue</span>
                    <span class="font-medium text-fg tabular-nums" id="floatingVenuePrice">₱0.00</span>
                </div>
                
                <!-- Selected Add-ons -->
                <div id="floatingSelectedAddonsBreakdown" class="hidden">
                    <div class="text-xs font-medium text-fg-subtle mb-2 border-b border-line pb-1">Selected Add-ons:</div>
                    <div id="floatingAddonsBreakdownList" class="space-y-1"></div>
                </div>
                
                <!-- Total Line -->
                <div class="border-t border-line pt-2 flex justify-between items-center font-semibold">
                    <span class="text-fg">Total Amount</span>
                    <span class="text-accent-hover tabular-nums" id="floatingTotalAmount">₱0.00</span>
                </div>
            </div>
        </div>
    </div>
    @endif
</div>

<!-- Toast Notifications Container -->
<div id="toast-container" class="fixed top-4 right-4 z-50 space-y-2 w-[360px] max-w-[calc(100vw-2rem)]">
    @if(session('success'))
    <x-admin.toast dusk="toast-success" tone="success" icon="check-circle">
        <p class="font-medium">{{ session('success') }}</p>
    </x-admin.toast>
    @endif

    @if(session('info'))
    <x-admin.toast tone="info" icon="information-circle">
        <p class="font-medium">{{ session('info') }}</p>
    </x-admin.toast>
    @endif

    @if($errors->any())
    <x-admin.toast dusk="toast-errors" tone="danger" icon="exclamation-triangle">
        <div class="space-y-0.5">
            @foreach($errors->all() as $error)
            <p class="font-medium">{{ $error }}</p>
            @endforeach
        </div>
    </x-admin.toast>
    @endif
</div>

<style>
@keyframes toast-progress { from { width: 100%; } to { width: 0%; } }
.toast-progress { animation: toast-progress 5s linear forwards; }
.toast-notification { animation: toastIn .2s ease-out; }
@keyframes toastIn { from { transform: translateY(-6px); opacity: 0; } to { transform: none; opacity: 1; } }

/* Floating price widget (booking create) */
.floating-price-widget {
    position: fixed;
    top: 72px;
    right: 24px;
    width: 300px;
    z-index: 40;
    pointer-events: auto;
    transition: opacity .2s ease, transform .2s ease;
    transform: translateY(-6px);
    opacity: 0;
}
.floating-price-widget:not(.hidden) { transform: none; opacity: 1; }
@media (max-width: 1023px) { .floating-price-widget { display: none !important; } }
@media (min-width: 1400px) { .floating-price-widget { width: 320px; } }
</style>

@endsection
