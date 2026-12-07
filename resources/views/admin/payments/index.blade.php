@extends('layouts.admin')

@section('page-title', 'Payment Management')

@section('main-content')
<div class="bg-surface border border-line rounded-lg shadow overflow-hidden">
    <table class="min-w-full">
        <thead class="bg-surface-sunken">
            <tr>
                <th class="px-6 py-3 text-left text-xs font-medium text-fg-muted uppercase">ID</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-fg-muted uppercase">Booking</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-fg-muted uppercase">Client</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-fg-muted uppercase">Amount</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-fg-muted uppercase">Method</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-fg-muted uppercase">Reference No.</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-fg-muted uppercase">Status</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-fg-muted uppercase">Date</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-fg-muted uppercase">Actions</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-line">
            @forelse($payments as $payment)
            <tr>
                <td class="px-6 py-4 text-fg-muted">#{{ $payment->id }}</td>
                <td class="px-6 py-4">
                    <a href="{{ route('admin.bookings.show', $payment->booking) }}" class="text-accent hover:underline">
                        Booking #{{ $payment->booking_id }}
                    </a>
                </td>
                <td class="px-6 py-4">
                    <div class="font-semibold text-fg">{{ $payment->booking->client_name }}</div>
                    <div class="text-sm text-fg-muted">{{ $payment->booking->venue->name }}</div>
                </td>
                <td class="px-6 py-4 text-fg-muted font-semibold">₱{{ number_format($payment->amount, 2) }}</td>
                <td class="px-6 py-4 text-fg-muted">{{ $payment->payment_method ?? 'N/A' }}</td>
                <td class="px-6 py-4 text-fg-muted">
                    @if($payment->reference_number)
                        <span class="font-mono text-sm">{{ $payment->reference_number }}</span>
                    @else
                        <span class="text-fg-subtle text-sm">—</span>
                    @endif
                </td>
                <td class="px-6 py-4">
                    <span class="px-3 py-1 rounded-full text-xs font-semibold
                        @if($payment->status == 'verified') bg-success/10 text-success
                        @elseif($payment->status == 'pending') bg-warning/10 text-warning
                        @else bg-danger/10 text-danger
                        @endif">
                        {{ ucfirst($payment->status) }}
                    </span>
                </td>
                <td class="px-6 py-4 text-fg-muted">
                    <div>{{ $payment->created_at->format('M d, Y') }}</div>
                    <div class="text-xs text-fg-subtle">{{ $payment->created_at->format('h:i A') }}</div>
                    @if($payment->verified_at)
                    <div class="text-xs text-fg-subtle mt-1">
                        {{ $payment->status == 'verified' ? 'Verified' : 'Rejected' }}: {{ $payment->verified_at->format('M d, Y h:i A') }}
                    </div>
                    @endif
                </td>
                <td class="px-6 py-4">
                    <div class="flex flex-wrap gap-2">
                        <!-- View Booking Button -->
                        <a href="{{ route('admin.bookings.show', $payment->booking) }}" 
                           class="inline-flex items-center px-3 py-2 bg-info/15 border border-info/30 text-info text-xs font-semibold rounded-lg hover:shadow-lg transition-all duration-200" 
                           title="View Booking">
                            <x-hi name="eye" class="mr-1" />View
                        </a>
                        
                        <!-- View Proof Image -->
                        @if($payment->proof_image)
                        <a href="{{ asset('storage/' . $payment->proof_image) }}" 
                           target="_blank" 
                           class="inline-flex items-center px-3 py-2 bg-accent text-on-accent text-xs font-semibold rounded-lg hover:shadow-lg transition-all duration-200" 
                           title="View Proof">
                            <x-hi name="photo" class="mr-1" />Proof
                        </a>
                        @endif
                        
                        <!-- Verify Button (Pending Only) -->
                        @if($payment->status == 'pending')
                        <form action="{{ route('admin.payments.verify', $payment) }}" method="POST" class="inline">
                            @csrf
                            <button type="submit" 
                                    class="inline-flex items-center px-3 py-2 bg-success/15 border border-success/30 text-success text-xs font-semibold rounded-lg hover:shadow-lg transition-all duration-200" 
                                    title="Verify Payment"
                                    onclick="return confirm('Verify this payment{{ $payment->reference_number ? ' (Ref: ' . $payment->reference_number . ')' : '' }}?')">
                                <x-hi name="check-circle" class="mr-1" />Verify
                            </button>
                        </form>
                        
                        <!-- Reject Button (Pending Only) -->
                        <button onclick="showRejectModal({{ $payment->id }})" 
                                class="inline-flex items-center px-3 py-2 bg-warning/15 border border-warning/30 text-warning text-xs font-semibold rounded-lg hover:shadow-lg transition-all duration-200" 
                                title="Reject Payment">
                            <x-hi name="x-circle" class="mr-1" />Reject
                        </button>
                        @endif
                        
                        <!-- Delete Button (Rejected Only) -->
                        @if($payment->status == 'rejected')
                        <form action="{{ route('admin.payments.destroy', $payment) }}" method="POST" class="inline">
                            @csrf
                            @method('DELETE')
                            <button type="submit" 
                                    class="inline-flex items-center px-3 py-2 bg-danger/15 border border-danger/30 text-danger text-xs font-semibold rounded-lg hover:shadow-lg transition-all duration-200" 
                                    title="Delete Payment"
                                    onclick="return confirm('Permanently delete this rejected payment? This action cannot be undone.')">
                                <x-hi name="trash" class="mr-1" />Delete
                            </button>
                        </form>
                        @endif
                    </div>
                </td>
            </tr>
            @empty
            <tr>
                <td colspan="9" class="px-6 py-4 text-center text-fg-muted">No payment records found</td>
            </tr>
            @endforelse
        </tbody>
    </table>
</div>

<div class="mt-6">
    {{ $payments->links() }}
</div>

<!-- Reject Modal -->
<div id="rejectModal" class="hidden fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50">
    <div class="bg-surface border border-line rounded-lg p-6 max-w-md w-full mx-4">
        <h3 class="text-xl font-bold mb-4 text-fg">Reject Payment</h3>
        <form id="rejectForm" method="POST">
            @csrf
            <div class="mb-4">
                <label class="block text-fg font-semibold mb-2">Reason for Rejection *</label>
                <textarea name="notes" rows="4" required 
                    class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-accent/40"
                    placeholder="Please provide a reason for rejecting this payment..."></textarea>
            </div>
            <div class="flex space-x-4">
                <button type="submit" class="bg-danger/15 border border-danger/30 text-danger px-6 py-2 rounded-lg hover:bg-danger/25 transition">
                    Reject Payment
                </button>
                <button type="button" onclick="closeRejectModal()" class="bg-surface-raised text-fg px-6 py-2 rounded-lg hover:bg-surface-raised transition">
                    Cancel
                </button>
            </div>
        </form>
    </div>
</div>

@push('scripts')
<script>
function showRejectModal(paymentId) {
    const modal = document.getElementById('rejectModal');
    const form = document.getElementById('rejectForm');
    form.action = `/admin/payments/${paymentId}/reject`;
    modal.classList.remove('hidden');
}

function closeRejectModal() {
    const modal = document.getElementById('rejectModal');
    modal.classList.add('hidden');
}
</script>
@endpush
@endsection
