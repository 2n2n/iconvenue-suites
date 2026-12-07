<?php

declare(strict_types=1);

namespace Tests\Browser\Pages;

use Illuminate\Support\Carbon;
use Laravel\Dusk\Browser;

/**
 * The booking calendar staff open from "New Booking": one row per venue/suite, one cell per day.
 */
class BookingCalendarPage extends Page
{
    public function url(): string
    {
        return '/admin/bookings/create';
    }

    public function assert(Browser $browser): void
    {
        $browser->waitForPageToSettle()
            ->assertPathIs('/admin/bookings/create')
            ->waitFor('#calendarTable:not(.hidden)', 10);
    }

    /** Go back month by month (with the previous-month button) until $date's month is shown. */
    public function showMonthOf(Browser $browser, int $venueId, string $date): void
    {
        $monthsBack = Carbon::today()->startOfMonth()->diffInMonths(Carbon::parse($date)->startOfMonth(), true);

        for ($i = 0; $i < (int) $monthsBack; $i++) {
            $browser->click('#prevMonth');
        }

        $browser->waitFor($this->day($venueId, $date), 10);
    }

    /** Click the cell for $venueId on $date (Y-m-d), bringing it to the middle of the scrolling calendar first. */
    public function clickDay(Browser $browser, int $venueId, string $date): void
    {
        $this->showMonthOf($browser, $venueId, $date);

        $selector = '[dusk="day-'.$venueId.'-'.$date.'"]';
        $browser->script("document.querySelector('{$selector}').scrollIntoView({block: 'center', inline: 'center'});");
        $browser->click($this->day($venueId, $date));
    }

    /** Dusk selector of one calendar cell. */
    public function day(int $venueId, string $date): string
    {
        return "@day-{$venueId}-{$date}";
    }

    /** @return array<string, string> */
    public function elements(): array
    {
        return [
            '@warning' => '@past-date-warning',
        ];
    }
}
