<?php

declare(strict_types=1);

namespace App\Services\Booking;

use App\Exceptions\Booking\NotAwaitingApprovalException;
use App\Models\Booking;
use App\Models\BookingChangeLog;
use App\Models\User;
use DateTimeInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Past events: bookings encoded after the event ended, their admin approval and their audit trail.
 *
 * @see docs/decisions/2026-12-07-encode-past-events.md
 * @see docs/BUSINESS_RULES.md "Past events (encoded after the fact)"
 */
final class PastEntryService
{
    /** Columns that never go into an `edited` diff. */
    private const IGNORED_FIELDS = ['updated_at', 'created_at'];

    /**
     * Tells whether a booking's dates make it a past event: it must have ended before today.
     *
     * - Venues: the event date is before today.
     * - Suites: the last night (end date) is before today; a stay still running is not a past event.
     *
     * @param  string  $endDate  Y-m-d, the booking's computed end date.
     */
    public function hasEnded(string $endDate): bool
    {
        return Carbon::parse($endDate)->startOfDay()->lt(Carbon::today());
    }

    /**
     * Marks a freshly created booking as a past event and applies the encoder's approval rule.
     *
     * - Staff: stays Pending and waits for an admin (approval pending).
     * - Admin: Completed and approved at once, under the admin's name.
     * - Either way the encoding is logged under the encoder's name.
     */
    public function recordEncoding(Booking $booking, User $encoder): Booking
    {
        return DB::transaction(function () use ($booking, $encoder): Booking {
            $attributes = ['is_past_entry' => true];

            if ($encoder->isAdmin()) {
                $attributes += [
                    'status' => 'completed',
                    'approval_status' => Booking::APPROVAL_APPROVED,
                    'approved_by' => $encoder->id,
                    'approved_at' => now(),
                ];
            } else {
                $attributes += [
                    'status' => 'pending',
                    'approval_status' => Booking::APPROVAL_PENDING,
                ];
            }

            $booking->forceFill($attributes)->save();
            $this->log($booking, $encoder, BookingChangeLog::ACTION_ENCODED);

            return $booking;
        });
    }

    /**
     * An admin approves a staff-encoded past event: it becomes Completed.
     *
     * @throws NotAwaitingApprovalException
     */
    public function approve(Booking $booking, User $admin): Booking
    {
        $this->ensureAwaitingApproval($booking);

        return DB::transaction(function () use ($booking, $admin): Booking {
            $booking->forceFill([
                'status' => 'completed',
                'approval_status' => Booking::APPROVAL_APPROVED,
                'approved_by' => $admin->id,
                'approved_at' => now(),
            ])->save();

            $this->log($booking, $admin, BookingChangeLog::ACTION_APPROVED);

            return $booking;
        });
    }

    /**
     * An admin rejects a staff-encoded past event: it is removed from the records (soft-deleted).
     *
     * - The reason, reviewer and time stay on the booking row and in the change log.
     * - No add-on stock is returned: past events never took any.
     *
     * @throws NotAwaitingApprovalException
     */
    public function reject(Booking $booking, User $admin, string $reason): void
    {
        $this->ensureAwaitingApproval($booking);

        DB::transaction(function () use ($booking, $admin, $reason): void {
            $booking->forceFill([
                'approval_status' => Booking::APPROVAL_REJECTED,
                'approved_by' => $admin->id,
                'approved_at' => now(),
                'rejection_reason' => $reason,
            ])->save();

            $this->log($booking, $admin, BookingChangeLog::ACTION_REJECTED, null, $reason);

            $booking->delete();
        });
    }

    /**
     * Saves an admin's edit to a past event and logs each changed field with its old and new value.
     *
     * - Nothing changed → nothing saved to the log.
     *
     * @param  array<string, mixed>  $attributes  Validated booking attributes from the edit form.
     * @return array<string, array{old: mixed, new: mixed}> The logged diff (empty when nothing changed).
     */
    public function updateWithLog(Booking $booking, array $attributes, User $admin): array
    {
        return DB::transaction(function () use ($booking, $attributes, $admin): array {
            $booking->fill($attributes);

            $changes = [];
            foreach (array_keys($booking->getDirty()) as $field) {
                if (in_array($field, self::IGNORED_FIELDS, true)) {
                    continue;
                }
                $changes[$field] = [
                    'old' => $this->displayValue($booking->getOriginal($field)),
                    'new' => $this->displayValue($booking->getAttribute($field)),
                ];
            }

            if ($changes === []) {
                return [];
            }

            $booking->save();
            $this->log($booking, $admin, BookingChangeLog::ACTION_EDITED, $changes);

            return $changes;
        });
    }

    /** @throws NotAwaitingApprovalException */
    private function ensureAwaitingApproval(Booking $booking): void
    {
        if (! $booking->isAwaitingApproval()) {
            throw NotAwaitingApprovalException::forReference((string) $booking->booking_reference);
        }
    }

    /** @param  array<string, array{old: mixed, new: mixed}>|null  $changes */
    private function log(Booking $booking, User $user, string $action, ?array $changes = null, ?string $reason = null): void
    {
        BookingChangeLog::create([
            'booking_id' => $booking->id,
            'user_id' => $user->id,
            'action' => $action,
            'changes' => $changes,
            'reason' => $reason,
        ]);
    }

    /** Turns a cast attribute into a plain value that reads well in the change history. */
    private function displayValue(mixed $value): mixed
    {
        return match (true) {
            $value instanceof DateTimeInterface => $value->format('Y-m-d'),
            is_array($value) => $value === [] ? '' : implode(', ', array_map('strval', $value)),
            is_bool($value) => $value ? 'yes' : 'no',
            default => $value,
        };
    }
}
