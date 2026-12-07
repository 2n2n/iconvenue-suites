# 2026-12-07 — Activity Log (admin only, spatie/laravel-activitylog)

**Status:** Implemented

## Context
Admins need one place to see who did what, when, and to which record. Today the only log is `booking_change_logs`, which covers past events only. The screen was mocked up and reviewed first (see [2026-12-07-activity-log-ui-mockup.md](2026-12-07-activity-log-ui-mockup.md)), and the user answered the open questions:
- keep entries for at least 2 years;
- log changes and sign-ins, not reads;
- use spatie/laravel-activitylog.

## What we discussed
- **Storage.** In-house `activity_logs` table vs **spatie/laravel-activitylog**. The user chose spatie: a maintained package with model diffs (`attributes`/`old`), causer and subject. `booking_change_logs` stays as it is, because the booking page already reads from it.
- **What gets logged.** Writes and sign-ins only, as the user decided. Page views are not logged.
- **Automatic vs explicit logging.**
  - Automatic: the `LogsActivity` trait on each model that changes, with dirty-only diffs.
  - Explicit: a few writes go around model events (the client bulk update, the add-on bulk action, the report export, and the reminder run's summary). Each gets one `activity()` call; the legacy logic is left alone.
- **Sign-ins.** Laravel's `Login`/`Logout`/`Failed` events are logged by a listener, so `AuthController` does not change. A failed sign-in stores the attempted email, never the password.
- **Retention.** The package's clean command defaults to 365 days. It is set to 730 days and not scheduled, so entries are kept for at least 2 years.
- **Noise.** `reminder_sent_at` and `updated_at` are excluded from diffs. The reminder run logs one summary line instead.

## Agreed decision
- **Install:** spatie/laravel-activitylog v4, with its migrations (additive).
- **Models logged:** `LogsActivity` on Booking, Payment, Venue, VenuePackage, SuitePlatformRate, BookingPlatform, VenueAddon, User (password and remember token excluded), ContactSetting and CarouselImage.
- **Log names** are modules: bookings, payments, venues, rates, addons, staff, settings, carousel, clients, reports, auth, system.
- **Causer:** the signed-in user; scheduler changes have no causer and show as System.
- **Request details:** IP and user agent are added to `properties` during a web request.
- **Viewer:** `GET /admin/activity-logs` (plus `/export` CSV) inside the `AdminMiddleware` group, built in the target architecture:
  - `Admin/ActivityLogController`
  - `Requests/ActivityLog/ActivityLogFilterRequest`
  - `Services/ActivityLog/ActivityLogService`
  - `admin/activity-logs/index.blade.php`, following the mockup
- **Sidebar:** an "Activity Log" link for admins only.

## BDD scenarios
- Admin views activity logs to audit staff actions
- Admin filters activity logs to find a booking's history
- Admin expands a log entry to see what changed
- Admin sees failed sign-ins to spot unauthorized access
- Staff is denied the activity log to protect audit data
- Admin picks an end date before the start date to be told the range is invalid (added by QA)
- Guest opens the activity log to be sent to the staff sign-in (added by QA)

Feature file: `tests/Browser/features/activity-log/audit-activity-to-trace-who-changed-what.feature`. Dusk tests: `tests/Browser/ActivityLog/AuditActivityToTraceWhoChangedWhatTest.php`. All 7 pass.

**Exempt (no change to what users see in those modules):** the `RecordsActivity` trait on Booking, Payment, Venue, VenuePackage, SuitePlatformRate, BookingPlatform, VenueAddon, User, ContactSetting and CarouselImage, plus the added `activity()` calls in `ClientController@update`, `ReportController@export`, `VenueAddonController@bulkAction` and `SendBookingReminders`.
- These only write log entries. Each flow's screens, redirects, emails and data stay as before, and its existing BDD scenarios still apply.
- What they record is covered by the Activity Log scenarios above (`tests/Browser/ActivityLog/`) and by PHPUnit in `tests/Feature/ActivityLog/ActivityLogTest.php`: booking create and status change, the client bulk update, password exclusion, sign-ins, filters and export.

## Scope / Out of scope
- **In:** recording, the viewer, CSV export, docs and tests.
- **Out:**
  - diffs of `booking_addons` pivot rows (the booking total change is logged);
  - reads;
  - a scheduled prune;
  - backfilling history from before the deploy;
  - the production deploy (a separate `/deploy`, run after confirmation).

## Files affected
- `composer.json`/`composer.lock`, `config/activitylog.php`, package migrations
- Models listed above
- `app/Providers/AppServiceProvider.php`
- `app/Listeners/ActivityLog/LogAuthenticationActivity.php`
- `Admin/ClientController@update`, `Admin/VenueAddonController@bulkAction`, `Admin/ReportController@export`, `Console/Commands/SendBookingReminders.php`
- `Admin/ActivityLogController.php`, `Requests/ActivityLog/ActivityLogFilterRequest.php`, `Services/ActivityLog/ActivityLogService.php`
- `resources/views/admin/activity-logs/index.blade.php`, `resources/views/layouts/admin.blade.php`, `routes/web.php`
- `tests/Feature/ActivityLog/*`, `tests/Browser/ActivityLog/*`, `tests/Browser/features/activity-log/*`
- `docs/modules/activity-log.md`, `docs/architecture.md`, `docs/BUSINESS_RULES.md`, `USER_GUIDE.md`

## Open questions
None.

## Deviations from plan
- `subject_returns_soft_deleted_models` is set to `true`, so entries still name cancelled or deleted bookings and payments.
- Status values are shown in title case (`Pending → Confirmed`).
- On an `updated` entry, fields with no old value are skipped. They are database defaults read back after a create in the same request, not real changes.
- `ActivityLogFilterRequest::authorize()` also checks `isAdmin()`, on top of the admin-only route group.
- QA added two scenarios: an invalid date range, and Guest sent to sign-in.
- `dusk="cancel-booking"` was added to the Cancel Booking button on the booking page for the tests.
- `composer require` reported 86 security advisories across 15 installed packages. This change did not look into them; run `composer audit` to see which packages they affect.
- Pint reformatted the whole of each model file it touched. These are style-only diffs in the legacy models.
