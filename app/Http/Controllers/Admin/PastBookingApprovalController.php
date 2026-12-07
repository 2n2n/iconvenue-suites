<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Exceptions\Booking\NotAwaitingApprovalException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Booking\ApprovePastBookingRequest;
use App\Http\Requests\Booking\RejectPastBookingRequest;
use App\Models\Booking;
use App\Services\Booking\PastEntryService;
use Illuminate\Http\RedirectResponse;

/**
 * Admin review of past events encoded by staff.
 *
 * @see docs/decisions/2026-12-07-encode-past-events.md
 */
class PastBookingApprovalController extends Controller
{
    /**
     * Approves a staff-encoded past event so it is recorded as Completed under the admin's name.
     */
    public function approve(ApprovePastBookingRequest $request, Booking $booking, PastEntryService $pastEntries): RedirectResponse
    {
        try {
            $pastEntries->approve($booking, $request->user());
        } catch (NotAwaitingApprovalException $e) {
            return back()->withErrors(['booking' => $e->getMessage()]);
        }

        return redirect()->route('admin.bookings.show', $booking)
            ->with('success', 'Past event approved and recorded as completed.');
    }

    /**
     * Rejects a staff-encoded past event with a reason, removing it from the records.
     */
    public function reject(RejectPastBookingRequest $request, Booking $booking, PastEntryService $pastEntries): RedirectResponse
    {
        try {
            $pastEntries->reject($booking, $request->user(), $request->validated('rejection_reason'));
        } catch (NotAwaitingApprovalException $e) {
            return back()->withErrors(['booking' => $e->getMessage()]);
        }

        return redirect()->route('admin.bookings.index', ['approval' => 'pending'])
            ->with('success', "Past event {$booking->booking_reference} rejected and removed from the records.");
    }
}
