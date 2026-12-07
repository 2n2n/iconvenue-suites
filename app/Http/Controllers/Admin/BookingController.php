<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Mail\BookingStatusNotification;
use App\Models\Booking;
use App\Models\Venue;
use App\Services\Booking\PastEntryService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

class BookingController extends Controller
{
    public function index(Request $request)
    {
        $query = Booking::with(['venue', 'package', 'staff']);

        if ($request->status) {
            $query->where('status', $request->status);
        }

        // Past events waiting for an admin (docs/decisions/2026-12-07-encode-past-events.md)
        if ($request->approval === Booking::APPROVAL_PENDING) {
            $query->awaitingApproval();
        }

        if ($request->search) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('booking_reference', 'like', "%{$search}%")
                    ->orWhere('client_name', 'like', "%{$search}%")
                    ->orWhere('client_email', 'like', "%{$search}%")
                    ->orWhere('client_phone', 'like', "%{$search}%");
            });
        }

        $bookings = $query->latest()->paginate(15)->withQueryString();
        $awaitingApprovalCount = auth()->user()->isAdmin() ? Booking::awaitingApproval()->count() : 0;

        return view('admin.bookings.index', compact('bookings', 'awaitingApprovalCount'));
    }

    /**
     * Shows the calendar until a venue and date are picked, then the booking form.
     * A date before today opens the form in past-event mode (the calendar warns first).
     *
     * @see docs/decisions/2026-12-07-encode-past-events.md
     */
    public function create(Request $request)
    {
        if (! $request->filled('venue_id') || ! $request->filled('booking_date')) {
            return view('admin.bookings.calendar', [
                'isBookingEntry' => true,
                'highlightVenueId' => $request->get('venue_id'),
            ]);
        }

        $venues = Venue::where('is_active', true)->with(['activePackages', 'platformRates'])->get();
        $platforms = \App\Models\BookingPlatform::active()->ordered()->get();
        $addons = \App\Models\VenueAddon::active()->orderBy('category')->orderBy('sort_order')->get()->groupBy('category');
        $selectedVenueId = $request->get('venue_id');
        $isPastEntry = rescue(fn () => Carbon::parse($request->get('booking_date'))->lt(Carbon::today()), false, false);

        $venuePackages = $venues->mapWithKeys(function ($venue) {
            return [$venue->id => $venue->activePackages->map(function ($package) {
                return [
                    'id' => $package->id,
                    'name' => $package->name,
                    'price' => $package->price,
                    'price_morning' => $package->price_morning,
                    'price_afternoon' => $package->price_afternoon,
                    'price_evening' => $package->price_evening,
                    'has_time_based_pricing' => $package->has_time_based_pricing,
                ];
            })];
        });

        return view('admin.bookings.create', compact('venues', 'addons', 'selectedVenueId', 'venuePackages', 'platforms', 'isPastEntry'));
    }

    /**
     * Creates a booking. In past-event mode (`is_past_entry`) it records an event that already ended.
     *
     * - Past events: the date is before today and the booking ended before today.
     * - Past events take no add-on stock and send no client email.
     * - Staff-encoded past events wait for admin approval; admin-encoded ones are approved at once.
     *
     * @see docs/decisions/2026-12-07-encode-past-events.md
     */
    public function store(Request $request, PastEntryService $pastEntries)
    {
        $isPastEntry = $request->boolean('is_past_entry');

        $validated = $request->validate([
            'venue_id' => 'required|exists:venues_and_suites,id',
            'client_name' => 'required|string|max:255',
            'client_email' => 'nullable|email',
            'client_phone' => 'required|string',
            'booking_date' => $isPastEntry ? 'required|date|before:today' : 'required|date|after_or_equal:today',
            'number_of_days' => 'nullable|integer|min:1|max:365',
            'time_slot_type' => 'nullable|in:full_day,multiple',
            'time_slots' => 'nullable|array',
            'time_slots.*' => 'in:morning,afternoon,evening',
            'notes' => 'nullable|string',
            'addons' => 'nullable|array',
            'addons.*' => 'exists:venue_addons,id',
            'addon_quantities' => 'nullable|array',
            'addon_quantities.*' => 'integer|min:1|max:99',
            // Discount fields
            'discount_type' => 'nullable|in:amount,percentage',
            'discount_value' => 'nullable|numeric|min:0',
            'discount_reason' => 'nullable|string|max:255',
            // Suite rate source: null = regular rate; only active platforms for new bookings
            'booking_platform_id' => ['nullable', 'integer', \Illuminate\Validation\Rule::exists('booking_platforms', 'id')->where('is_active', true)],
            'platform_reference' => 'nullable|string|max:100',
        ], [
            'booking_platform_id.exists' => 'The selected booking platform is not available.',
            'booking_date.after_or_equal' => 'Cannot book past dates. Please select today or a future date.',
            'booking_date.before' => 'A past event must be dated before today.',
        ]);

        // Additional check for past dates (past-event mode allows them)
        $bookingDate = \Carbon\Carbon::parse($validated['booking_date']);
        if (! $isPastEntry && $bookingDate->isPast() && ! $bookingDate->isToday()) {
            return back()->withErrors([
                'booking_date' => 'Cannot book past dates. The selected date has already passed. Please choose today or a future date.',
            ])->withInput();
        }

        $venue = Venue::findOrFail($validated['venue_id']);

        // If booking is for TODAY, check that selected time slots haven't already started (venues only)
        // Suites allow same-day walk-in bookings as long as the suite is not already booked.
        if ($bookingDate->isToday() && $venue->type !== 'suite') {
            $now = \Carbon\Carbon::now();
            $currentHour = $now->hour;

            // Time slot START hours — a slot cannot be booked once it has started
            $slotStartHours = [
                'morning' => 8, // starts 8:00 AM
                'afternoon' => 13, // starts 1:00 PM
                'evening' => 18, // starts 6:00 PM
            ];

            $isFullDay = empty($validated['time_slots']) || ($request->time_slot_type === 'full_day');

            if ($isFullDay) {
                // Full day: cannot book if the morning slot has already started
                if ($currentHour >= 8) {
                    return back()->withErrors([
                        'booking_date' => 'Cannot create a full-day booking for today — the morning slot has already started (8:00 AM).',
                    ])->withInput();
                }
            } else {
                // Check each selected slot
                $expiredSlots = [];
                foreach ($validated['time_slots'] as $slot) {
                    if (isset($slotStartHours[$slot]) && $currentHour >= $slotStartHours[$slot]) {
                        $expiredSlots[] = ucfirst($slot);
                    }
                }

                if (! empty($expiredSlots)) {
                    $slotLabels = [
                        'Morning' => '8:00 AM – 12:00 PM',
                        'Afternoon' => '1:00 PM – 5:00 PM',
                        'Evening' => '6:00 PM – 10:00 PM',
                    ];
                    $details = implode(', ', array_map(
                        fn ($s) => "{$s} ({$slotLabels[$s]})",
                        $expiredSlots
                    ));

                    return back()->withErrors([
                        'time_slots' => "The following time slot(s) have already started or passed for today: {$details}. Please select a future time slot or choose a different date.",
                    ])->withInput();
                }
            }
        }

        // Validate time slot combination — morning+evening without afternoon is not allowed
        if (! empty($validated['time_slots']) && count($validated['time_slots']) === 2) {
            $slots = $validated['time_slots'];
            if (in_array('morning', $slots) && in_array('evening', $slots)) {
                return back()->withErrors([
                    'time_slots' => 'Invalid time slot combination. You can only select Morning + Afternoon or Afternoon + Evening.',
                ])->withInput();
            }
        }

        // Calculate number of days and end_date
        $days = $request->number_of_days ?? 1;
        $validated['number_of_days'] = $days;

        // Calculate end_date based on number of days
        $bookingDate = \Carbon\Carbon::parse($validated['booking_date']);
        if ($venue->type === 'suite' && $days > 1) {
            // For multi-day suite bookings, end_date is booking_date + (days - 1)
            $validated['end_date'] = $bookingDate->copy()->addDays($days - 1)->format('Y-m-d');
        } else {
            // For single-day bookings or venues, end_date is same as booking_date
            $validated['end_date'] = $validated['booking_date'];
        }

        if ($isPastEntry && ! $pastEntries->hasEnded($validated['end_date'])) {
            return back()->withErrors([
                'number_of_days' => 'This stay has not ended yet, so it is not a past event. Book it from today instead.',
            ])->withInput();
        }

        $requestedTimeSlots = ($request->time_slot_type === 'multiple' && ! empty($validated['time_slots']))
            ? $validated['time_slots']
            : [];

        if (! $venue->isAvailable($validated['booking_date'], $validated['end_date'], null, $requestedTimeSlots)) {
            $errorMessage = ! empty($requestedTimeSlots)
                ? 'One or more selected time slots are already booked for this date.'
                : 'Venue is not available for selected date range.';

            return back()->withErrors(['booking_date' => $errorMessage])->withInput();
        }

        // Rate source applies to suites only; venues always store null (regular pricing).
        $validated['booking_platform_id'] = null;
        $validated['rate_per_night'] = null;
        if ($venue->type !== 'suite') {
            $validated['platform_reference'] = null;
        }

        // Calculate venue/package amount
        if ($venue->type === 'suite') {
            // Suite: nightly rate from the selected rate source (platform rate, else regular) × nights
            $quote = app(\App\Services\Venue\SuiteRateService::class)
                ->quote($venue, isset($request->booking_platform_id) && $request->booking_platform_id !== '' ? (int) $request->booking_platform_id : null);
            $venueAmount = $quote->total($days);
            $validated['booking_platform_id'] = $quote->platformId();
            $validated['rate_per_night'] = $quote->ratePerNight;
            $validated['package_id'] = null;
            if ($quote->platform === null) {
                $validated['platform_reference'] = null;
            }
        } elseif ($request->package_id) {
            // Package booking
            $package = \App\Models\VenuePackage::findOrFail($request->package_id);

            // Check if multiple time slots are selected
            if ($request->time_slot_type === 'multiple' && $validated['time_slots']) {
                $venueAmount = 0;
                foreach ($validated['time_slots'] as $slot) {
                    if ($package->hasTimeBasedPricing()) {
                        $venueAmount += $package->getPriceForTimeSlot($slot) * $days;
                    } else {
                        $venueAmount += $package->price * $days;
                    }
                }
            } elseif ($package->hasTimeBasedPricing() && $validated['time_slots']) {
                // Single time slot with package time-based pricing
                $venueAmount = 0;
                foreach ($validated['time_slots'] as $slot) {
                    $venueAmount += $package->getPriceForTimeSlot($slot) * $days;
                }
            } else {
                // Full day package booking
                if ($package->hasTimeBasedPricing()) {
                    // Calculate full day as sum of all 3 time slots
                    $venueAmount = ($package->getPriceForTimeSlot('morning') +
                                   $package->getPriceForTimeSlot('afternoon') +
                                   $package->getPriceForTimeSlot('evening')) * $days;
                } else {
                    // Package without time-based pricing
                    $venueAmount = $package->price * $days;
                }
            }

            $validated['package_id'] = $request->package_id;
        } elseif ($request->time_slot_type === 'multiple' && $validated['time_slots']) {
            // Multiple time slots booking
            $venueAmount = 0;
            foreach ($validated['time_slots'] as $slot) {
                $pricePerSlot = match ($slot) {
                    'morning' => $venue->price_morning ?? $venue->price_per_day,
                    'afternoon' => $venue->price_afternoon ?? $venue->price_per_day,
                    'evening' => $venue->price_evening ?? $venue->price_per_day,
                    default => $venue->price_per_day
                };
                $venueAmount += $pricePerSlot * $days;
            }
        } else {
            // Full day booking uses the dedicated full day price
            $venueAmount = $venue->price_per_day * $days;
        }

        // Calculate add-ons amount
        $addonsAmount = 0;
        $selectedAddons = [];
        if ($request->addons) {
            $addons = \App\Models\VenueAddon::whereIn('id', $request->addons)->get();
            foreach ($addons as $addon) {
                $quantity = $request->addon_quantities[$addon->id] ?? 1;

                // Check stock availability (past events take no stock)
                if (! $isPastEntry && $addon->track_stock && $addon->stock_quantity < $quantity) {
                    return back()->withErrors(['addons' => "Insufficient stock for {$addon->name}. Only {$addon->stock_quantity} available."])->withInput();
                }

                $subtotal = $addon->price * $quantity;
                $addonsAmount += $subtotal;
                $selectedAddons[$addon->id] = [
                    'quantity' => $quantity,
                    'price_at_booking' => $addon->price,
                ];
            }
        }

        $originalAmount = $venueAmount + $addonsAmount;

        // Apply discount if provided
        $discountAmount = 0;
        $discountPercentage = null;

        if ($request->discount_type && $request->discount_value > 0) {
            if ($request->discount_type === 'amount') {
                $discountAmount = min($request->discount_value, $originalAmount);
                $discountPercentage = ($discountAmount / $originalAmount) * 100;
            } elseif ($request->discount_type === 'percentage') {
                $discountPercentage = min($request->discount_value, 100);
                $discountAmount = ($originalAmount * $discountPercentage) / 100;
            }
        }

        $finalAmount = $originalAmount - $discountAmount;

        $validated['staff_id'] = auth()->id();
        $validated['original_amount'] = $originalAmount;
        $validated['discount_amount'] = $discountAmount;
        $validated['discount_percentage'] = $discountPercentage;
        $validated['total_amount'] = $finalAmount;
        $validated['status'] = 'pending'; // Stays pending until payment is verified

        // Wrap booking creation, addon attachment, and stock decrement in a transaction
        $booking = DB::transaction(function () use ($validated, $selectedAddons, $isPastEntry, $pastEntries) {
            $booking = Booking::create($validated);

            if (! empty($selectedAddons)) {
                $booking->addons()->attach($selectedAddons);

                // Past events record their add-ons but never take stock
                foreach ($isPastEntry ? [] : $selectedAddons as $addonId => $data) {
                    $addon = \App\Models\VenueAddon::find($addonId);
                    if ($addon && $addon->track_stock) {
                        $addon->decrement('stock_quantity', $data['quantity']);
                    }
                }
            }

            if ($isPastEntry) {
                $pastEntries->recordEncoding($booking, auth()->user());
            }

            return $booking;
        });

        if ($isPastEntry) {
            return redirect()->route('admin.bookings.show', $booking)->with('success', auth()->user()->isAdmin()
                ? 'Past event recorded as completed and approved under your name.'
                : 'Past event saved and sent to an admin for approval.');
        }

        // Load relationships for email (outside transaction)
        $booking->load(['venue', 'package', 'addons']);

        // Send email notification after successful transaction
        try {
            // Client email is optional; skip when the booking has none.
            if ($booking->hasClientEmail()) {
                Mail::to($booking->client_email)->send(new BookingStatusNotification($booking));
            }
        } catch (\Exception $e) {
            \Log::error('Failed to send new booking email: '.$e->getMessage());
        }

        return redirect()->route('admin.bookings.show', $booking)
            ->with('success', 'Booking created successfully! Status is pending until payment is verified.');
    }

    public function show(Booking $booking)
    {
        $booking->load(['venue', 'package', 'platform', 'staff', 'approver', 'changeLogs.user', 'payments.verifiedBy']);

        return view('admin.bookings.show', compact('booking'));
    }

    /**
     * Opens the edit form. Past events can be edited by admins only.
     *
     * @see docs/decisions/2026-12-07-encode-past-events.md
     */
    public function edit(Booking $booking)
    {
        abort_if($booking->isPastEntry() && ! auth()->user()->isAdmin(), 403, 'Only admins can edit past events.');

        $venues = Venue::with(['activePackages', 'platformRates'])->where('is_active', true)->get();
        // Active platforms, plus the booking's own platform if it has since been deactivated
        $platforms = \App\Models\BookingPlatform::query()
            ->where(fn ($q) => $q->where('is_active', true)->orWhere('id', $booking->booking_platform_id))
            ->ordered()
            ->get();

        $venuePackages = $venues->mapWithKeys(function ($venue) {
            return [$venue->id => $venue->activePackages->map(function ($package) {
                return [
                    'id' => $package->id,
                    'name' => $package->name,
                    'price' => $package->price,
                    'price_morning' => $package->price_morning,
                    'price_afternoon' => $package->price_afternoon,
                    'price_evening' => $package->price_evening,
                    'has_time_based_pricing' => $package->has_time_based_pricing,
                ];
            })];
        });

        return view('admin.bookings.edit', compact('booking', 'venues', 'venuePackages', 'platforms'));
    }

    /**
     * Saves an edited booking. Past events: admins only, the date stays in the past,
     * the status is kept, and every changed field is logged under the admin's name.
     *
     * @see docs/decisions/2026-12-07-encode-past-events.md
     */
    public function update(Request $request, Booking $booking, PastEntryService $pastEntries)
    {
        $isPastEntry = $booking->isPastEntry();
        abort_if($isPastEntry && ! auth()->user()->isAdmin(), 403, 'Only admins can edit past events.');

        $validated = $request->validate([
            'venue_id' => 'required|exists:venues_and_suites,id',
            'package_id' => 'nullable|exists:venue_packages,id',
            'client_name' => 'required|string|max:255',
            'client_email' => 'nullable|email',
            'client_phone' => 'required|string',
            'booking_date' => $isPastEntry ? 'required|date|before:today' : 'required|date|after_or_equal:today',
            'number_of_days' => 'nullable|integer|min:1|max:365',
            'time_slot_type' => 'nullable|in:full_day,multiple',
            'time_slots' => 'nullable|array',
            'time_slots.*' => 'in:morning,afternoon,evening',
            // Past events keep their status; the edit form hides the dropdown for them
            'status' => $isPastEntry ? 'nullable' : 'required|in:pending,confirmed,cancelled,completed',
            'notes' => 'nullable|string',
            // Active platforms, or the booking's current one even if since deactivated
            'booking_platform_id' => ['nullable', 'integer', \Illuminate\Validation\Rule::exists('booking_platforms', 'id')
                ->where(fn ($q) => $q->where('is_active', true)->orWhere('id', $booking->booking_platform_id))],
            'platform_reference' => 'nullable|string|max:100',
        ], [
            'booking_platform_id.exists' => 'The selected booking platform is not available.',
            'booking_date.after_or_equal' => 'Cannot book past dates. Please select today or a future date.',
            'booking_date.before' => 'A past event must stay dated before today.',
        ]);

        if ($isPastEntry) {
            $validated['status'] = $booking->status;
        }

        // Additional check for past dates (past events must stay in the past)
        $bookingDate = \Carbon\Carbon::parse($validated['booking_date']);
        if (! $isPastEntry && $bookingDate->isPast() && ! $bookingDate->isToday()) {
            return back()->withErrors([
                'booking_date' => 'Cannot update to a past date. The selected date has already passed. Please choose today or a future date.',
            ])->withInput();
        }

        // Validate time slot combination
        if (! empty($validated['time_slots']) && count($validated['time_slots']) === 2) {
            $slots = $validated['time_slots'];
            if (in_array('morning', $slots) && in_array('evening', $slots)) {
                return back()->withErrors([
                    'time_slots' => 'Invalid time slot combination. You can only select Morning + Afternoon or Afternoon + Evening.',
                ])->withInput();
            }
        }

        $venue = Venue::findOrFail($validated['venue_id']);

        $days = $request->number_of_days ?? 1;
        $validated['number_of_days'] = $days;

        $bookingDate = \Carbon\Carbon::parse($validated['booking_date']);
        if ($venue->type === 'suite' && $days > 1) {
            $validated['end_date'] = $bookingDate->copy()->addDays($days - 1)->format('Y-m-d');
        } else {
            $validated['end_date'] = $validated['booking_date'];
        }

        if ($isPastEntry && ! $pastEntries->hasEnded($validated['end_date'])) {
            return back()->withErrors([
                'number_of_days' => 'A past event must have ended before today. Shorten the stay or move the date.',
            ])->withInput();
        }

        $requestedTimeSlots = ($request->time_slot_type === 'multiple' && ! empty($validated['time_slots']))
            ? $validated['time_slots']
            : [];

        if (! $venue->isAvailable($validated['booking_date'], $validated['end_date'], $booking->id, $requestedTimeSlots)) {
            $errorMessage = ! empty($requestedTimeSlots)
                ? 'One or more selected time slots are already booked for this date.'
                : 'Venue is not available for selected date range.';

            return back()->withErrors(['booking_date' => $errorMessage])->withInput();
        }

        // Rate source applies to suites only; venues always store null.
        $validated['booking_platform_id'] = null;
        $validated['rate_per_night'] = null;
        if ($venue->type !== 'suite') {
            $validated['platform_reference'] = null;
        }

        // Recalculate amount — mirrors store() logic
        if ($venue->type === 'suite') {
            $platformId = isset($request->booking_platform_id) && $request->booking_platform_id !== ''
                ? (int) $request->booking_platform_id
                : null;

            // Keep the rate the booking was made at while the suite and rate source are unchanged;
            // a different suite or rate source is re-quoted at today's rate.
            $unchanged = $booking->rate_per_night !== null
                && (int) $booking->venue_id === (int) $venue->id
                && ($booking->booking_platform_id === null ? null : (int) $booking->booking_platform_id) === $platformId;

            if ($unchanged) {
                $ratePerNight = (float) $booking->rate_per_night;
            } else {
                $quote = app(\App\Services\Venue\SuiteRateService::class)->quote($venue, $platformId);
                $ratePerNight = $quote->ratePerNight;
                $platformId = $quote->platformId();
            }

            $venueAmount = round($ratePerNight * $days, 2);
            $validated['booking_platform_id'] = $platformId;
            $validated['rate_per_night'] = $ratePerNight;
            $validated['package_id'] = null;
            if ($platformId === null) {
                $validated['platform_reference'] = null;
            }
        } elseif ($request->package_id) {
            $package = \App\Models\VenuePackage::findOrFail($request->package_id);

            if ($request->time_slot_type === 'multiple' && ! empty($validated['time_slots'])) {
                $venueAmount = 0;
                foreach ($validated['time_slots'] as $slot) {
                    $venueAmount += $package->hasTimeBasedPricing()
                        ? $package->getPriceForTimeSlot($slot) * $days
                        : $package->price * $days;
                }
            } elseif ($package->hasTimeBasedPricing() && ! empty($validated['time_slots'])) {
                $venueAmount = 0;
                foreach ($validated['time_slots'] as $slot) {
                    $venueAmount += $package->getPriceForTimeSlot($slot) * $days;
                }
            } else {
                $venueAmount = $package->hasTimeBasedPricing()
                    ? ($package->getPriceForTimeSlot('morning') + $package->getPriceForTimeSlot('afternoon') + $package->getPriceForTimeSlot('evening')) * $days
                    : $package->price * $days;
            }

            $validated['package_id'] = $request->package_id;
        } elseif ($request->time_slot_type === 'multiple' && ! empty($validated['time_slots'])) {
            $venueAmount = 0;
            foreach ($validated['time_slots'] as $slot) {
                $pricePerSlot = match ($slot) {
                    'morning' => $venue->price_morning ?? $venue->price_per_day,
                    'afternoon' => $venue->price_afternoon ?? $venue->price_per_day,
                    'evening' => $venue->price_evening ?? $venue->price_per_day,
                    default => $venue->price_per_day
                };
                $venueAmount += $pricePerSlot * $days;
            }
            $validated['package_id'] = null;
        } else {
            $validated['package_id'] = null;
            $venueAmount = $venue->price_per_day * $days;
        }

        $validated['total_amount'] = $venueAmount;

        if ($isPastEntry) {
            unset($validated['time_slot_type']);
            $changes = $pastEntries->updateWithLog($booking, $validated, auth()->user());

            return redirect()->route('admin.bookings.show', $booking)->with('success', $changes === []
                ? 'No changes to save.'
                : 'Past event updated. '.count($changes).' change(s) logged under your name.');
        }

        $booking->update($validated);

        return redirect()->route('admin.bookings.show', $booking)
            ->with('success', 'Booking updated successfully!');
    }

    public function destroy(Booking $booking)
    {
        $booking->delete();

        return redirect()->route('admin.bookings.index')
            ->with('success', 'Booking deleted successfully!');
    }

    /**
     * Confirms a booking by hand. A past event awaiting approval can only be approved or rejected by an admin.
     *
     * @see docs/decisions/2026-12-07-encode-past-events.md
     */
    public function confirm(Booking $booking)
    {
        if ($booking->isAwaitingApproval()) {
            return back()->withErrors(['booking' => 'This past event is awaiting admin approval.']);
        }

        $previousStatus = $booking->status;
        $booking->update(['status' => 'confirmed']);

        // Load package relationship for email
        $booking->load(['venue', 'package']);

        // Send email notification
        try {
            // Client email is optional; skip when the booking has none.
            if ($booking->hasClientEmail()) {
                Mail::to($booking->client_email)->send(new BookingStatusNotification($booking, $previousStatus));
            }
        } catch (\Exception $e) {
            // Log error but don't fail the status update
            \Log::error('Failed to send booking confirmation email: '.$e->getMessage());
        }

        return redirect()->route('admin.bookings.index')
            ->with('success', 'Booking confirmed successfully! Email notification sent to client.');
    }

    /**
     * Cancels a booking and returns its add-on stock. Past events took no stock and send no email.
     *
     * @see docs/decisions/2026-12-07-encode-past-events.md
     */
    public function cancel(Booking $booking)
    {
        $previousStatus = $booking->status;

        // Restore addon stock before cancelling (past events never took any)
        $booking->load('addons');
        foreach ($booking->isPastEntry() ? [] : $booking->addons as $addon) {
            if ($addon->track_stock) {
                $quantity = $addon->pivot->quantity ?? 1;
                $addon->increment('stock_quantity', $quantity);
            }
        }

        $booking->update(['status' => 'cancelled']);

        if ($booking->isPastEntry()) {
            return redirect()->route('admin.bookings.index')->with('success', 'Past event cancelled.');
        }

        $booking->load(['venue', 'package']);

        try {
            // Client email is optional; skip when the booking has none.
            if ($booking->hasClientEmail()) {
                Mail::to($booking->client_email)->send(new BookingStatusNotification($booking, $previousStatus));
            }
        } catch (\Exception $e) {
            \Log::error('Failed to send booking cancellation email: '.$e->getMessage());
        }

        return redirect()->route('admin.bookings.index')
            ->with('success', 'Booking cancelled successfully! Email notification sent to client.');
    }

    /**
     * Marks a booking completed by hand. A past event awaiting approval is completed only by an admin's approval.
     *
     * @see docs/decisions/2026-12-07-encode-past-events.md
     */
    public function complete(Booking $booking)
    {
        if ($booking->isAwaitingApproval()) {
            return back()->withErrors(['booking' => 'This past event is awaiting admin approval.']);
        }

        $previousStatus = $booking->status;
        $booking->update(['status' => 'completed']);

        // Load package relationship for email
        $booking->load(['venue', 'package']);

        // Send email notification
        try {
            // Client email is optional; skip when the booking has none.
            if ($booking->hasClientEmail()) {
                Mail::to($booking->client_email)->send(new BookingStatusNotification($booking, $previousStatus));
            }
        } catch (\Exception $e) {
            // Log error but don't fail the status update
            \Log::error('Failed to send booking completion email: '.$e->getMessage());
        }

        return redirect()->route('admin.bookings.index')
            ->with('success', 'Booking marked as completed! Email notification sent to client.');
    }

    public function calendar()
    {
        return redirect()->route('admin.bookings.create');
    }

    public function calendarData(Request $request)
    {
        $year = (int) ($request->year ?? date('Y'));
        $month = (int) ($request->month ?? date('n'));
        $month = max(1, min(12, $month));
        $year = max(2020, min(2030, $year));

        $start = Carbon::createFromDate($year, $month, 1)->startOfMonth();
        $end = $start->copy()->endOfMonth();

        $venues = Venue::where('is_active', true)->orderBy('type')->orderBy('name')->get();

        $bookings = Booking::with(['venue', 'package'])
            ->whereIn('venue_id', $venues->pluck('id'))
            ->where('status', '!=', 'cancelled')
            ->where(function ($q) use ($start, $end) {
                $q->whereBetween('booking_date', [$start, $end])
                    ->orWhereBetween('end_date', [$start, $end])
                    ->orWhere(function ($q2) use ($start, $end) {
                        $q2->where('booking_date', '<=', $start)
                            ->where('end_date', '>=', $end);
                    });
            })
            ->get();

        $slotStartHours = ['morning' => 8, 'afternoon' => 13, 'evening' => 18];
        $todayPassedSlots = [];
        foreach ($slotStartHours as $slot => $startHour) {
            if (Carbon::now()->hour >= $startHour) {
                $todayPassedSlots[] = $slot;
            }
        }

        $days = [];
        $current = $start->copy();
        while ($current <= $end) {
            $dateStr = $current->format('Y-m-d');
            $isToday = $current->isToday();
            $isPast = $current->isPast() && ! $isToday;
            $passedSlots = $isToday ? $todayPassedSlots : [];

            $dayData = [
                'date' => $dateStr,
                'day' => $current->day,
                'day_name' => $current->format('D'),
                'is_today' => $isToday,
                'is_past' => $isPast,
                'is_weekend' => $current->isWeekend(),
                'venues' => [],
            ];

            foreach ($venues as $venue) {
                $dayBookings = $bookings->filter(function ($b) use ($venue, $dateStr) {
                    return $b->venue_id === $venue->id
                        && $b->booking_date->format('Y-m-d') <= $dateStr
                        && $b->end_date->format('Y-m-d') >= $dateStr;
                });

                $dayData['venues'][$venue->id] = [
                    'bookings' => $dayBookings->map(function ($b) {
                        return [
                            'id' => $b->id,
                            'reference' => $b->booking_reference,
                            'client_name' => $b->client_name,
                            'client_email' => $b->client_email,
                            'client_phone' => $b->client_phone,
                            'status' => $b->status,
                            'payment_status' => $b->payment_status,
                            'total_amount' => $b->total_amount,
                            'time_slots' => $b->getTimeSlotsDisplay(),
                            'time_slots_raw' => $b->getTimeSlots(),
                            'package' => $b->package?->name,
                            'booking_date' => $b->booking_date->format('M d, Y'),
                            'end_date' => $b->end_date->format('M d, Y'),
                            'number_of_days' => $b->number_of_days ?? 1,
                        ];
                    })->values(),
                    'availability' => $this->calculateVenueDayAvailability($venue, $dayBookings, $isPast, $passedSlots),
                ];
            }

            $days[] = $dayData;
            $current->addDay();
        }

        $totalVenues = $venues->count();
        $occupiedDays = 0;
        $partialDays = 0;
        $totalDays = count($days) * $totalVenues;
        foreach ($days as $day) {
            foreach ($day['venues'] as $venueDay) {
                if ($venueDay['availability']['status'] === 'partially-booked') {
                    $partialDays++;
                } elseif ($venueDay['availability']['status'] === 'fully-booked') {
                    $occupiedDays++;
                }
            }
        }

        return response()->json([
            'year' => $year,
            'month' => $month,
            'month_name' => $start->format('F Y'),
            'prev' => ['year' => $start->copy()->subMonth()->year, 'month' => $start->copy()->subMonth()->month],
            'next' => ['year' => $start->copy()->addMonth()->year, 'month' => $start->copy()->addMonth()->month],
            'venues' => $venues->map(fn ($v) => [
                'id' => $v->id,
                'name' => $v->name,
                'type' => $v->type,
                'capacity' => $v->capacity,
                'room_number' => $v->room_number,
            ]),
            'days' => $days,
            'stats' => [
                'total_venues' => $totalVenues,
                'occupied' => $occupiedDays,
                'partial' => $partialDays,
                'available' => $totalDays - $occupiedDays - $partialDays,
                'occupancy_rate' => $totalDays > 0 ? round((($occupiedDays + $partialDays) / $totalDays) * 100, 1) : 0,
            ],
        ]);
    }

    /**
     * Day availability for one venue on the calendar.
     *
     * - Past days show their real availability, so a free past date can be clicked to encode a past event.
     * - Today hides slots that have already started.
     *
     * @see docs/decisions/2026-12-07-encode-past-events.md
     *
     * @param  list<string>  $passedSlots  Slots already started today (empty for other days).
     * @return array{status: string, can_book: bool, booked_slots: list<string>, available_slots: list<string>}
     */
    private function calculateVenueDayAvailability(Venue $venue, $dayBookings, bool $isPast, array $passedSlots = []): array
    {
        if ($venue->type === 'suite') {
            if ($dayBookings->isNotEmpty()) {
                return [
                    'status' => 'fully-booked',
                    'can_book' => false,
                    'booked_slots' => ['suite'],
                    'available_slots' => [],
                ];
            }

            return [
                'status' => 'available',
                'can_book' => true,
                'booked_slots' => [],
                'available_slots' => ['suite'],
            ];
        }

        $bookedSlots = [];
        foreach ($dayBookings as $booking) {
            $slots = $booking->getTimeSlots();
            if (empty($slots)) {
                return [
                    'status' => 'fully-booked',
                    'can_book' => false,
                    'booked_slots' => ['full-day'],
                    'available_slots' => [],
                ];
            }

            $bookedSlots = array_merge($bookedSlots, $slots);
        }

        $bookedSlots = array_values(array_unique($bookedSlots));
        $allSlots = ['morning', 'afternoon', 'evening'];
        $unavailableSlots = array_values(array_unique(array_merge($bookedSlots, $passedSlots)));
        $availableSlots = array_values(array_diff($allSlots, $unavailableSlots));

        if (empty($availableSlots)) {
            // If there are no actual bookings, all slots are just time-expired — not truly "fully booked"
            if (empty($bookedSlots)) {
                return [
                    'status' => 'time-passed',
                    'can_book' => false,
                    'booked_slots' => [],
                    'available_slots' => [],
                ];
            }

            return [
                'status' => 'fully-booked',
                'can_book' => false,
                'booked_slots' => $bookedSlots,
                'available_slots' => [],
            ];
        }

        if (empty($bookedSlots)) {
            return [
                'status' => 'available',
                'can_book' => true,
                'booked_slots' => [],
                'available_slots' => $availableSlots,
            ];
        }

        return [
            'status' => 'partially-booked',
            'can_book' => true,
            'booked_slots' => $bookedSlots,
            'available_slots' => $availableSlots,
        ];
    }
}
