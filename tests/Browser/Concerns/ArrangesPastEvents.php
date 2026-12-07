<?php

declare(strict_types=1);

namespace Tests\Browser\Concerns;

use App\Models\Booking;
use App\Models\User;
use App\Models\Venue;
use App\Services\Booking\PastEntryService;

/**
 * "Given" steps for past events: bookings encoded after the stay ended.
 * Built through the model and PastEntryService where the encoding UI is not the subject.
 *
 * @see docs/decisions/2026-12-07-encode-past-events.md
 */
trait ArrangesPastEvents
{
    /** Given "Staff User" encoded a past 2-night stay (5 days ago) that awaits approval. */
    protected function staffEncodedPastStay(Venue $suite, string $clientName): Booking
    {
        return app(PastEntryService::class)
            ->recordEncoding($this->pastStay($suite, $clientName, 'pending'), $this->userWithEmail('staff@iconvenue.com'));
    }

    /** Given "Admin User" encoded a past 2-night stay (5 days ago), recorded as Completed straight away. */
    protected function adminEncodedPastStay(Venue $suite, string $clientName): Booking
    {
        return app(PastEntryService::class)
            ->recordEncoding($this->pastStay($suite, $clientName, 'pending'), $this->userWithEmail('admin@iconvenue.com'));
    }

    /** A 2-night stay at ₱2,500 a night that started 5 days ago, created by Staff User. */
    protected function pastStay(Venue $suite, string $clientName, string $status): Booking
    {
        return Booking::create([
            'venue_id' => $suite->id,
            'staff_id' => $this->userWithEmail('staff@iconvenue.com')->id,
            'client_name' => $clientName,
            'client_email' => 'guest@example.com',
            'client_phone' => '09171234567',
            'booking_date' => now()->subDays(5)->toDateString(),
            'end_date' => now()->subDays(4)->toDateString(),
            'number_of_days' => 2,
            'original_amount' => 5000,
            'discount_amount' => 0,
            'total_amount' => 5000,
            'rate_per_night' => 2500,
            'status' => $status,
            'payment_status' => 'unpaid',
        ]);
    }

    protected function userWithEmail(string $email): User
    {
        return User::where('email', $email)->firstOrFail();
    }
}
