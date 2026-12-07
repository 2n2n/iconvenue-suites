<?php

declare(strict_types=1);

namespace Tests\Feature\ActivityLog;

use App\Models\Booking;
use App\Models\Role;
use App\Models\User;
use App\Models\Venue;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Activitylog\Models\Activity;
use Tests\TestCase;

/**
 * Admin-only Activity Log: what gets recorded and who can read it.
 * See docs/decisions/2026-12-07-activity-log.md.
 */
final class ActivityLogTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $staff;

    private Booking $booking;

    protected function setUp(): void
    {
        parent::setUp();

        $adminRole = Role::create(['name' => 'admin', 'description' => 'Admin']);
        $staffRole = Role::create(['name' => 'staff', 'description' => 'Staff']);
        $this->admin = User::create(['name' => 'Ana Reyes', 'email' => 'admin@example.com', 'password' => 'secret-password', 'role_id' => $adminRole->id, 'is_active' => true]);
        $this->staff = User::create(['name' => 'Jun Cruz', 'email' => 'staff@example.com', 'password' => 'secret-password', 'role_id' => $staffRole->id, 'is_active' => true]);

        $suite = Venue::create([
            'name' => 'Deluxe Suite', 'room_number' => '101', 'type' => 'suite', 'description' => 'Suite',
            'capacity' => 2, 'price_per_day' => 2500, 'amenities' => [], 'images' => [], 'is_active' => true,
        ]);

        $this->actingAs($this->staff);
        $this->booking = Booking::create([
            'venue_id' => $suite->id,
            'client_name' => 'Carla Mendoza', 'client_email' => 'carla@example.com', 'client_phone' => '09171234567',
            'booking_date' => now()->addDays(3)->toDateString(), 'end_date' => now()->addDays(3)->toDateString(),
            'number_of_days' => 1, 'total_amount' => 2500, 'status' => 'pending', 'payment_status' => 'unpaid',
            'staff_id' => $this->staff->id,
        ]);
        // Load DB defaults, as every later request does, so the next update diffs only what changed.
        $this->booking->refresh();
    }

    public function test_staff_creates_a_booking_to_have_it_recorded_with_who_created_it(): void
    {
        $entry = Activity::where('log_name', 'bookings')->where('event', 'created')->sole();

        $this->assertTrue($entry->causer->is($this->staff));
        $this->assertTrue($entry->subject->is($this->booking));
        $this->assertSame('Carla Mendoza', $entry->properties['attributes']['client_name']);
    }

    public function test_admin_confirms_a_booking_to_have_its_status_change_recorded_as_old_and_new(): void
    {
        $this->actingAs($this->admin);
        $this->booking->update(['status' => 'confirmed']);

        $entry = Activity::where('log_name', 'bookings')->where('event', 'updated')->sole();
        $this->assertSame(['status' => 'confirmed'], $entry->properties['attributes']);
        $this->assertSame(['status' => 'pending'], $entry->properties['old']);
        $this->assertTrue($entry->causer->is($this->admin));
    }

    public function test_system_marks_a_reminder_as_sent_to_keep_reminder_bookkeeping_out_of_the_log(): void
    {
        $this->booking->update(['reminder_sent_at' => now()]);

        $this->assertSame(0, Activity::where('log_name', 'bookings')->where('event', 'updated')->count());
    }

    public function test_admin_changes_a_staff_password_to_never_have_the_password_logged(): void
    {
        $this->actingAs($this->admin);
        $this->staff->update(['password' => 'a-new-password']);

        $this->assertSame(0, Activity::where('log_name', 'staff')->where('event', 'updated')->count());
        $this->assertStringNotContainsString('password', (string) Activity::all()->pluck('properties')->toJson());
    }

    public function test_staff_signs_in_to_have_the_sign_in_recorded(): void
    {
        auth()->logout();
        Activity::query()->delete();

        $this->post(route('login'), ['email' => 'staff@example.com', 'password' => 'secret-password'])
            ->assertRedirect(route('admin.dashboard'));

        $entry = Activity::where('log_name', 'auth')->where('event', 'login')->sole();
        $this->assertTrue($entry->causer->is($this->staff));
    }

    public function test_guest_fails_to_sign_in_to_have_the_attempt_recorded_without_the_password(): void
    {
        auth()->logout();

        $this->post(route('login'), ['email' => 'admin@example.com', 'password' => 'wrong-password-123']);

        $entry = Activity::where('event', 'login_failed')->sole();
        $this->assertNull($entry->causer_id);
        $this->assertSame('admin@example.com', $entry->properties['email']);
        $this->assertStringNotContainsString('wrong-password-123', $entry->properties->toJson());
    }

    public function test_admin_updates_client_details_to_have_the_bulk_change_recorded(): void
    {
        $this->actingAs($this->admin)
            ->put(route('admin.clients.update', 'carla@example.com'), [
                'client_name' => 'Carla M. Mendoza', 'client_email' => 'carla@example.com', 'client_phone' => '09171234567',
            ])->assertRedirect();

        $entry = Activity::where('log_name', 'clients')->sole();
        $this->assertSame('Carla Mendoza', $entry->properties['old']['client_name']);
        $this->assertSame('Carla M. Mendoza', $entry->properties['attributes']['client_name']);
        $this->assertSame(1, $entry->properties['bookings_affected']);
    }

    public function test_staff_opens_the_activity_log_to_be_refused_because_it_is_admin_only(): void
    {
        $this->actingAs($this->staff)->get(route('admin.activity-logs.index'))->assertForbidden();
        $this->actingAs($this->staff)->get(route('admin.activity-logs.export'))->assertForbidden();
    }

    public function test_admin_opens_the_activity_log_to_see_who_changed_what(): void
    {
        $this->actingAs($this->admin);
        $this->booking->update(['status' => 'confirmed']);

        $this->get(route('admin.activity-logs.index'))
            ->assertOk()
            ->assertSee('Activity Log')
            ->assertSee('changed the status of booking')
            ->assertSee($this->booking->booking_reference)
            ->assertSee('Confirmed', false);
    }

    public function test_admin_filters_by_module_and_severity_to_find_only_matching_entries(): void
    {
        $this->actingAs($this->admin);
        $this->booking->update(['status' => 'confirmed']);
        auth()->logout();
        $this->post(route('login'), ['email' => 'admin@example.com', 'password' => 'nope-nope']);
        $this->actingAs($this->admin);

        $this->get(route('admin.activity-logs.index', ['module' => 'auth', 'severity' => 'critical']))
            ->assertOk()->assertSee('failed to sign in')->assertDontSee('changed the status of booking');

        $this->get(route('admin.activity-logs.index', ['module' => 'bookings', 'severity' => 'notice']))
            ->assertOk()->assertSee('changed the status of booking')->assertDontSee('failed to sign in');

        $this->get(route('admin.activity-logs.index', ['module' => 'bookings', 'severity' => 'info']))
            ->assertOk()->assertSee('created booking')->assertDontSee('changed the status of booking');
    }

    public function test_admin_searches_by_booking_reference_to_find_that_bookings_history(): void
    {
        $this->actingAs($this->admin);
        $this->booking->update(['status' => 'confirmed']);

        $this->get(route('admin.activity-logs.index', ['q' => $this->booking->booking_reference]))
            ->assertOk()->assertSee('changed the status of booking')->assertSee('created booking');

        $this->get(route('admin.activity-logs.index', ['q' => 'IVS-1999-0000']))
            ->assertOk()->assertSee('No activity matches these filters');
    }

    public function test_admin_exports_the_activity_log_to_get_a_csv_of_the_filtered_entries(): void
    {
        $this->actingAs($this->admin);

        $response = $this->get(route('admin.activity-logs.export'));
        $response->assertOk();
        $csv = $response->streamedContent();
        $this->assertStringContainsString('Date,Time,Who', $csv);
        $this->assertStringContainsString('created booking', $csv);
    }
}
