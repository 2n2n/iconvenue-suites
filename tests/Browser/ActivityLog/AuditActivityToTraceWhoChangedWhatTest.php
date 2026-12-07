<?php

declare(strict_types=1);

namespace Tests\Browser\ActivityLog;

use App\Models\Booking;
use App\Models\Payment;
use App\Models\User;
use App\Models\Venue;
use Laravel\Dusk\Browser;
use Spatie\Activitylog\Facades\CauserResolver;
use Spatie\Activitylog\Models\Activity;
use Tests\Browser\Concerns\ArrangesSuiteRates;
use Tests\Browser\Pages\ActivityLogPage;
use Tests\Browser\Pages\LoginPage;
use Tests\DuskTestCase;

/**
 * @feature features/activity-log/audit-activity-to-trace-who-changed-what.feature
 *
 * Records written in this (test) process have no signed-in user, so "Given Staff User created …"
 * steps set the causer explicitly with CauserResolver. Actions done through the browser are
 * attributed by the app itself.
 */
class AuditActivityToTraceWhoChangedWhatTest extends DuskTestCase
{
    use ArrangesSuiteRates;

    private Venue $suite;

    private Booking $booking;

    /** Background: Deluxe Suite, and Staff User created a pending booking for Maria Santos next week. */
    protected function setUp(): void
    {
        parent::setUp();

        $this->suite = $this->suite('Deluxe Suite', 2500.00);
        $this->booking = $this->bookingFor('Maria Santos', 'maria@example.com', $this->staffUser());
    }

    /** @scenario features/activity-log/audit-activity-to-trace-who-changed-what.feature:10 */
    public function test_admin_views_activity_logs_to_audit_staff_actions(): void
    {
        $reference = $this->booking->booking_reference;

        $this->browse(function (Browser $browser) use ($reference) {
            // Staff User signs in and cancels Maria Santos's booking through the UI.
            $this->signInAsStaff($browser)
                ->visit("/admin/bookings/{$this->booking->id}")
                ->waitForPageToSettle()
                ->click('@cancel-booking')
                ->acceptDialog()
                ->waitForLocation('/admin/bookings');

            $staff = $this->staffUser();
            $cancelled = $this->latestEntry('bookings', 'updated', $this->booking);
            $created = $this->latestEntry('bookings', 'created', $this->booking);
            $signedIn = Activity::query()->where('log_name', 'auth')->where('event', 'login')
                ->where('causer_id', $staff->id)->latest('id')->firstOrFail();

            $this->signInAsAdmin($browser)
                ->click('@nav-activity-log')
                ->on(new ActivityLogPage)
                ->assertSee('Activity Log')
                ->assertSeeIn("@activity-row-{$cancelled->id}", 'Staff User')
                ->assertSeeIn("@activity-row-{$cancelled->id}", 'Staff')
                ->assertSeeIn("@activity-row-{$cancelled->id}", 'changed the status of booking')
                ->assertSeeIn("@activity-row-{$cancelled->id}", $reference)
                ->assertSeeIn("@activity-row-{$created->id}", 'Staff User')
                ->assertSeeIn("@activity-row-{$created->id}", 'created booking')
                ->assertSeeIn("@activity-row-{$created->id}", $reference)
                ->assertSeeIn("@activity-row-{$signedIn->id}", 'Staff User')
                ->assertSeeIn("@activity-row-{$signedIn->id}", 'signed in')
                ->assertSeeIn('@stat-events-today', 'Events today')
                ->assertSeeIn('@stat-events-today', (string) Activity::query()->whereDate('created_at', today())->count());
        });
    }

