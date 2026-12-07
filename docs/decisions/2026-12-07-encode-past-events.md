# 2026-12-07 — Encode past events (staff entries need admin approval)

**Status:** Implemented

## Context
Some events have already happened by the time anyone records them, for example walk-ins or bookings taken offline.
Staff and admins could not record them, because past dates were blocked in four places:
- the calendar (past days are not clickable);
- the date field (`min=today`);
- the form's submit check (a JavaScript alert);
- `BookingController@store` (`after_or_equal:today`, then a second `isPast()` check).

The user asked for:
- staff and admins can both encode past events from the create-booking form;
- a past event encoded by **staff** must be **approved by an admin**;
- when an **admin** encodes one, they see a prompt, and the entry is **approved automatically**;
- the name of whoever encoded or approved it is kept so it can be traced in the log.

During planning the user added one more request: **admins can edit past bookings**, and every edit is logged with who
changed what.

## What we discussed
- **Status after approval.**
  - Options: **Completed**, or the normal lifecycle (Pending → Confirmed when paid → Completed).
  - **Chosen: Completed.** The event has already happened. Payments are still recorded and verified as usual, and they
    update the payment status only.
- **Rejecting a staff entry.**
  - Options: cancel it and keep the reason, or **soft-delete** it.
  - **Chosen: soft-delete.** The rejection reason, the reviewer and the time stay on the (soft-deleted) row and in the
    change log.
- **Clash with an existing booking.**
  - Options: **block as for any booking** (`Venue::isAvailable`), or warn and allow.
  - **Chosen: block.** Records cannot overlap. An entry awaiting approval also blocks the dates, so two clerks cannot
    encode the same event twice.
- **Emails and add-on stock.**
  - Options: no emails and no stock; no emails but take stock; the same as a normal booking.
  - **Chosen: no emails and no stock.** The client needs no confirmation for a past event, and the items were used
    long ago. Add-on lines and prices are still recorded for reports.
- **How to store approval.**
  - Options: a new value in the `status` enum, or separate approval columns.
  - **Chosen: separate columns** (`is_past_entry`, `approval_status`, `approved_by`, `approved_at`,
    `rejection_reason`), so existing status filters, reports and auto-completion keep working unchanged. The status
    enum would also need an `ALTER` on MariaDB.
- **Change log.**
  - There was no audit table, so we add **`booking_change_logs`**: one row per action (`encoded`, `approved`,
    `rejected`, `edited`), with the user, the time, the field diffs (old → new) and an optional reason.
  - Rejected: writing to the Laravel log file only, because nobody can see that from the app.
- **Who encoded it.** The existing `bookings.staff_id` already records the creator, so it is reused.
- **How to get to the form.**
  - First approved: an "Encode past event" button on the calendar that opened the form in past mode (`?past=1`).
  - After seeing it built, the user **replaced the button**: staff and admins click a **past date on the calendar** (a
    free day, or a free slot on a venue), and a **warning** appears before the form opens.
  - The button is removed, so the calendar is the only way in.

## Agreed decision
- **Definition:** a past event is a booking that ended before today: for venues, `booking_date < today`; for suites,
  `end_date < today`. A stay that is still running must be booked from today instead.
- **Getting to the form:**
  - Past dates on the calendar are clickable when the venue or suite was free that day. A booked past date is blocked,
    as for any date.
  - Clicking one opens a **warning**:
    - Staff are told the entry needs admin approval.
    - Admins are told it will be recorded as Completed under their name.
    - Both are told that no emails are sent and no stock is used.
  - **Continue** opens the create form. Past mode is decided by the date: before today means past mode.

  In past mode:
  - the date input allows only past dates;
  - a role-specific banner explains what happens next;
  - submitting shows a confirm prompt:
    - Admin: "record as Completed and approve under your name";
    - Staff: "send for admin approval".
- **Staff entry:**
  - Status Pending, approval Pending.
  - No Confirm or Complete buttons.
  - Payment verification updates the payment status but not the booking status.
- **Admin entry:** Completed and Approved at once, approved by that admin.
- **Approve (admin only):** status Completed, approval Approved, approver and time recorded.
- **Reject (admin only):**
  - a reason is required;
  - approval Rejected, with the reason, reviewer and time;
  - then the booking is soft-deleted.
