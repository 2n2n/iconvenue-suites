<?php

declare(strict_types=1);

namespace Tests\Browser\Dashboard;

use App\Models\Booking;
use Laravel\Dusk\Browser;
use Tests\Browser\Concerns\ArrangesPastEvents;
use Tests\Browser\Concerns\ArrangesSuiteRates;
use Tests\DuskTestCase;

/**
 * @feature features/dashboard/see-past-events-awaiting-approval.feature
 *
 * @see docs/decisions/2026-12-07-encode-past-events.md
 */
class SeePastEventsAwaitingApprovalTest extends DuskTestCase
{
    use ArrangesPastEvents;
    use ArrangesSuiteRates;

    private Booking $juan;

    /** Background: Deluxe Suite, and a staff-encoded past stay for Juan dela Cruz awaiting approval. */
    protected function setUp(): void
    {
        parent::setUp();

        $this->juan = $this->staffEncodedPastStay($this->suite('Deluxe Suite', 2500.00), 'Juan dela Cruz');
    }

    /** @scenario features/dashboard/see-past-events-awaiting-approval.feature:10 */
    public function test_admin_opens_the_dashboard_to_review_past_events_awaiting_approval(): void
    {
        $this->browse(function (Browser $browser) {
            $this->signInAsAdmin($browser)
                ->assertSeeIn('@awaiting-approval-alert', '1 past event encoded by staff is awaiting your approval')
                ->clickAndWaitForReload('@awaiting-approval-alert')
                ->waitForPageToSettle()
                ->assertPathIs('/admin/bookings')
                ->assertQueryStringHas('approval', 'pending')
                ->assertSeeIn('@awaiting-approval-tab', 'Awaiting approval (1)')
                ->assertSee('Juan dela Cruz')
                ->assertSeeIn("@past-entry-badge-{$this->juan->id}", 'Past event – awaiting approval');
        });
    }

    /** @scenario features/dashboard/see-past-events-awaiting-approval.feature:18 */
    public function test_staff_opens_the_dashboard_to_leave_approvals_to_the_admins(): void
    {
        $this->browse(function (Browser $browser) {
            $this->signInAsStaff($browser)
                ->assertMissing('@awaiting-approval-alert');
        });
    }
}
