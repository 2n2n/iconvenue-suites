# Booking module

Living doc. Created 2026-12-07. The core booking flow (create, update, cancel, complete) still lives in the legacy
`Admin/BookingController`. This doc covers the parts built on the service layer.

## Past events
Decision: [2026-12-07-encode-past-events](../decisions/2026-12-07-encode-past-events.md).

### Data
- **`bookings`**
  - `is_past_entry` (bool): the booking was encoded after the event ended.
  - `approval_status`: `null` for normal bookings, otherwise `pending`, `approved` or `rejected`.
  - `approved_by` / `approved_at`: the admin who approved or rejected the entry, and when.
  - `rejection_reason`.
  - The encoder is the existing `staff_id`.
- **`booking_change_logs`** (`BookingChangeLog`): one row per action.
  - `action`: `encoded`, `approved`, `rejected` or `edited`.
  - `user_id`: who did it.
  - `changes`: JSON `{field: {old, new}}`.
  - `reason`.
  - `created_at`.

### Service: `App\Services\Booking\PastEntryService`
- **`recordEncoding(Booking, User)`**
  - Staff: the entry stays Pending with approval `pending`.
  - Admin: Completed and approved at once.
  - Logs `encoded`.
- **`approve(Booking, User)`**: Completed, logs `approved`.
- **`reject(Booking, User, reason)`**: logs `rejected`, then soft-deletes the booking.
- **`updateWithLog(Booking, attributes, User)`**: saves an admin edit and logs `edited` with the field diffs. When
  nothing changed, it writes no row.
- **Errors:** approving or rejecting a booking that is not awaiting approval throws
  `App\Exceptions\Booking\NotAwaitingApprovalException`.

### Routes (admin only)
- `PATCH admin/bookings/{booking}/approve-past` → `admin.bookings.approve-past`
- `PATCH admin/bookings/{booking}/reject-past` → `admin.bookings.reject-past`

### Hooks in legacy code
`BookingController`:
- `calendarData` (past days show real availability, so free past dates are clickable; the calendar view warns before opening the form);
- `create` (a `booking_date` before today opens the form in past mode);
- `store` (past-date rules, no stock, no email);
- `edit` / `update` (admin only, logged);
- `confirm` / `complete` (blocked while awaiting approval).

`PaymentController::verifyPayment` never changes the status of a past entry, and `verifyPayment` and `reject` send no client email for one.
