<?php

declare(strict_types=1);

namespace Tests\Browser\Bookings;

use App\Models\Booking;
use App\Models\User;
use App\Models\Venue;
use Laravel\Dusk\Browser;
use Tests\Browser\Concerns\ArrangesPastEvents;
use Tests\Browser\Concerns\ArrangesSuiteRates;
use Tests\Browser\Pages\BookingCalendarPage;
use Tests\Browser\Pages\EncodePastEventPage;
use Tests\DuskTestCase;

/**
 * @feature features/bookings/encode-past-events.feature
 *
 * @see docs/decisions/2026-12-07-encode-past-events.md
 */
class EncodePastEventsTest extends DuskTestCase
{
    use ArrangesPastEvents;
    use ArrangesSuiteRates;

    private const STAFF_PROMPT = 'Send this past event to an admin for approval? It is saved under your name (Staff User).';

    private const ADMIN_PROMPT = 'Record this past event as Completed and approve it under your name (Admin User)?';

    private Venue $deluxe;

    private string $fiveDaysAgo;

    /** Background: Deluxe Suite at ₱2,500 regular rate. */
    protected function setUp(): void
    {
        parent::setUp();

        $this->deluxe = $this->suite('Deluxe Suite', 2500.00);
        $this->fiveDaysAgo = now()->subDays(5)->toDateString();
    }

    /** @scenario features/bookings/encode-past-events.feature:9 */
    public function test_staff_encodes_a_past_event_to_send_it_for_admin_approval(): void
    {
        $this->browse(function (Browser $browser) {
            $this->signInAsStaff($browser);
            $this->clickPastDay($browser, $this->fiveDaysAgo)
                ->assertSeeIn('@past-date-warning', 'This date has already passed')
                ->assertSeeIn('@past-date-warning', 'Deluxe Suite · '.now()->subDays(5)->format('M j, Y'))
                ->assertSeeIn('@past-date-warning', 'needs admin approval');
            $this->continueToForm($browser, $this->fiveDaysAgo)
                ->assertSeeIn('@past-entry-banner', 'needs admin approval')
                ->encodeStay(2, 'Juan dela Cruz')
                ->submitAndConfirm(self::STAFF_PROMPT);

            $browser->assertSeeIn('@booking-status-badge', 'Pending')
                ->assertSeeIn('@past-entry-panel', 'awaiting admin approval')
                ->assertSeeIn('@past-entry-encoded-by', 'Encoded by Staff User')
                ->assertMissing('@past-entry-approved-by')
                ->assertSeeIn('@change-history', 'Staff User encoded this booking');
        });

        $booking = Booking::where('client_name', 'Juan dela Cruz')->sole();
        $this->assertTrue($booking->is_past_entry);
        $this->assertTrue($booking->isAwaitingApproval());
        $this->assertSame('pending', $booking->status);
        $this->assertSame($this->staffUser()->id, $booking->staff_id);
        $this->assertSame(now()->subDays(4)->toDateString(), $booking->end_date->toDateString());
    }

    /** @scenario features/bookings/encode-past-events.feature:22 */
    public function test_admin_approves_a_staff_encoded_past_event_to_record_it_as_completed(): void
    {
        $booking = $this->staffEncodedPastStay($this->deluxe, 'Juan dela Cruz');

        $this->browse(function (Browser $browser) use ($booking) {
            $this->signInAsAdmin($browser)
                ->assertSeeIn('@awaiting-approval-alert', '1 past event encoded by staff is awaiting your approval');

            $browser->visit('/admin/bookings')
                ->waitForPageToSettle()
                ->assertSeeIn('@awaiting-approval-tab', 'Awaiting approval (1)')
                ->clickAndWaitForReload('@awaiting-approval-tab')
                ->waitForPageToSettle()
                ->assertSee('Juan dela Cruz')
                ->assertSeeIn("@past-entry-badge-{$booking->id}", 'Past event – awaiting approval');

            $this->openBooking($browser, $booking)
                ->click('@approve-past')
                ->waitForDialog(5)
                ->assertDialogOpened('Approve this past event and record it as Completed under your name?')
                ->acceptDialog()
                ->waitFor('@past-entry-approved-by', 15)
                ->waitForPageToSettle()
                ->assertSeeIn('@booking-status-badge', 'Completed')
                ->assertSeeIn('@past-entry-approved-by', 'Approved by Admin User')
                ->assertDontSeeIn('@past-entry-panel', 'awaiting admin approval')
                ->assertMissing('@approve-past')
                ->assertSeeIn('@change-history', 'Admin User approved this booking');
        });

        $booking->refresh();
        $this->assertSame('completed', $booking->status);
        $this->assertSame(Booking::APPROVAL_APPROVED, $booking->approval_status);
        $this->assertSame($this->adminUser()->id, $booking->approved_by);
    }

