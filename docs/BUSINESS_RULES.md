# Business Rules — Icon Venue & Suites Booking System

Living document for the project. High-level business process and business rules only.
Last updated: 2026-12-07

Maintained through the `/product-review` command (see `.claude/commands/product-review.md`).

## Product overview

A booking system for a property that rents two kinds of spaces:

- **Venues** — function/event spaces booked by time slot or full day.
- **Suites** — rooms for overnight stays, each with a room number.

Users:

- **Client** — contacts the business (phone, email, social) to ask about availability and price. Clients have no access to the app and do not create bookings themselves. *(The public website, where clients used to browse venues and suites, is turned off since 2026-11-18.)*
- **Staff** — creates and manages bookings, records payments, manages clients, toggles availability.
- **Admin** — everything staff can do, plus venues/suites, packages, add-ons, staff accounts, settings, reports, homepage carousel, approving/rejecting past events encoded by staff, and editing past events.

## Core business process

1. Client asks the business about availability for a date. *(Since 2026-11-06 the website is reachable only from registered staff devices on the business's Tailscale network, so clients no longer browse it themselves; staff check availability for them. Since 2026-11-18 the public pages are turned off entirely and the home page is the staff sign-in.)*
2. Client contacts the business (phone, email, social, or Google Form).
3. Staff creates the booking → status **Pending**, payment **Unpaid**.
4. Staff records payment(s): partial or full. Payments are verified by staff.
5. When verified payments cover the total → booking becomes **Confirmed**, payment **Paid**. Partial coverage → payment **Partial**.
6. After the stay/event ends → booking becomes **Completed** (currently automatic, or manually by staff). *Approved change: staff-only completion — see "Approved rules" below.*
7. Booking may be **Cancelled** at any time; tracked add-on stock is returned.

### Past events (encoded after the fact)

- Staff and admin can record an event that already ended (venue date before today; suite stay ended before today) by clicking a free past date on the booking calendar; a warning explains what happens before the form opens. A stay still running must be booked from today instead.
- A past event encoded by **staff** waits for **admin approval** (Pending). An admin approves it → **Completed**, or rejects it with a reason → removed from the records (the reason and reviewer are kept).
- A past event encoded by an **admin** is confirmed in a prompt and becomes **Completed** and approved immediately, under that admin's name.
- Past events send no client emails (not at encoding, cancelling, or payment verification or rejection) and take no add-on stock; prices use current rates (adjust with a discount). They still block the dates, so the same event can't be encoded twice.
- Payments on a past event update the payment status only, never the booking status.
- Only admins can edit a past event; every change records who made it and each field's old and new value. Encoding, approval and rejection are logged the same way and shown on the booking.

Clients receive email on booking creation, status changes, payment status changes, and a reminder the day before. The client email is optional: staff may leave it empty (e.g. walk-ins), and then the client receives no emails; such clients are identified by phone.

## Booking rules — Suites (current)

- Standard stay: **22 hours — check-in 2:00 PM, check-out 12:00 PM the next day.**
- Price: one flat rate per night × number of days. No time-of-day pricing.
- Each suite has a **regular rate** and, optionally, a rate per **booking platform** (e.g. Agoda, Booking.com). When staff create a booking they select the rate source (Regular or a platform); a platform without a rate for that suite falls back to the regular rate. The rate used is stored on the booking, so later rate changes never alter existing bookings. An optional platform reference (the platform's confirmation number) can be recorded. Only admin manages platforms and rates, all on one Room Rates screen; rates can be changed at any time (e.g. for a promo) and changes apply to new bookings only. The public site shows the regular rate.
- Multi-night stays: staff sets the number of days.
- Same-day walk-in bookings are allowed if the suite is free.
- Availability is by calendar date: one booking occupies the suite for the whole date(s); no two bookings can share a date.
- Reports label every suite booking as "Suite (22 hours)".
- There is no concept of extending a stay; changes are made by editing the booking.

## Booking rules — Venues (current)

- Three fixed time slots: Morning 8 AM–12 PM, Afternoon 1 PM–5 PM, Evening 6 PM–10 PM; or Full Day.
- Allowed combinations: single slot, Morning+Afternoon, Afternoon+Evening, or Full Day. Morning+Evening is not allowed.
- Each slot can have its own price; Full Day has its own price.
- Same-day bookings are allowed only for slots that have not started yet.
- Packages can be attached to venues, optionally with slot-based pricing.

## Pricing & payments

- Total = venue/suite amount + add-ons − discount (fixed amount or percentage, with a reason). For suites, the base amount uses the selected rate source (regular or booking platform); discounts apply on top of it.
- Add-ons can track stock; stock is reduced at booking and returned on cancellation.
- Payments cannot exceed the remaining balance; "Full Payment" must equal the balance exactly.

## Unique constraints

- Suites are single-occupancy per date — a suite cannot hold more than one booking on the same date.
- Venue slots are fixed times, not custom hours.
- Booking reference format: IVS-YYYY-XXXX.
- Bookings are staff-created only. The website (including the availability and estimate pages) is internal: only registered staff devices can open it (since 2026-11-06). There are no public pages: opening the site shows the staff sign-in, and guests have no availability, estimate or booking-request page (since 2026-11-18).

## Initiative: Short-time stays (3-hour blocks) with extensions

Client requirement: a new client offers short-time suite stays, and guests sometimes extend.

Status: requirements agreed (2026-09-30); build planned. Backlog epics: E0 E2E foundation, E1 stay settings & stay modes, E2 time-based availability, E3 short-stay booking, E4 extensions, check-out & overstay, E5 reporting (later).

### Approved rules (not yet built)

Stay settings (property-wide, admin):

- Default behavior is unchanged: every suite is a 22-hour overnight stay (2:00 PM – 12:00 PM next day) until short stays are switched on.
- When short stays are on, admin sets: block length (default 3 hours), grace period, turnover/cleaning buffer between guests, short-stay operating hours, and default rates (short-stay block, extension block, overnight).

Room stay mode (per suite, admin only):

- Each suite has a stay mode: **Overnight** (default), **Short-stay**, or **Both** (short stays and overnight on the same suite and day, with the buffer between them). Example: 5 rooms — 2 Short-stay, 3 Overnight.
- Only admin changes a room's stay mode. The change applies immediately and is blocked while the room is occupied or when future bookings conflict with the new mode (conflicting booking references are listed). Every change is logged (who, when, from → to, reason).
- Scheduling a stay-mode change from a future date is deferred (later).

Booking a stay (staff):

- Each booking records its own stay type (short-stay or overnight). Changing a room's stay mode never changes existing bookings, their price or their reports.
- Staff can switch the stay type during booking (e.g. book a Short-stay room as overnight) when the room is free for that time plus buffer. This affects that booking only; the room's configured mode stays the same.
- Price follows the booking's stay type: the room's rate for that stay type, or the property-wide default rate if the room has none. Example — Room 1 (Short-stay): ₱300 per 3-hour block, ₱300 per extension, ₱2,500 overnight; switching a booking to overnight changes its price from ₱300 to ₱2,500.
- New overnight bookings check out at 12:00 PM the day after the last night. Existing bookings are not changed.
- Availability for suites is by time range (check-in to check-out plus buffer), not by whole date.

Extensions, check-out and overstay (staff and admin, no approval step):

- One extension = a full 3-hour block at the extension rate. An extension is blocked if the room is needed by the next guest (including buffer).
- Extensions are added to the balance and settled at check-out; the booking stays Confirmed and payment becomes Partial until paid.
- Early check-out: the base stay and all extensions are non-refundable. The room is available again from the actual check-out time plus buffer.
- The app never completes bookings automatically (applies to all bookings, venues included). Staff check the guest out:
  - balance ₱0 → **Completed**;
  - balance due → **Checked out – balance due**, then **Completed** when the payment is recorded.
- Stays past their check-out time that staff have not checked out are shown on the dashboard as due for check-out.
- Overstay without an extension (past check-out + grace): flagged; staff enter the charge or waive it, with a reason (who and when are recorded).

### Areas in the current system that assume the 22-hour / per-date suite model (where to look)

- Suite availability check (by date, whole-day blocking) — `Venue` model, availability check.
- Suite end date and auto-completion time (12 PM on end date) — scheduled completion command and the auto-complete middleware (two copies of the same rule).
- Suite pricing (price per day × days) — admin booking create and update.
- Suite calendar display (one "suite" block per date) — admin and public calendar data.
- Fixed "2 PM / 12 PM / 22 hours" wording — suite admin pages, booking form, public suites page, reminder email, report export label.
- Day-before reminder email — only fires for bookings on the next calendar day.

### Observations to review with the team (facts, no recommendation)

- Single-night suite bookings store the end date as the check-in date, while completion runs at 12 PM on the end date (before the 2 PM check-in). Look at: admin booking store/update end-date calculation vs. the completion command and middleware. *Decision: fixed for new bookings only.*
- The public calendar only lists bookings by their start date; later nights of a multi-night stay may appear free. Look at: public calendar data.
- Editing a booking recalculates the total from the base price only (add-ons and discount not included). Look at: admin booking update.
- The reminder email template still references a single time-slot field that was replaced by multiple slots. Look at: booking reminder email view.
- The database dump contains a "time slot times" field on bookings and a same-day-booking setting migration that has no content. Look at: the two empty migrations dated 2026-02-11 and 2026-06-10.

## Open questions (business)

- Default values for the turnover buffer, grace period and short-stay operating hours.
- Minimum/maximum number of extensions, and how late an extension can be requested.
- Reporting: should short stays be reported separately (occupancy, revenue per block)?

## Decision log

- 2026-09-29 — Short-time stay initiative opened; codebase reviewed for impact. No decisions yet.
- 2026-09-30 — Stay settings: default 22-hour overnight; short stays opt-in, 3-hour blocks; property-wide default rates.
- 2026-09-30 — Room stay mode per suite (Overnight / Short-stay / Both), admin only, immediate change with conflict check and change log. Scheduled (future-dated) changes deferred.
- 2026-09-30 — Staff may switch a booking's stay type during booking; price follows the stay type; missing room rate uses the property default.
- 2026-09-30 — Extensions: full 3-hour block at the extension rate, settled at check-out; base stay and extensions non-refundable on early check-out.
- 2026-09-30 — Overstay: flagged; staff enter or waive the charge with a reason. Staff and admin can extend/charge without approval.
- 2026-09-30 — No automatic completion for any booking; staff check-out; "Checked out – balance due" until paid.
- 2026-09-30 — Overnight check-out fixed to 12 PM the day after the last night for new bookings only; existing records unchanged.
- 2026-11-06 — Whole website restricted to registered devices (Tailscale tailnet); clients no longer browse availability online and contact staff instead. See `docs/decisions/2026-11-06-tailnet-only-access.md`.
- 2026-11-17 — Per-platform suite rates: admin manages a list of booking platforms and a nightly rate per suite per platform; staff pick the rate source when booking (fallback to regular rate); discounts still apply; platform reference recorded; reports show bookings and revenue by platform. Suites only. See `docs/decisions/2026-11-17-suite-platform-rates.md`.
- 2026-11-17 — Room Rates workspace: all suite regular and platform rates edited on one screen and saved at once. A "promo" is a manual rate change; no special promotion features (date ranges, buy 1 take 1, promo codes) and no change history. See `docs/decisions/2026-11-17-room-rates-workspace.md`.
- 2026-11-17 — Client email optional on bookings: no email → no client notifications (shown as a badge); clients without email are grouped by phone. See `docs/decisions/2026-11-17-optional-client-email.md`.
- 2026-11-18 — Bug fix: editing a booking keeps its current status (Pending is now selectable on edit); a pending booking is no longer confirmed by an edit. See `docs/decisions/2026-11-18-edit-keeps-pending-status.md`.
- 2026-11-18 — Only admins can update client details (name, email, phone); staff can view clients. Security fix: the update route was reachable by staff. See `docs/decisions/2026-11-18-admin-only-client-update.md`.
- 2026-11-18 — Login lockout counts failed sign-ins only (5 per minute per email); successful sign-ins never lock an account out. See `docs/decisions/2026-11-18-login-throttle-counts-failures-only.md`.
- 2026-11-18 — Public website turned off for now: the home page is the staff sign-in, and guests have no way to browse, check availability or send a booking request. See `docs/decisions/2026-11-18-disable-public-website.md`.
- 2026-12-07 — Past events can be encoded: staff entries need admin approval (approve → Completed, reject → soft-deleted with reason); admin entries are auto-approved after a prompt; no emails or stock; only admins edit past events, and every action and edit is logged with who and what. See `docs/decisions/2026-12-07-encode-past-events.md`.
- 2026-12-07 — Activity log (admin only): every change and every sign-in (including failed ones) is recorded with who, when and what changed; viewing records is not logged; entries are kept for at least 2 years; staff cannot see the log. See `docs/decisions/2026-12-07-activity-log-ui-mockup.md` and `docs/decisions/2026-12-07-activity-log.md`.
