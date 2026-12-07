<?php

declare(strict_types=1);

namespace Tests\Browser\Pages;

use Laravel\Dusk\Browser;

/**
 * The booking form opened from a past day on the calendar: it switches to past-event mode by itself,
 * with the venue/suite and date already filled in.
 *
 * @see docs/decisions/2026-12-07-encode-past-events.md
 */
class EncodePastEventPage extends Page
{
    public function __construct(
        private readonly int $venueId,
        private readonly string $bookingDate,
    ) {}

    public function url(): string
    {
        return "/admin/bookings/create?booking_date={$this->bookingDate}&venue_id={$this->venueId}";
    }

    public function assert(Browser $browser): void
    {
        $browser->waitForPageToSettle()
            ->assertPathIs('/admin/bookings/create')
            ->assertPresent('@past-entry-banner')
            ->assertPresent('@booking-submit')
            ->assertInputValue('@booking-date', $this->bookingDate)
            ->assertSelected('@venue-select', (string) $this->venueId);
    }

    /** Fill in the client and the number of nights for the prefilled suite and date. */
    public function encodeStay(Browser $browser, int $nights, string $clientName): void
    {
        $browser->waitFor('@number-of-days')
            ->type('@client-name', $clientName)
            ->type('@client-email', 'guest'.substr(md5($clientName), 0, 6).'@example.com')
            ->type('@client-phone', '09171234567')
            ->clear('@number-of-days')
            ->type('@number-of-days', (string) $nights);
    }

    /**
     * Submit the form and accept the confirm prompt, checking it says $expectedPrompt.
     * Then wait for $landmark: the booking page on success, the error toast when the form comes back.
     */
    public function submitAndConfirm(Browser $browser, string $expectedPrompt, string $landmark = '@past-entry-panel'): void
    {
        $browser->scrollIntoView('@booking-submit')
            ->click('@booking-submit')
            ->waitForDialog(5)
            ->assertDialogOpened($expectedPrompt)
            ->acceptDialog()
            ->waitFor($landmark, 15)
            ->waitForPageToSettle();
    }
}