    /** @scenario features/bookings/encode-past-events.feature:33 */
    public function test_admin_rejects_a_staff_encoded_past_event_to_remove_it_from_the_records(): void
    {
        $booking = $this->staffEncodedPastStay($this->deluxe, 'Juan dela Cruz');

        $this->browse(function (Browser $browser) use ($booking) {
            $this->signInAsAdmin($browser);
            $this->openBooking($browser, $booking)
                ->click('@reject-past')
                ->waitFor('@rejection-reason')
                ->type('@rejection-reason', 'Duplicate entry')
                ->click('@confirm-reject-past')
                ->waitFor('@toast-success', 15)
                ->waitForPageToSettle()
                ->assertSeeIn('@toast-success', "Past event {$booking->booking_reference} rejected and removed from the records.")
                ->assertPathIs('/admin/bookings')
                ->assertSeeIn('@awaiting-approval-tab', 'Awaiting approval (0)')
                ->assertMissing("@past-entry-badge-{$booking->id}")
                ->assertDontSee('Juan dela Cruz');
        });

        $this->assertSoftDeleted('bookings', [
            'id' => $booking->id,
            'approval_status' => Booking::APPROVAL_REJECTED,
            'rejection_reason' => 'Duplicate entry',
            'approved_by' => $this->adminUser()->id,
        ]);
    }

    /** @scenario features/bookings/encode-past-events.feature:40 */
    public function test_admin_encodes_a_past_event_to_record_it_as_completed_straight_away(): void
    {
        $this->browse(function (Browser $browser) {
            $this->signInAsAdmin($browser);
            $this->clickPastDay($browser, $this->fiveDaysAgo)
                ->assertSeeIn('@past-date-warning', 'Completed')
                ->assertDontSeeIn('@past-date-warning', 'needs admin approval');
            $this->continueToForm($browser, $this->fiveDaysAgo)
                ->assertSeeIn('@past-entry-banner', 'Completed')
                ->assertDontSeeIn('@past-entry-banner', 'needs admin approval')
                ->encodeStay(2, 'Maria Santos')
                ->submitAndConfirm(self::ADMIN_PROMPT);

            $browser->assertSeeIn('@booking-status-badge', 'Completed')
                ->assertSeeIn('@past-entry-encoded-by', 'Encoded by Admin User')
                ->assertSeeIn('@past-entry-approved-by', 'Approved by Admin User')
                ->assertDontSeeIn('@past-entry-panel', 'awaiting admin approval')
                ->assertMissing('@approve-past')
                ->assertMissing('@reject-past');
        });

        $booking = Booking::where('client_name', 'Maria Santos')->sole();
        $this->assertSame('completed', $booking->status);
        $this->assertSame(Booking::APPROVAL_APPROVED, $booking->approval_status);
        $this->assertSame($this->adminUser()->id, $booking->approved_by);
    }

    /** @scenario features/bookings/encode-past-events.feature:52 */
    public function test_staff_encodes_a_past_event_that_clashes_with_an_existing_booking_to_see_it_blocked(): void
    {
        $this->pastStay($this->deluxe, 'Ana Existing', 'completed');

        $this->browse(function (Browser $browser) {
            $sixDaysAgo = now()->subDays(6)->toDateString();

            // The booked day opens no warning: taken past dates are not clickable.
            // (The cell itself, not the booking chip in it, which opens the booking details.)
            $calendar = new BookingCalendarPage;
            $this->signInAsStaff($browser)->visit($calendar);
            $calendar->showMonthOf($browser, $this->deluxe->id, $this->fiveDaysAgo);
            $browser->script("document.querySelector('[dusk=\"day-{$this->deluxe->id}-{$this->fiveDaysAgo}\"]').click();");
            $browser->pause(500)
                ->assertMissing('@past-date-warning')
                ->assertPathIs('/admin/bookings/create')
                ->assertQueryStringMissing('booking_date');

            // A free day just before it, stretched into the booked nights, is refused by the server.
            $calendar->clickDay($browser, $this->deluxe->id, $sixDaysAgo);
            $browser->waitFor('@past-date-warning');
            $this->continueToForm($browser, $sixDaysAgo)
                ->encodeStay(3, 'Pedro Reyes')
                ->submitAndConfirm(self::STAFF_PROMPT, '@toast-errors');

            $browser->assertSeeIn('@toast-errors', 'not available')
                ->assertPresent('@past-entry-banner');
        });

        $this->assertFalse(Booking::where('client_name', 'Pedro Reyes')->exists());
    }

