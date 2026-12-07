# 2026-12-07 — Activity Log: admin-only UI mockup (design artifact)

**Status:** Implemented; the build follows in [2026-12-07-activity-log.md](2026-12-07-activity-log.md) (mockup published: https://claude.ai/artifact/NZ7sbe7jpAz8NWAxkMbVNv, private)

## Context
Admins want one place to see everything that happens in the app: who did what, when, and to which record. Today the only log is `booking_change_logs` (`app/Models/BookingChangeLog.php`, written by `app/Services/Booking/PastEntryService.php`). It covers past-event bookings only: encode, approve, reject, and edit with field diffs. Everything else writes nothing beyond `\Log::error` lines on mail failures. `docs/BUSINESS_RULES.md` already says room rate changes keep "no change history".

The first step agreed is a **visual mockup** of the page, to be reviewed before anything is built.

## What we discussed
- **The deliverable for this step.** Chosen: a clickable design artifact, private to the user, of a future `/admin/activity-logs` page. Rejected for now: building the feature straight away. The layout, the filters and which events are worth logging should be agreed on screen first.
- **The look.** It matches the real admin shell: dark-brown sidebar with a gold edge, the purple→pink active nav gradient, and "Activity Log" under the **Admin Only** nav group. It does not take on a new visual style.
- **Contents.**
  - Figures: events today, active staff, failed sign-ins, money events.
  - A chart of activity over time by module.
  - Filters: user, role, module, action and severity.
  - A timeline table grouped by day, where each row expands into a before → after field diff and reason.
  - Rows from the system for scheduled commands.
  - An empty state, and the view a staff member gets when access is denied.
- **The module list comes from the real write actions:**
  - Auth (`AuthController`)
  - Bookings
  - Past-booking approvals
  - Payments
  - Clients
  - Venues/Suites, Packages
  - Room Rates
  - Booking platforms
  - Add-ons
  - Staff
  - Settings
  - Carousel
  - Profile
  - Report export
  - Scheduler

## Agreed decision
Publish a Design-type artifact titled "Activity Log", with realistic sample data marked as sample and filtering that works client-side. Nothing in the repo changes except this entry.

Direction for the later build, noted in the artifact and not decided here:
- An additive `activity_logs` table (`user_id`, `action`, `subject_type/id`, `changes` JSON, `ip`, `user_agent`, `created_at`) next to `booking_change_logs`, which stays.
- The route sits inside the `AdminMiddleware` group, with a service in `app/Services/ActivityLog/`.

## BDD scenarios
Exempt, as design work: a mockup artifact only, with no change to `app/`, `routes/` or `resources/views/`. The feature build will list scenarios such as:
- Admin views activity logs to audit staff actions
- Admin filters activity logs to find a booking's history
- Staff is denied the activity log to protect audit data

## Scope / Out of scope
- **In:** the mockup artifact.
- **Out:** migrations, models, middleware or observers that record events, routes, Blade views, retention policy.

## Files affected
- `docs/decisions/2026-12-07-activity-log-ui-mockup.md`
- `docs/README.md` (index)

## Open questions
Answered by the user on 2026-12-07, after reviewing the mockup. These are inputs to the feature build plan:
- **Retention:** keep activity for **at least 2 years**. Pruning older rows is allowed but not required.
- **Scope:** log **changes and sign-ins** only: creates, updates, deletes and status changes, plus successful and failed sign-ins. Reads, such as opening a booking, are **not** logged.
- **Implementation:** use **spatie/laravel-activitylog**, not an in-house table. The in-house `activity_logs` sketch above is replaced by the package's `activity_log` table. `booking_change_logs` stays as it is.

## Deviations from plan
- The summary figures and the 7-day chart use fixed sample numbers; the timeline shows 16 sample events.
- The chart shows events per day as a single series, not stacked by module, which keeps it legible at phone width.
- The build notes (table and route) live in this entry, not in the artifact footer.
