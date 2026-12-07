@extends('layouts.admin')

@section('page-title', 'Booking Platforms')

@section('main-content')
<div class="mb-4">
    <a href="{{ route('admin.rates.index') }}" dusk="back-to-room-rates" class="text-accent hover:text-accent-hover text-sm">
        <x-hi name="arrow-left" class="mr-1" />Back to Room Rates
    </a>
</div>
<div class="bg-accent/10 border-l-4 border-accent rounded-lg p-4 mb-6">
    <p class="text-sm text-accent-hover">
        Platforms such as Agoda and Booking.com can each have their own nightly rate per suite (set on the <a href="{{ route('admin.rates.index') }}" class="underline font-semibold">Room Rates</a> screen).
        The <strong>Regular rate</strong> is always available and is the suite's own price.
        Inactive platforms cannot be selected for new bookings.
    </p>
</div>

@if(session('error'))
<div class="bg-danger/10 border-l-4 border-danger text-danger rounded-lg p-4 mb-6" dusk="platform-error">{{ session('error') }}</div>
@endif

@if($errors->any())
<div class="bg-danger/10 border-l-4 border-danger text-danger rounded-lg p-4 mb-6">
    <ul class="list-disc ml-5 text-sm">
        @foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach
    </ul>
</div>
@endif

<!-- Add platform -->
<div class="bg-surface border border-line rounded-lg shadow p-6 mb-6">
    <h3 class="text-lg font-bold text-fg mb-4"><x-hi name="plus-circle" class="text-accent mr-2" />Add Platform</h3>
    <form action="{{ route('admin.booking-platforms.store') }}" method="POST" class="flex flex-col sm:flex-row gap-3">
        @csrf
        <input type="text" name="name" value="{{ old('name') }}" required maxlength="100" placeholder="e.g. Expedia" dusk="platform-name"
               class="flex-1 px-4 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-accent/40">
        <input type="number" name="sort_order" value="{{ old('sort_order', 0) }}" min="0" max="9999" title="Display order"
               class="w-full sm:w-32 px-4 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-accent/40">
        <button type="submit" dusk="platform-add" class="bg-accent text-on-accent px-6 py-2 rounded-lg hover:bg-accent-hover transition">
            Add
        </button>
    </form>
</div>

<!-- Platforms -->
<div class="bg-surface border border-line rounded-lg shadow overflow-x-auto">
    <table class="min-w-full">
        <thead class="bg-surface-sunken">
            <tr>
                <th class="px-6 py-3 text-left text-xs font-medium text-fg-muted uppercase">Platform</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-fg-muted uppercase">Order</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-fg-muted uppercase">Suites with rate</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-fg-muted uppercase">Bookings</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-fg-muted uppercase">Status</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-fg-muted uppercase">Actions</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-line">
            @forelse($platforms as $platform)
            <tr dusk="platform-row-{{ $platform->id }}">
                <td class="px-6 py-4" colspan="2">
                    <form action="{{ route('admin.booking-platforms.update', $platform) }}" method="POST" class="flex gap-2 items-center">
                        @csrf
                        @method('PUT')
                        <input type="text" name="name" value="{{ $platform->name }}" required maxlength="100"
                               class="px-3 py-1 border rounded-lg w-48 focus:outline-none focus:ring-2 focus:ring-accent/40">
                        <input type="number" name="sort_order" value="{{ $platform->sort_order }}" min="0" max="9999"
                               class="px-3 py-1 border rounded-lg w-20 focus:outline-none focus:ring-2 focus:ring-accent/40">
                        <button type="submit" class="text-accent hover:text-accent-hover text-sm font-semibold" title="Save">
                            <x-hi name="check" />
                        </button>
                    </form>
                </td>
                <td class="px-6 py-4 text-fg-muted">{{ $platform->rates_count }}</td>
                <td class="px-6 py-4 text-fg-muted">{{ $platform->bookings_count }}</td>
                <td class="px-6 py-4">
                    <span dusk="platform-status-{{ $platform->id }}" class="px-3 py-1 rounded-full text-xs font-semibold {{ $platform->is_active ? 'bg-success/10 text-success' : 'bg-surface-raised text-fg' }}">
                        {{ $platform->is_active ? 'Active' : 'Inactive' }}
                    </span>
                </td>
                <td class="px-6 py-4">
                    <div class="flex flex-wrap gap-2">
                        <form action="{{ route('admin.booking-platforms.toggle', $platform) }}" method="POST">
                            @csrf
                            @method('PATCH')
                            <button type="submit" dusk="platform-toggle-{{ $platform->id }}"
                                    class="px-3 py-2 text-xs font-semibold rounded-lg text-fg {{ $platform->is_active ? 'bg-surface-raised hover:bg-surface-raised' : 'bg-success/15 border border-success/30 hover:bg-success/25' }}">
                                {{ $platform->is_active ? 'Deactivate' : 'Activate' }}
                            </button>
                        </form>
                        @if($platform->bookings_count === 0)
                        <form action="{{ route('admin.booking-platforms.destroy', $platform) }}" method="POST"
                              onsubmit="return confirm('Delete {{ $platform->name }} and its suite rates?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="px-3 py-2 text-xs font-semibold rounded-lg text-danger bg-danger/15 border border-danger/30 hover:bg-danger/25">
                                Delete
                            </button>
                        </form>
                        @endif
                    </div>
                </td>
            </tr>
            @empty
            <tr>
                <td colspan="6" class="px-6 py-8 text-center text-fg-muted">No platforms yet. Add Agoda, Booking.com or another channel above.</td>
            </tr>
            @endforelse
        </tbody>
    </table>
</div>
@endsection