    /** @scenario features/bookings/encode-past-events.feature:63 */
    public function test_staff_encodes_a_stay_that_has_not_ended_yet_to_be_told_to_book_it_from_today(): void
    {
        $this->browse(function (Browser $browser) {
            $yesterday = now()->subDay()->toDateString();

            $this->signInAsStaff($browser);
            $this->clickPastDay($browser, $yesterday);
            $this->continueToForm($browser, $yesterday)
                ->encodeStay(3, 'Liza Cruz')
                ->submitAndConfirm(self::STAFF_PROMPT, '@toast-errors');

            $browser->assertSeeIn('@toast-errors', 'has not ended yet')
                ->assertSeeIn('@toast-errors', 'Book it from today');
        });

        $this->assertFalse(Booking::where('client_name', 'Liza Cruz')->exists());
    }

    /** @scenario features/bookings/encode-past-events.feature:71 */
    public function test_admin_edits_a_past_event_to_correct_it_with_the_change_logged_under_their_name(): void
    {
        $booking = $this->staffEncodedPastStay($this->deluxe, 'Juan');

        $this->browse(function (Browser $browser) use ($booking) {
            $this->signInAsAdmin($browser);
            $this->openBooking($browser, $booking)
                ->clickAndWaitForReload('@edit-booking')
                ->waitForPageToSettle()
                ->assertPathIs("/admin/bookings/{$booking->id}/edit")
                ->assertSeeIn('@past-entry-edit-note', 'Changes are logged under your name (Admin User)')
                ->assertSeeIn('@booking-status-readonly', 'Pending')
                ->assertMissing('@booking-status')
                ->clear('@client-name')
                ->type('@client-name', 'Juan dela Cruz')
                ->scrollIntoView('@booking-update')
                ->clickAndWaitForReload('@booking-update')
                ->waitForPageToSettle()
                ->assertPathIs("/admin/bookings/{$booking->id}")
                ->assertSeeIn('@booking-client-name', 'Juan dela Cruz')
                ->assertSeeIn('@booking-status-badge', 'Pending')
                ->assertSeeIn('@change-history', 'Admin User edited this booking')
                ->assertSeeIn('@change-history', 'Client name: Juan → Juan dela Cruz');
        });

        $booking->refresh();
        $this->assertSame('Juan dela Cruz', $booking->client_name);
        $this->assertSame('pending', $booking->status);
        $this->assertTrue($booking->isAwaitingApproval());
    }

    /** @scenario features/bookings/encode-past-events.feature:82 */
    public function test_staff_opens_a_past_event_to_see_that_only_admins_can_edit_it(): void
    {
        $booking = $this->staffEncodedPastStay($this->deluxe, 'Juan dela Cruz');

        $this->browse(function (Browser $browser) use ($booking) {
            $this->signInAsStaff($browser);
            $this->openBooking($browser, $booking)
                ->assertMissing('@edit-booking')
                ->assertSeeIn('@past-entry-edit-locked', 'Only admins can edit past events.')
                ->assertMissing('@approve-past')
                ->assertMissing('@reject-past');
        });
    }

    /** @scenario features/bookings/encode-past-events.feature:90 */
    public function test_staff_cancels_the_past_date_warning_to_stay_on_the_calendar(): void
    {
        $this->browse(function (Browser $browser) {
            $this->signInAsStaff($browser);
            $this->clickPastDay($browser, $this->fiveDaysAgo)
                ->assertSeeIn('@past-date-warning', 'This date has already passed')
                ->click('@past-date-cancel')
                ->waitUntilMissing('@past-date-warning')
                ->assertPathIs('/admin/bookings/create')
                ->assertQueryStringMissing('booking_date')
                ->assertMissing('@booking-submit')
                ->assertVisible((new BookingCalendarPage)->day($this->deluxe->id, $this->fiveDaysAgo));
        });

        $this->assertSame(0, Booking::count());
    }

    /** When I open the booking calendar and click "Deluxe Suite" on a past day. */
    private function clickPastDay(Browser $browser, string $date): Browser
    {
        $browser->visit(new BookingCalendarPage)
            ->clickDay($this->deluxe->id, $date);

        return $browser;
    }

    /** I see the past-date warning, continue, and land on the form in past mode for that day. */
    private function continueToForm(Browser $browser, string $date): Browser
    {
        return $browser->waitFor('@past-date-warning')
            ->clickAndWaitForReload('@past-date-continue')
            ->on(new EncodePastEventPage($this->deluxe->id, $date));
    }

    private function openBooking(Browser $browser, Booking $booking): Browser
    {
        return $browser->visit("/admin/bookings/{$booking->id}")
            ->waitForPageToSettle()
            ->assertPresent('@past-entry-panel');
    }

    private function adminUser(): User
    {
        return User::where('email', 'admin@iconvenue.com')->firstOrFail();
    }
}
