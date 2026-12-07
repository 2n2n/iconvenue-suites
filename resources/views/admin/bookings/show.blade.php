@extends('layouts.admin')

@section('page-title', 'Booking Details')

@section('main-content')
<div class="grid md:grid-cols-3 gap-6">
    <!-- Booking Information -->
    <div class="md:col-span-2 space-y-6">
        @if($booking->isPastEntry())
        {{-- Past-event audit panel (docs/decisions/2026-12-07-encode-past-events.md) --}}
        <div class="rounded-lg border p-5 {{ $booking->isAwaitingApproval() ? 'bg-amber-50 border-amber-300' : 'bg-gray-50 border-gray-200' }}" dusk="past-entry-panel">
            <div class="flex items-start justify-between gap-4">
                <div>
                    <p class="font-semibold {{ $booking->isAwaitingApproval() ? 'text-amber-800' : 'text-gray-800' }}">
                        <x-hi name="arrow-uturn-left" class="mr-2" />
                        Past event{{ $booking->isAwaitingApproval() ? ' – awaiting admin approval' : '' }}
                    </p>
                    <p class="text-sm text-gray-700 mt-1" dusk="past-entry-encoded-by">
                        Encoded by <strong>{{ $booking->staff?->name ?? 'Unknown user' }}</strong> on {{ $booking->created_at->format('M d, Y g:i A') }}
                    </p>
                    @if($booking->approval_status === \App\Models\Booking::APPROVAL_APPROVED)
                    <p class="text-sm text-gray-700" dusk="past-entry-approved-by">
                        Approved by <strong>{{ $booking->approver?->name ?? 'Unknown user' }}</strong> on {{ $booking->approved_at?->format('M d, Y g:i A') }}
                    </p>
                    @endif
                </div>
                @if($booking->isAwaitingApproval() && auth()->user()->isAdmin())
                <div class="flex gap-2 shrink-0">
                    <form action="{{ route('admin.bookings.approve-past', $booking) }}" method="POST">
                        @csrf
                        @method('PATCH')
                        <button type="submit" dusk="approve-past"
                                onclick="return confirm('Approve this past event and record it as Completed under your name?')"
                                class="px-4 py-2 bg-green-600 text-white rounded-lg text-sm font-semibold hover:bg-green-700 transition">
                            <x-hi name="check" class="mr-1" />Approve
                        </button>
                    </form>
                    <button type="button" dusk="reject-past" onclick="showRejectPastModal()"
                            class="px-4 py-2 bg-red-600 text-white rounded-lg text-sm font-semibold hover:bg-red-700 transition">
                        <x-hi name="x-mark" class="mr-1" />Reject
                    </button>
                </div>
                @endif
            </div>
        </div>
        @endif

        <div class="bg-white rounded-lg shadow p-6">
            <h3 class="text-xl font-bold mb-4 text-gray-800">Booking Information</h3>
            
            <div class="grid md:grid-cols-2 gap-4">
                <div>
                    <p class="text-gray-600 text-sm">Booking Reference</p>
                    <p class="font-mono font-bold text-purple-600 bg-purple-50 px-2 py-1 rounded inline-block">
                        {{ $booking->booking_reference ?? 'IVS-' . date('Y') . '-' . str_pad($booking->id, 4, '0', STR_PAD_LEFT) }}
                    </p>
                </div>
                <div>
                    <p class="text-gray-600 text-sm">Status</p>
                    <span dusk="booking-status-badge" class="px-3 py-1 rounded-full text-xs font-semibold
                        @if($booking->status == 'confirmed') bg-green-100 text-green-800
                        @elseif($booking->status == 'pending') bg-yellow-100 text-yellow-800
                        @elseif($booking->status == 'cancelled') bg-red-100 text-red-800
                        @elseif($booking->status == 'completed') bg-purple-100 text-purple-800
                        @else bg-blue-100 text-blue-800
                        @endif">
                        {{ ucfirst($booking->status) }}
                    </span>
                </div>
                <div>
                    <p class="text-gray-600 text-sm">Venue</p>
                    <p class="font-semibold text-gray-800">{{ $booking->venue->name }}</p>
                </div>
                @if($booking->package)
                <div>
                    <p class="text-gray-600 text-sm">Package</p>
                    <div class="font-semibold text-gray-800">
                        {{ $booking->package->name }}
                        @if($booking->package->description)
                        <p class="text-sm text-gray-600 font-normal mt-1">{{ $booking->package->description }}</p>
                        @endif
                    </div>
                </div>
                @endif
                <div>
                    <p class="text-gray-600 text-sm">Booking Date</p>
                    <p class="font-semibold text-gray-800">{{ $booking->booking_date->format('M d, Y') }}</p>
                </div>
                <div>
                    <p class="text-gray-600 text-sm">Duration</p>
                    <p class="font-semibold text-gray-800">
                        @if($booking->number_of_days && $booking->number_of_days > 1)
                            {{ $booking->number_of_days }} Days
                            ({{ $booking->booking_date->format('M d') }} – {{ $booking->booking_date->copy()->addDays($booking->number_of_days - 1)->format('M d, Y') }})
                        @else
                            Single Day
                        @endif
                    </p>
                </div>
                @if($booking->venue->type == 'suite')
                <div>
                    <p class="text-gray-600 text-sm">Booking Type</p>
                    <span class="px-3 py-1 rounded-full text-xs font-semibold bg-blue-100 text-blue-800">
                        Suite (22 hours)
                    </span>
                </div>
                <div>
                    <p class="text-gray-600 text-sm">Check-in / Check-out</p>
                    <p class="font-semibold text-gray-800">2:00 PM / 12:00 PM</p>
                </div>
                <div>
                    <p class="text-gray-600 text-sm">Rate</p>
                    <p class="font-semibold text-gray-800" dusk="booking-rate">
                        {{ $booking->rate_source_label }}
                        @if($booking->rate_per_night !== null)
                            — ₱{{ number_format((float) $booking->rate_per_night, 2) }} / night
                        @endif
                    </p>
                </div>
                @if($booking->platform_reference)
                <div>
                    <p class="text-gray-600 text-sm">Platform Reference</p>
                    <p class="font-semibold text-gray-800" dusk="booking-platform-reference">{{ $booking->platform_reference }}</p>
                </div>
                @endif
                @elseif(!empty($booking->getTimeSlots()))
                <div>
                    <p class="text-gray-600 text-sm">Time Slots</p>
                    <div class="flex flex-wrap gap-2">
                        @foreach($booking->getTimeSlots() as $slot)
                        <span class="px-3 py-1 rounded-full text-xs font-semibold
                            @if($slot === 'morning') bg-blue-100 text-blue-800
                            @elseif($slot === 'afternoon') bg-orange-100 text-orange-800
                            @elseif($slot === 'evening') bg-indigo-100 text-indigo-800
                            @else bg-gray-100 text-gray-800
                            @endif">
                            {{ \App\Models\Booking::formatTimeSlotLabel($slot) }}
                        </span>
                        @endforeach
                    </div>
                </div>
                @endif
            </div>

            @if($booking->notes)
            <div class="mt-4">
                <p class="text-gray-600 text-sm">Notes</p>
                <p class="text-gray-800" dusk="booking-notes">{{ $booking->notes }}</p>
            </div>
            @endif
        </div>

        <!-- Client Information -->
        <div class="bg-white rounded-lg shadow p-6">
            <h3 class="text-xl font-bold mb-4 text-gray-800">Client Information</h3>
            
            <div class="grid md:grid-cols-2 gap-4">
                <div>
                    <p class="text-gray-600 text-sm">Name</p>
                    <p class="font-semibold text-gray-800" dusk="booking-client-name">{{ $booking->client_name }}</p>
                </div>
                <div>
                    <p class="text-gray-600 text-sm">Email</p>
                    @if($booking->hasClientEmail())
                    <p class="font-semibold text-gray-800" dusk="booking-client-email">{{ $booking->client_email }}</p>
                    @else
                    <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold bg-amber-100 text-amber-800" dusk="no-email-badge">
                        <x-hi name="envelope-open" class="mr-1" />No email — the client won't receive email notifications
                    </span>
                    @endif
                </div>
                <div>
                    <p class="text-gray-600 text-sm">Phone</p>
                    <p class="font-semibold text-gray-800">{{ $booking->client_phone }}</p>
                </div>
                <div>
                    <p class="text-gray-600 text-sm">Handled By</p>
                    <p class="font-semibold text-gray-800">{{ $booking->staff->name ?? 'N/A' }}</p>
                </div>
            </div>
        </div>

        <!-- Payment Records -->
        <div class="bg-white rounded-lg shadow p-6">
            <div class="flex justify-between items-center mb-4">
                <h3 class="text-xl font-bold text-gray-800">Payment Records</h3>
                <a href="{{ route('admin.payments.create', $booking) }}" dusk="add-payment" class="bg-purple-600 text-white px-4 py-2 rounded-lg hover:bg-purple-700 transition text-sm">
                    <x-hi name="plus" class="mr-2" />Add Payment
                </a>
            </div>

            @if($booking->payments->count() > 0)
            <div class="space-y-3">
                @foreach($booking->payments as $payment)
                <div class="border rounded-lg p-4">
                    <div class="flex justify-between items-start">
                        <div>
                            <p class="font-semibold text-gray-800">₱{{ number_format($payment->amount, 2) }}</p>
                            <p class="text-sm text-gray-600">{{ $payment->payment_method ?? 'N/A' }}</p>
                            @if($payment->reference_number)
                            <p class="text-sm text-gray-700 mt-1">
                                <span class="text-gray-500">Ref:</span>
                                <span class="font-mono font-medium">{{ $payment->reference_number }}</span>
                            </p>
                            @endif
                            <p class="text-xs text-gray-500">Submitted: {{ $payment->created_at->format('M d, Y h:i A') }}</p>
                            @if($payment->verified_at)
                            <p class="text-xs text-gray-500">
                                {{ $payment->status == 'verified' ? 'Verified' : 'Reviewed' }}: {{ $payment->verified_at->format('M d, Y h:i A') }}
                                @if($payment->verifiedBy) by {{ $payment->verifiedBy->name }}@endif
                            </p>
                            @endif
                            @if($payment->status == 'rejected' && $payment->notes)
                            <p class="text-xs text-red-600 mt-1"><x-hi name="information-circle" /> {{ $payment->notes }}</p>
                            @endif
                        </div>
                        <div class="text-right">
                            <span class="px-3 py-1 rounded-full text-xs font-semibold
                                @if($payment->status == 'verified') bg-green-100 text-green-800
                                @elseif($payment->status == 'pending') bg-yellow-100 text-yellow-800
                                @else bg-red-100 text-red-800
                                @endif">
                                {{ ucfirst($payment->status) }}
                            </span>
                            <div class="mt-2 flex flex-wrap gap-2">
                                @if($payment->status == 'pending')
                                <form action="{{ route('admin.payments.verify', $payment) }}" method="POST" class="inline">
                                    @csrf
                                    <button type="submit" 
                                            class="inline-flex items-center px-3 py-2 bg-gradient-to-r from-green-500 to-green-600 text-white text-xs font-semibold rounded-lg hover:shadow-lg transition-all duration-200"
                                            onclick="return confirm('Verify this payment{{ $payment->reference_number ? ' (Ref: ' . $payment->reference_number . ')' : '' }}?')">
                                        <x-hi name="check" class="mr-1" />Verify
                                    </button>
                                </form>
                                
                                <button onclick="showRejectModal{{ $payment->id }}()" 
                                        class="inline-flex items-center px-3 py-2 bg-gradient-to-r from-orange-500 to-orange-600 text-white text-xs font-semibold rounded-lg hover:shadow-lg transition-all duration-200">
                                    <x-hi name="x-circle" class="mr-1" />Reject
                                </button>
                                @endif
                                
                                @if($payment->status == 'rejected')
                                <form action="{{ route('admin.payments.destroy', $payment) }}" method="POST" class="inline">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" 
                                            class="inline-flex items-center px-3 py-2 bg-gradient-to-r from-red-600 to-red-700 text-white text-xs font-semibold rounded-lg hover:shadow-lg transition-all duration-200" 
                                            onclick="return confirm('Delete this rejected payment?')">
                                        <x-hi name="trash" class="mr-1" />Delete
                                    </button>
                                </form>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
                @endforeach
            </div>
            @else
            <p class="text-gray-600 text-center py-4">No payment records yet</p>
            @endif
        </div>
    </div>

    <!-- Summary Sidebar -->
    <div class="space-y-6">
        <div class="bg-white rounded-lg shadow p-6">
            <h3 class="text-xl font-bold mb-4 text-gray-800">Payment Summary</h3>
            
            <div class="space-y-3">
                @if($booking->hasDiscount())
                <div class="bg-red-50 border border-red-200 rounded-lg p-3 mb-3">
                    <h4 class="font-semibold text-red-800 mb-2">
                        <x-hi name="receipt-percent" class="mr-1" />Discount Applied
                    </h4>
                    <div class="space-y-2 text-sm">
                        <div class="flex justify-between">
                            <span class="text-red-700">Original Amount:</span>
                            <span class="font-medium text-red-800" dusk="booking-original-amount">₱{{ number_format($booking->getOriginalAmount(), 2) }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-red-700">Discount:</span>
                            <span class="font-medium text-red-800" dusk="booking-discount">
                                -₱{{ number_format($booking->getDiscountAmount(), 2) }}
                                @if($booking->discount_percentage)
                                    ({{ number_format($booking->discount_percentage, 1) }}%)
                                @endif
                            </span>
                        </div>
                        @if($booking->discount_reason)
                        <div class="flex justify-between">
                            <span class="text-red-700">Reason:</span>
                            <span class="font-medium text-red-800">{{ $booking->discount_reason }}</span>
                        </div>
                        @endif
                    </div>
                </div>
                @endif
                
                <div class="flex justify-between">
                    <span class="text-gray-600">Total Amount</span>
                    <span class="font-semibold text-gray-800" dusk="booking-total">₱{{ number_format($booking->total_amount, 2) }}</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-gray-600">Paid Amount</span>
                    <span class="font-semibold text-green-600">₱{{ number_format($booking->payments->where('status', 'verified')->sum('amount'), 2) }}</span>
                </div>
                <div class="flex justify-between border-t pt-3">
                    <span class="text-gray-600">Balance</span>
                    <span class="font-semibold text-red-600">₱{{ number_format($booking->total_amount - $booking->payments->where('status', 'verified')->sum('amount'), 2) }}</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-gray-600">Payment Status</span>
                    <span dusk="booking-payment-status" class="px-3 py-1 rounded-full text-xs font-semibold
                        @if($booking->payment_status == 'paid') bg-green-100 text-green-800
                        @elseif($booking->payment_status == 'partial') bg-yellow-100 text-yellow-800
                        @else bg-red-100 text-red-800
                        @endif">
                        {{ ucfirst($booking->payment_status) }}
                    </span>
                </div>
            </div>
        </div>

        <div class="bg-white rounded-lg shadow p-6">
            <h3 class="text-xl font-bold mb-4 text-gray-800">Quick Actions</h3>
            
            <div class="space-y-3">
                <!-- Status Actions (past events are completed by approval, not by hand) -->
                @if($booking->status == 'confirmed' && ! $booking->isPastEntry())
                <form action="{{ route('admin.bookings.complete', $booking) }}" method="POST">
                    @csrf
                    @method('PATCH')
                    <button type="submit" class="w-full bg-gradient-to-r from-blue-500 to-blue-600 text-white py-3 rounded-lg hover:shadow-lg transition-all duration-200 font-semibold" onclick="return confirm('Mark this booking as done?')">
                        <x-hi name="check-badge" class="mr-2" />Mark as Done
                    </button>
                </form>
                @endif
                
                @if($booking->status != 'cancelled' && $booking->status != 'completed')
                <form action="{{ route('admin.bookings.cancel', $booking) }}" method="POST">
                    @csrf
                    @method('PATCH')
                    <button type="submit" dusk="cancel-booking" class="w-full bg-gradient-to-r from-orange-500 to-orange-600 text-white py-3 rounded-lg hover:shadow-lg transition-all duration-200 font-semibold" onclick="return confirm('Cancel this booking?')">
                        <x-hi name="no-symbol" class="mr-2" />Cancel Booking
                    </button>
                </form>
                @endif
                
                <!-- Management Actions -->
                @if(! $booking->isPastEntry() || auth()->user()->isAdmin())
                <div class="border-t pt-3 mt-3">
                    <a href="{{ route('admin.bookings.edit', $booking) }}" dusk="edit-booking" class="block w-full text-center bg-gray-700 text-white py-3 rounded-lg hover:bg-gray-800 transition-all duration-200 font-semibold">
                        <x-hi name="pencil-square" class="mr-2" />Edit Details
                    </a>
                </div>
                @else
                <p class="border-t pt-3 mt-3 text-sm text-gray-500" dusk="past-entry-edit-locked">
                    <x-hi name="lock-closed" class="mr-1" />Only admins can edit past events.
                </p>
                @endif
                
                <!-- Delete Button (For Completed or Cancelled Bookings) -->
                @if($booking->status == 'cancelled' || $booking->status == 'completed')
                <form action="{{ route('admin.bookings.destroy', $booking) }}" method="POST">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="w-full bg-gradient-to-r from-red-600 to-red-700 text-white py-3 rounded-lg hover:shadow-lg transition-all duration-200 font-semibold" onclick="return confirm('Permanently delete this booking? This action cannot be undone.')">
                        <x-hi name="trash" class="mr-2" />Delete Booking
                    </button>
                </form>
                @endif
                
                <!-- Navigation -->
                <a href="{{ route('admin.bookings.index') }}" class="block w-full text-center bg-gray-100 text-gray-700 py-3 rounded-lg hover:bg-gray-200 transition-all duration-200 font-semibold border border-gray-300">
                    <x-hi name="arrow-left" class="mr-2" />Back to List
                </a>
            </div>
        </div>
    </div>
</div>

@if($booking->isPastEntry() && $booking->changeLogs->isNotEmpty())
{{-- Change history of a past event (docs/decisions/2026-12-07-encode-past-events.md) --}}
<div class="bg-white rounded-lg shadow p-6 mt-6" dusk="change-history">
    <h3 class="text-xl font-bold mb-4 text-gray-800"><x-hi name="clipboard-document-list" class="mr-2 text-gray-500" />Change history</h3>
    <ul class="divide-y divide-gray-100">
        @foreach($booking->changeLogs as $log)
        <li class="py-3">
            <p class="text-sm text-gray-800">
                <strong>{{ $log->user?->name ?? 'Unknown user' }}</strong>
                {{ $log->action }} this booking
                <span class="text-gray-500">on {{ $log->created_at->format('M d, Y g:i A') }}</span>
            </p>
            @if($log->reason)
            <p class="text-sm text-gray-600 mt-1">Reason: {{ $log->reason }}</p>
            @endif
            @foreach($log->describedChanges() as $change)
            <p class="text-sm text-gray-600 mt-1">
                {{ $change['label'] }}: <span class="line-through text-gray-400">{{ $change['old'] }}</span> → <span class="font-medium text-gray-800">{{ $change['new'] }}</span>
            </p>
            @endforeach
        </li>
        @endforeach
    </ul>
</div>
@endif

@if($booking->isAwaitingApproval() && auth()->user()->isAdmin())
<div id="rejectPastModal" class="hidden fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50">
    <div class="bg-white rounded-lg p-6 max-w-md w-full mx-4">
        <h3 class="text-xl font-bold mb-2 text-gray-800">Reject past event</h3>
        <p class="text-sm text-gray-600 mb-4">The booking is removed from the records. The reason and your name are kept in the log.</p>
        <form action="{{ route('admin.bookings.reject-past', $booking) }}" method="POST">
            @csrf
            @method('PATCH')
            <div class="mb-4">
                <label class="block text-gray-700 font-semibold mb-2">Reason for rejection *</label>
                <textarea name="rejection_reason" rows="4" required maxlength="500" dusk="rejection-reason"
                    class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-red-600"
                    placeholder="e.g. Duplicate entry, wrong venue, event did not happen..."></textarea>
            </div>
            <div class="flex space-x-4">
                <button type="submit" dusk="confirm-reject-past" class="bg-red-600 text-white px-6 py-2 rounded-lg hover:bg-red-700 transition">
                    Reject past event
                </button>
                <button type="button" onclick="closeRejectPastModal()" class="bg-gray-300 text-gray-700 px-6 py-2 rounded-lg hover:bg-gray-400 transition">
                    Cancel
                </button>
            </div>
        </form>
    </div>
</div>
@endif

<!-- Reject Modals for each payment -->
@foreach($booking->payments as $payment)
@if($payment->status == 'pending')
<div id="rejectModal{{ $payment->id }}" class="hidden fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50">
    <div class="bg-white rounded-lg p-6 max-w-md w-full mx-4">
        <h3 class="text-xl font-bold mb-4 text-gray-800">Reject Payment #{{ $payment->id }}</h3>
        <form action="{{ route('admin.payments.reject', $payment) }}" method="POST">
            @csrf
            <div class="mb-4">
                <label class="block text-gray-700 font-semibold mb-2">Reason for Rejection *</label>
                <textarea name="notes" rows="4" required 
                    class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-purple-600"
                    placeholder="Please provide a reason for rejecting this payment..."></textarea>
            </div>
            <div class="flex space-x-4">
                <button type="submit" class="bg-red-600 text-white px-6 py-2 rounded-lg hover:bg-red-700 transition">
                    Reject Payment
                </button>
                <button type="button" onclick="closeRejectModal{{ $payment->id }}()" class="bg-gray-300 text-gray-700 px-6 py-2 rounded-lg hover:bg-gray-400 transition">
                    Cancel
                </button>
            </div>
        </form>
    </div>
</div>
@endif
@endforeach

@push('scripts')
<script>
@if($booking->isAwaitingApproval() && auth()->user()->isAdmin())
/**
 * Opens the reason dialog an admin fills in to reject a staff-encoded past event.
 *
 * @see docs/decisions/2026-12-07-encode-past-events.md
 */
function showRejectPastModal() {
    document.getElementById('rejectPastModal').classList.remove('hidden');
}

/** Closes the reject-past-event dialog without rejecting. */
function closeRejectPastModal() {
    document.getElementById('rejectPastModal').classList.add('hidden');
}
@endif
@foreach($booking->payments as $payment)
@if($payment->status == 'pending')
function showRejectModal{{ $payment->id }}() {
    const modal = document.getElementById('rejectModal{{ $payment->id }}');
    modal.classList.remove('hidden');
}

function closeRejectModal{{ $payment->id }}() {
    const modal = document.getElementById('rejectModal{{ $payment->id }}');
    modal.classList.add('hidden');
}
@endif
@endforeach
</script>
@endpush
@endsection
