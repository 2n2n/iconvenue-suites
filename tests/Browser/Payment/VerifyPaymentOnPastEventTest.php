<?php

declare(strict_types=1);

namespace Tests\Browser\Payment;

use App\Models\Booking;
use Illuminate\Support\Facades\Http;
use Laravel\Dusk\Browser;
use Tests\Browser\Concerns\ArrangesPastEvents;
use Tests\Browser\Concerns\ArrangesSuiteRates;
use Tests\DuskTestCase;

/**
 * @feature features/payment/verify-payment-on-past-event.feature
 *
 * @see docs/decisions/2026-12-07-encode-past-events.md
 */
class VerifyPaymentOnPastEventTest extends DuskTestCase
{
    use ArrangesPastEvents;
    use ArrangesSuiteRates;

    private Booking $maria;

    /** Background: Deluxe Suite, and an admin-encoded (Completed) past stay for Maria Santos at ₱5,000.00. */
    protected function setUp(): void
    {
        parent::setUp();

        $this->maria = $this->adminEncodedPastStay($this->suite('Deluxe Suite', 2500.00), 'Maria Santos');
    }

    /** @scenario features/payment/verify-payment-on-past-event.feature:10 */
    public function test_staff_verifies_a_full_payment_on_a_past_event_to_keep_it_completed(): void
    {
        $this->browse(function (Browser $browser) {
            $this->signInAsStaff($browser)
                ->visit("/admin/bookings/{$this->maria->id}")
                ->waitForPageToSettle()
                ->assertSeeIn('@booking-status-badge', 'Completed')
                ->assertSeeIn('@booking-payment-status', 'Unpaid')
                ->clickAndWaitForReload('@add-payment')
                ->waitForPageToSettle()
                ->assertInputValue('@payment-amount', '5000.00')
                ->select('@payment-method', 'Cash')
                ->scrollIntoView('@payment-submit')
                ->clickAndWaitForReload('@payment-submit')
                ->waitForPageToSettle()
                ->assertPathIs("/admin/bookings/{$this->maria->id}")
                ->assertSeeIn('@toast-success', 'Payment verified! The past event is now fully paid.')
                ->assertSeeIn('@booking-status-badge', 'Completed')
                ->assertSeeIn('@booking-payment-status', 'Paid');
        });

        $this->maria->refresh();
        $this->assertSame('completed', $this->maria->status);
        $this->assertSame('paid', $this->maria->payment_status);
        $this->assertSame(1, $this->maria->payments()->where('status', 'verified')->count());
        $this->assertNoEmailMentions($this->maria->booking_reference);
    }

    /** Past events send no emails: Mailpit holds nothing that mentions this booking. */
    private function assertNoEmailMentions(string $bookingReference): void
    {
        $response = Http::get('http://mailpit:8025/api/v1/search', ['query' => $bookingReference]);

        $this->assertTrue($response->successful(), 'Mailpit API is not reachable from the Dusk stack.');
        $this->assertSame(0, (int) $response->json('messages_count'), "An email mentioning {$bookingReference} was sent.");
    }
}