- **Shared rules:**
  - No client emails at any point: encoding, cancelling, or payment verification or rejection.
  - The same-day "slot already started" check does not apply to past events.
  - Pricing uses current rates. Staff adjust the amount with the discount fields.
  - Payments never change the status of a past event.
- **Editing (admin only):**
  - Staff cannot edit a past event (the Edit button is hidden, and the server returns 403).
  - Admin edits need no re-approval. The date must stay in the past.
  - Each save that changes something writes an `edited` log row with the old and new values of each field.
- **Visibility:**
  - Bookings list: a badge on past events, and for admins an "Awaiting approval" filter tab.
  - Booking page: an audit panel (encoded by, approved by), Approve and Reject buttons, and the change history.
  - Admin dashboard: the number of entries awaiting approval.

## BDD scenarios
- Staff encodes a past event to send it for admin approval
- Admin approves a staff-encoded past event to record it as completed
- Admin rejects a staff-encoded past event to remove it from the records
- Admin encodes a past event to record it as completed straight away
- Staff encodes a past event that clashes with an existing booking to see it blocked
- Staff encodes a stay that has not ended yet to be told to book it from today
- Admin edits a past event to correct it with the change logged under their name
- Staff opens a past event to see that only admins can edit it
- Staff cancels the past-date warning to stay on the calendar

## Scope / Out of scope
**In scope:**
- past-event mode on create;
- approve and reject;
- admin edit of past events, with the change log;
- badges, filter, dashboard count and audit panel.

**Out of scope:**
- change logging for normal (future) bookings;
- historical price lookup (current rates plus a discount are used);
- restoring rejected entries;
- staff editing past events.

## Files affected
- **Migrations:** `add_past_entry_columns_to_bookings_table`, `create_booking_change_logs_table`
- **Models:**
  - `app/Models/Booking.php`
  - `app/Models/BookingChangeLog.php` (new)
- **Service and exception:**
  - `app/Services/Booking/PastEntryService.php` (new)
  - `app/Exceptions/Booking/NotAwaitingApprovalException.php` (new)
- **Requests and controllers:**
  - `app/Http/Requests/Booking/ApprovePastBookingRequest.php`, `RejectPastBookingRequest.php` (new)
  - `app/Http/Controllers/Admin/PastBookingApprovalController.php` (new)
  - `app/Http/Controllers/Admin/BookingController.php`, `PaymentController.php`, `DashboardController.php`
- **Routes:** `routes/web.php`
- **Views:**
  - `resources/views/admin/bookings/{calendar,create,edit,index,show}.blade.php` (calendar: past dates clickable,
    with the warning modal)
  - `partials/create-script.blade.php`
  - `admin/dashboard.blade.php`
- **Tests:**
  - `tests/Feature/Booking/PastEntryServiceTest.php`
  - `tests/Browser/features/bookings/encode-past-events.feature`
  - `tests/Browser/Bookings/EncodePastEventsTest.php`
  - `tests/Browser/Dashboard/SeePastEventsAwaitingApprovalTest.php`, `tests/Browser/Payment/VerifyPaymentOnPastEventTest.php`

## Open questions
None.

## Deviations from plan
- **Entry point:** the "Encode past event" button was built first, then replaced, at the user's request, by clickable
  past dates on the calendar with a warning modal (see *How to get to the form*).
- **Change history bug:** `BookingChangeLog` has a `changes` column, which clashes with Eloquent's protected
  `$changes` property. The model reads it with `getAttribute('changes')`.
- **Extra guards found while building:**
  - Cancelling a past event returns no add-on stock and sends no email.
  - Verifying a payment updates only the payment status.
- **Extra BDD scenarios:**
  - Admin opens the dashboard to review past events awaiting approval
  - Staff opens the dashboard to leave approvals to the admins
  - Staff verifies a full payment on a past event to keep it completed
- **Payment emails:** the "no emails" decision first covered encoding only, and verifying a payment still emailed the
  client. The user then extended it: past events send no payment emails, neither when a payment is verified nor when
  one is rejected (`PaymentController::verifyPayment` and `reject`).
