# Activity Log module

Living doc. Created 2026-12-07. Decision: [2026-12-07-activity-log.md](../decisions/2026-12-07-activity-log.md).

## What it is
An admin-only record of every change and every sign-in (including failed ones). Reads are not logged. Entries are kept for **at least 2 years**.

## Data
`activity_log` comes from **spatie/laravel-activitylog** v4.

| Column | Meaning |
|---|---|
| `log_name` | The module: `bookings`, `payments`, `venues`, `rates`, `addons`, `staff`, `settings`, `carousel`, `clients`, `reports`, `auth`, `system` |
| `description` / `event` | `created`, `updated` or `deleted`, or a custom verb (`login`, `logout`, `login_failed`, `exported`, `bulk_*`, `reminders_sent`) |
| `subject_type` / `subject_id` | The record that changed |
| `causer_type` / `causer_id` | Who changed it; null means System or a guest |
| `properties` | `attributes` (new values) and `old` (previous values) for model diffs, plus `ip` and `user_agent` during web requests, plus extra context for custom entries |

`booking_change_logs` (past events) is separate and unchanged.

## How entries are recorded
- **Models:** the `LogsActivity` trait with dirty-only diffs is on Booking, Payment, Venue, VenuePackage, SuitePlatformRate, BookingPlatform, VenueAddon, User, ContactSetting and CarouselImage.
  - Never logged: `password`, `remember_token`, `updated_at`, `bookings.reminder_sent_at`.
- **Sign-ins:** `App\Listeners\ActivityLog\LogAuthenticationActivity` handles `Login`, `Logout` and `Failed`. A failed attempt stores the email tried, never the password.
- **Explicit `activity()` calls,** where code writes without model events:
  - `ClientController@update` (bulk update of a client's bookings)
  - `VenueAddonController@bulkAction`
  - `ReportController@export`
  - `SendBookingReminders` (one summary line per run)
- **Not diffed:** `booking_addons` pivot rows. The booking's total change is.

## Viewing
- **Routes:**
  - `GET /admin/activity-logs` (`admin.activity-logs.index`)
  - `GET /admin/activity-logs/export` (CSV)
  - Both are inside the `AdminMiddleware` group, so staff get 403.
- **`App\Services\ActivityLog\ActivityLogService`:**
  - `search()` (filters, paginated)
  - `summary()` (figures and a 7-day chart)
  - `severity()` (critical / notice / info)
  - `describe()` (a readable sentence and field diff)
  - `exportCsv()`

## Retention
`config/activitylog.php` sets `delete_records_older_than_days` to 730. `activitylog:clean` is **not** scheduled.