    /** @scenario features/activity-log/audit-activity-to-trace-who-changed-what.feature:20 */
    public function test_admin_filters_activity_logs_to_find_a_bookings_history(): void
    {
        $other = $this->bookingFor('Juan Cruz', 'juan@example.com', $this->staffUser());
        CauserResolver::setCauser($this->staffUser());
        Payment::create([
            'booking_id' => $this->booking->id,
            'amount' => 1000.00,
            'payment_method' => 'cash',
            'status' => 'pending',
        ]);

        $reference = $this->booking->booking_reference;
        $created = $this->latestEntry('bookings', 'created', $this->booking);
        $payment = Activity::query()->where('log_name', 'payments')->latest('id')->firstOrFail();
        $otherCreated = $this->latestEntry('bookings', 'created', $other);

        $this->browse(function (Browser $browser) use ($reference, $created, $payment, $otherCreated) {
            $this->signInAsAdmin($browser)
                ->visit(new ActivityLogPage)
                ->searchFor($reference)
                ->assertInputValue('@search', $reference)
                ->assertSeeIn("@activity-row-{$created->id}", 'created booking')
                ->assertSeeIn("@activity-row-{$created->id}", $reference)
                ->assertSeeIn("@activity-row-{$payment->id}", 'created payment')
                ->assertSeeIn("@activity-row-{$payment->id}", "₱1,000.00 on {$reference}")
                ->assertMissing("@activity-row-{$otherCreated->id}")
                ->assertDontSeeIn('@activity-list', 'Juan Cruz')
                ->assertDontSeeIn('@activity-list', $otherCreated->subject->booking_reference)
                ->chooseModule('bookings')
                ->assertInputValue('@search', $reference)
                ->assertSeeIn("@activity-row-{$created->id}", 'created booking')
                ->assertSeeIn("@activity-row-{$created->id}", $reference)
                ->assertMissing("@activity-row-{$payment->id}")
                ->assertMissing("@activity-row-{$otherCreated->id}")
                ->searchFor('IVS-1999-9999')
                ->assertSeeIn('@activity-empty', 'No activity matches these filters.')
                ->assertMissing("@activity-row-{$created->id}");
        });
    }

    /** @scenario features/activity-log/audit-activity-to-trace-who-changed-what.feature:35 */
    public function test_admin_picks_an_end_date_before_the_start_date_to_be_told_the_range_is_invalid(): void
    {
        $this->browse(function (Browser $browser) {
            $this->signInAsAdmin($browser)
                ->visit(new ActivityLogPage)
                ->setDates(now()->addDay()->toDateString(), now()->subDay()->toDateString())
                ->clickAndWaitForReload('@apply')
                ->waitForPageToSettle()
                ->assertSeeIn('@activity-filters', 'The to field must be a date after or equal to from.');
        });
    }

    /** @scenario features/activity-log/audit-activity-to-trace-who-changed-what.feature:41 */
    public function test_admin_expands_a_log_entry_to_see_what_changed(): void
    {
        CauserResolver::setCauser(User::where('email', 'admin@iconvenue.com')->firstOrFail());
        $this->booking->update(['status' => 'confirmed', 'discount_amount' => 500.00, 'total_amount' => 2000.00]);
        $confirmed = $this->latestEntry('bookings', 'updated', $this->booking);
        $detail = "@activity-detail-{$confirmed->id}";

        $this->browse(function (Browser $browser) use ($confirmed, $detail) {
            $this->signInAsAdmin($browser)
                ->visit(new ActivityLogPage)
                ->assertSeeIn("@activity-row-{$confirmed->id}", 'Admin User')
                ->assertSeeIn("@activity-row-{$confirmed->id}", 'changed the status of booking')
                ->assertSeeIn("@activity-row-{$confirmed->id}", "{$this->booking->booking_reference}")
                ->assertMissing($detail)
                ->toggle($confirmed->id)
                ->waitFor($detail)
                ->assertSeeIn($detail, 'Status')
                ->assertSeeIn($detail, 'Pending → Confirmed')
                ->assertSeeIn($detail, 'Total amount')
                ->assertSeeIn($detail, '₱2,500.00 → ₱2,000.00')
                ->assertSeeIn($detail, 'Open booking')
                ->assertAttributeContains("{$detail} a", 'href', "/admin/bookings/{$this->booking->id}")
                ->toggle($confirmed->id)
                ->waitUntilMissing($detail)
                ->assertMissing($detail);
        });
    }

