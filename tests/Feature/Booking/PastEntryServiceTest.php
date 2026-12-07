<?php

declare(strict_types=1);

namespace Tests\Feature\Booking;

use App\Mail\PaymentStatusNotification;
use App\Models\Booking;
use App\Models\BookingChangeLog;
use App\Models\Payment;
use App\Models\Role;
use App\Models\User;
use App\Models\Venue;
use App\Models\VenueAddon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/**
 * Past events: staff entries wait for admin approval, admin entries are approved at once,
 * no emails or stock, and every action and admin edit is logged.
 *
 * @see docs/decisions/2026-12-07-encode-past-events.md
 */
final class PastEntryServiceTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $staff;

    private Venue $suite;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();

        $adminRole = Role::create(['name' => 'admin', 'description' => 'Admin']);
        $staffRole = Role::create(['name' => 'staff', 'description' => 'Staff']);
        $this->admin = User::create(['name' => 'Ana Admin', 'email' => 'admin@example.com', 'password' => 'secret-password', 'role_id' => $adminRole->id, 'is_active' => true]);
        $this->staff = User::create(['name' => 'Sam Staff', 'email' => 'staff@example.com', 'password' => 'secret-password', 'role_id' => $staffRole->id, 'is_active' => true]);

        $this->suite = Venue::create([
            'name' => 'Deluxe Suite', 'room_number' => '101', 'type' => 'suite', 'description' => 'Suite',
            'capacity' => 2, 'price_per_day' => 2500, 'amenities' => [], 'images' => [], 'is_active' => true,
        ]);
    }

    /** @param array<string, mixed> $overrides */
    private function pastPayload(array $overrides = []): array
    {
        return array_merge([
            'is_past_entry' => 1,
            'venue_id' => $this->suite->id,
            'client_name' => 'Juan', 'client_email' => 'juan@example.com', 'client_phone' => '0917',
            'booking_date' => now()->subDays(5)->toDateString(), 'number_of_days' => 2,
            'time_slot_type' => 'full_day',
        ], $overrides);
    }

    private function encodeAs(User $user, array $overrides = []): Booking
    {
        $this->actingAs($user)->post(route('admin.bookings.store'), $this->pastPayload($overrides))
            ->assertSessionHasNoErrors();

        return Booking::latest('id')->firstOrFail();
    }

    public function test_staff_encodes_a_past_event_to_send_it_for_admin_approval(): void
    {
        $booking = $this->encodeAs($this->staff);

        $this->assertTrue($booking->is_past_entry);
        $this->assertSame('pending', $booking->status);
        $this->assertTrue($booking->isAwaitingApproval());
        $this->assertSame($this->staff->id, $booking->staff_id);
        $this->assertNull($booking->approved_by);
        $this->assertDatabaseHas('booking_change_logs', ['booking_id' => $booking->id, 'user_id' => $this->staff->id, 'action' => 'encoded']);
        Mail::assertNothingSent();
    }

    public function test_admin_encodes_a_past_event_to_record_it_as_completed_straight_away(): void
    {
        $booking = $this->encodeAs($this->admin);

        $this->assertSame('completed', $booking->status);
        $this->assertSame(Booking::APPROVAL_APPROVED, $booking->approval_status);
        $this->assertSame($this->admin->id, $booking->approved_by);
        $this->assertNotNull($booking->approved_at);
        Mail::assertNothingSent();
    }

    public function test_admin_approves_a_staff_encoded_past_event_to_record_it_as_completed(): void
    {
        $booking = $this->encodeAs($this->staff);

        $this->actingAs($this->admin)->patch(route('admin.bookings.approve-past', $booking))
            ->assertRedirect(route('admin.bookings.show', $booking));

        $booking->refresh();
        $this->assertSame('completed', $booking->status);
        $this->assertSame(Booking::APPROVAL_APPROVED, $booking->approval_status);
        $this->assertSame($this->admin->id, $booking->approved_by);
        $this->assertDatabaseHas('booking_change_logs', ['booking_id' => $booking->id, 'user_id' => $this->admin->id, 'action' => 'approved']);
    }

    public function test_admin_rejects_a_staff_encoded_past_event_to_remove_it_from_the_records(): void
    {
        $booking = $this->encodeAs($this->staff);

        $this->actingAs($this->admin)->patch(route('admin.bookings.reject-past', $booking), ['rejection_reason' => 'Duplicate entry'])
            ->assertSessionHasNoErrors();

        $this->assertSoftDeleted('bookings', ['id' => $booking->id, 'approval_status' => 'rejected', 'rejection_reason' => 'Duplicate entry', 'approved_by' => $this->admin->id]);
        $this->assertDatabaseHas('booking_change_logs', ['booking_id' => $booking->id, 'action' => 'rejected', 'reason' => 'Duplicate entry']);
    }

    public function test_admin_rejects_a_past_event_without_a_reason_to_be_asked_for_one(): void
    {
        $booking = $this->encodeAs($this->staff);

        $this->actingAs($this->admin)->patch(route('admin.bookings.reject-past', $booking), ['rejection_reason' => '  '])
            ->assertSessionHasErrors('rejection_reason');
        $this->assertNotSoftDeleted('bookings', ['id' => $booking->id]);
    }

    public function test_staff_tries_to_approve_a_past_event_to_be_refused(): void
    {
        $booking = $this->encodeAs($this->staff);

        $this->actingAs($this->staff)->patch(route('admin.bookings.approve-past', $booking))->assertForbidden();
        $this->actingAs($this->staff)->patch(route('admin.bookings.reject-past', $booking), ['rejection_reason' => 'x'])->assertForbidden();
        $this->assertTrue($booking->fresh()->isAwaitingApproval());
    }

    public function test_admin_approves_an_already_approved_past_event_to_be_told_it_is_not_awaiting_approval(): void
    {
        $booking = $this->encodeAs($this->admin);

        $this->actingAs($this->admin)->patch(route('admin.bookings.approve-past', $booking))
            ->assertSessionHasErrors('booking');
    }

    public function test_staff_encodes_a_past_event_with_add_ons_to_record_them_without_taking_stock(): void
    {
        $addon = VenueAddon::create(['name' => 'Extra bed', 'description' => 'Bed', 'price' => 500, 'category' => 'equipment', 'is_active' => true, 'sort_order' => 1]);
        $addon->forceFill(['track_stock' => true, 'stock_quantity' => 1])->save();

        $booking = $this->encodeAs($this->staff, ['addons' => [$addon->id], 'addon_quantities' => [$addon->id => 3]]);

        $this->assertSame(1, (int) $addon->fresh()->stock_quantity);
        $this->assertSame(3, (int) $booking->addons()->first()->pivot->quantity);
        $this->assertEquals(2500 * 2 + 1500, (float) $booking->total_amount);
    }

    public function test_staff_encodes_a_past_event_that_clashes_with_an_existing_booking_to_see_it_blocked(): void
    {
        $this->encodeAs($this->staff);

        $this->actingAs($this->staff)->post(route('admin.bookings.store'), $this->pastPayload())
            ->assertSessionHasErrors('booking_date');
        $this->assertSame(1, Booking::count());
    }

    public function test_staff_encodes_a_stay_that_has_not_ended_yet_to_be_told_to_book_it_from_today(): void
    {
        $this->actingAs($this->staff)->post(route('admin.bookings.store'), $this->pastPayload([
            'booking_date' => now()->subDay()->toDateString(), 'number_of_days' => 3,
        ]))->assertSessionHasErrors('number_of_days');

        $this->actingAs($this->staff)->post(route('admin.bookings.store'), $this->pastPayload([
            'booking_date' => now()->toDateString(),
        ]))->assertSessionHasErrors('booking_date');

        $this->assertSame(0, Booking::count());
    }

    public function test_staff_verifies_full_payment_on_a_completed_past_event_to_keep_it_completed(): void
    {
        $booking = $this->encodeAs($this->admin);
        $payment = Payment::create(['booking_id' => $booking->id, 'amount' => $booking->total_amount, 'payment_method' => 'cash', 'status' => 'pending']);

        $this->actingAs($this->staff)->post(route('admin.payments.verify', $payment))->assertSessionHasNoErrors();

        $booking->refresh();
        $this->assertSame('completed', $booking->status);
        $this->assertSame('paid', $booking->payment_status);
        Mail::assertNothingSent();
    }

    public function test_staff_rejects_a_payment_on_a_past_event_to_correct_it_without_emailing_the_client(): void
    {
        $booking = $this->encodeAs($this->admin);
        $payment = Payment::create(['booking_id' => $booking->id, 'amount' => $booking->total_amount, 'payment_method' => 'cash', 'status' => 'pending']);

        $this->actingAs($this->staff)
            ->post(route('admin.payments.reject', $payment), ['notes' => 'Wrong amount'])
            ->assertSessionHas('success', 'Payment rejected. No email is sent for a past event.');

        $this->assertSame('rejected', $payment->fresh()->status);
        Mail::assertNotSent(PaymentStatusNotification::class);
    }

    public function test_admin_edits_a_past_event_to_correct_it_with_the_change_logged_under_their_name(): void
    {
        $booking = $this->encodeAs($this->staff);
        $newDate = now()->subDays(10)->toDateString();

        $this->actingAs($this->admin)->put(route('admin.bookings.update', $booking), [
            'venue_id' => $this->suite->id,
            'client_name' => 'Juan Dela Cruz',
            'client_email' => $booking->client_email,
            'client_phone' => $booking->client_phone,
            'booking_date' => $newDate,
            'number_of_days' => 2,
            'time_slot_type' => 'full_day',
        ])->assertSessionHasNoErrors();

        $booking->refresh();
        $this->assertSame('pending', $booking->status, 'An admin edit keeps the status');
        $this->assertSame('Juan Dela Cruz', $booking->client_name);

        $log = BookingChangeLog::where('booking_id', $booking->id)->where('action', 'edited')->sole();
        $this->assertSame($this->admin->id, $log->user_id);
        $this->assertSame(['old' => 'Juan', 'new' => 'Juan Dela Cruz'], $log->changes['client_name']);
        $this->assertSame($newDate, $log->changes['booking_date']['new']);
        $this->assertSame(now()->subDays(5)->toDateString(), $log->changes['booking_date']['old']);
    }

    public function test_admin_saves_a_past_event_without_changes_to_log_nothing(): void
    {
        $booking = $this->encodeAs($this->admin);

        $this->actingAs($this->admin)->put(route('admin.bookings.update', $booking), [
            'venue_id' => $this->suite->id,
            'client_name' => $booking->client_name,
            'client_email' => $booking->client_email,
            'client_phone' => $booking->client_phone,
            'booking_date' => $booking->booking_date->toDateString(),
            'number_of_days' => 2,
            'time_slot_type' => 'full_day',
        ])->assertSessionHasNoErrors();

        $this->assertSame(0, BookingChangeLog::where('booking_id', $booking->id)->where('action', 'edited')->count());
    }

    /** @return array<string, mixed> The calendar's availability for the suite on that date. */
    private function calendarDay(\Carbon\CarbonInterface $date): array
    {
        $data = $this->actingAs($this->staff)
            ->getJson(route('admin.bookings.calendar.data', ['year' => $date->year, 'month' => $date->month]))
            ->assertOk()->json();
        $day = collect($data['days'])->firstWhere('date', $date->toDateString());

        return $day['venues'][$this->suite->id]['availability'];
    }

    public function test_staff_opens_the_calendar_to_see_free_past_dates_open_for_encoding(): void
    {
        $pastDay = now()->subDays(5)->startOfDay();
        $this->assertTrue($this->calendarDay($pastDay)['can_book']);

        $this->encodeAs($this->staff);

        $booked = $this->calendarDay($pastDay);
        $this->assertFalse($booked['can_book']);
        $this->assertSame('fully-booked', $booked['status']);
    }

    public function test_staff_continues_from_a_past_calendar_date_to_open_the_form_in_past_event_mode(): void
    {
        $this->actingAs($this->staff)->get(route('admin.bookings.create', [
            'venue_id' => $this->suite->id, 'booking_date' => now()->subDays(3)->toDateString(),
        ]))->assertOk()->assertSee('dusk="past-entry-banner"', false)->assertSee('name="is_past_entry"', false);

        $this->actingAs($this->staff)->get(route('admin.bookings.create', [
            'venue_id' => $this->suite->id, 'booking_date' => now()->addDays(3)->toDateString(),
        ]))->assertOk()->assertDontSee('dusk="past-entry-banner"', false);
    }

    public function test_staff_opens_a_past_event_to_see_that_only_admins_can_edit_it(): void
    {
        $booking = $this->encodeAs($this->staff);

        $this->actingAs($this->staff)->get(route('admin.bookings.show', $booking))
            ->assertOk()->assertSee('Only admins can edit past events.');
        $this->actingAs($this->staff)->get(route('admin.bookings.edit', $booking))->assertForbidden();
        $this->actingAs($this->staff)->put(route('admin.bookings.update', $booking), ['client_name' => 'X'])->assertForbidden();
    }
}