    /** @scenario features/activity-log/audit-activity-to-trace-who-changed-what.feature:52 */
    public function test_admin_sees_failed_sign_ins_to_spot_unauthorized_access(): void
    {
        $email = 'intruder@example.com';
        $password = 'not-the-password-'.bin2hex(random_bytes(3));

        $this->browse(function (Browser $browser) use ($email, $password) {
            $browser->visit(new LoginPage)
                ->submitSignIn($email, $password)
                ->on(new LoginPage)
                ->assertSeeIn('@errors', 'The provided credentials do not match our records.');

            $failed = Activity::query()->where('event', 'login_failed')->latest('id')->firstOrFail();
            $row = "@activity-row-{$failed->id}";

            $this->signInAsAdmin($browser)
                ->visit(new ActivityLogPage)
                ->assertSeeIn('@stat-failed-sign-ins', 'Failed sign-ins (24h)')
                ->assertSeeIn('@stat-failed-sign-ins', '1')
                ->clickAndWaitForReload('@show-failed-sign-ins')
                ->on(new ActivityLogPage)
                ->assertQueryStringHas('module', 'auth')
                ->assertQueryStringHas('severity', 'critical')
                ->assertSeeIn($row, 'Unknown')
                ->assertSeeIn($row, 'Not signed in')
                ->assertSeeIn($row, 'failed to sign in')
                ->assertSeeIn($row, "{$email}")
                ->assertSeeIn($row, 'Sign-ins')
                ->assertDontSeeIn('@activity-list', 'Bookings')
                ->assertDontSeeIn('@activity-list', 'Admin User')
                ->assertDontSee($password)
                ->toggle($failed->id)
                ->waitFor("@activity-detail-{$failed->id}")
                ->assertDontSee($password);

            $this->assertStringNotContainsString($password, json_encode($failed->properties));
        });
    }

    /** @scenario features/activity-log/audit-activity-to-trace-who-changed-what.feature:62 */
    public function test_staff_is_denied_the_activity_log_to_protect_audit_data(): void
    {
        $this->browse(function (Browser $browser) {
            $this->signInAsStaff($browser)
                ->assertMissing('@nav-activity-log')
                ->assertDontSee('Activity Log')
                ->visit('/admin/activity-logs')
                ->assertSee('403')
                ->assertMissing('@activity-list')
                ->assertDontSee($this->booking->booking_reference)
                ->visit('/admin/activity-logs/export')
                ->assertSee('403')
                ->assertDontSee($this->booking->booking_reference);
        });
    }

    /** @scenario features/activity-log/audit-activity-to-trace-who-changed-what.feature:70 */
    public function test_guest_opens_the_activity_log_to_be_sent_to_the_staff_sign_in(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->visit('/admin/activity-logs')
                ->on(new LoginPage)
                ->assertMissing('@activity-list');
        });
    }

    private function bookingFor(string $client, string $email, User $createdBy): Booking
    {
        CauserResolver::setCauser($createdBy);
        $date = now()->addWeek()->toDateString();

        return Booking::create([
            'venue_id' => $this->suite->id,
            'staff_id' => $createdBy->id,
            'client_name' => $client,
            'client_email' => $email,
            'client_phone' => '09171234567',
            'booking_date' => $date,
            'end_date' => $date,
            'number_of_days' => 1,
            'original_amount' => 2500,
            'discount_amount' => 0,
            'total_amount' => 2500,
            'rate_per_night' => 2500,
            'status' => 'pending',
            'payment_status' => 'unpaid',
        ]);
    }

    private function latestEntry(string $module, string $event, Booking $booking): Activity
    {
        return Activity::query()
            ->where('log_name', $module)
            ->where('event', $event)
            ->where('subject_type', $booking->getMorphClass())
            ->where('subject_id', $booking->id)
            ->latest('id')
            ->firstOrFail();
    }
}
