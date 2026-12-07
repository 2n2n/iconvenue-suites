<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One audit entry for a past-event booking: who encoded, approved, rejected or edited it,
 * and for edits each changed field's old and new value.
 *
 * @see docs/decisions/2026-12-07-encode-past-events.md
 *
 * @property array<string, array{old: mixed, new: mixed}>|null $changes
 */
class BookingChangeLog extends Model
{
    public const UPDATED_AT = null;

    public const ACTION_ENCODED = 'encoded';

    public const ACTION_APPROVED = 'approved';

    public const ACTION_REJECTED = 'rejected';

    public const ACTION_EDITED = 'edited';

    protected $fillable = ['booking_id', 'user_id', 'action', 'changes', 'reason'];

    protected $casts = [
        'changes' => 'array',
    ];

    /** Labels for booking columns shown in the change history. */
    private const FIELD_LABELS = [
        'venue_id' => 'Venue/suite',
        'package_id' => 'Package',
        'client_name' => 'Client name',
        'client_email' => 'Client email',
        'client_phone' => 'Client phone',
        'booking_date' => 'Date',
        'end_date' => 'End date',
        'number_of_days' => 'Days',
        'time_slots' => 'Time slots',
        'total_amount' => 'Total',
        'notes' => 'Notes',
        'booking_platform_id' => 'Rate source',
        'rate_per_night' => 'Rate per night',
        'platform_reference' => 'Platform reference',
    ];

    private const MONEY_FIELDS = ['total_amount', 'rate_per_night', 'original_amount', 'discount_amount'];

    /**
     * The logged diff, ready for the change history: one line per field with readable old and new values.
     *
     * @see docs/decisions/2026-12-07-encode-past-events.md
     *
     * @return list<array{label: string, old: string, new: string}>
     */
    public function describedChanges(): array
    {
        $lines = [];
        // getAttribute(): inside the model, $this->changes is Eloquent's own protected $changes property, not this column.
        foreach ($this->getAttribute('changes') ?? [] as $field => $diff) {
            $lines[] = [
                'label' => self::FIELD_LABELS[$field] ?? ucfirst(str_replace('_', ' ', (string) $field)),
                'old' => $this->formatValue((string) $field, $diff['old'] ?? null),
                'new' => $this->formatValue((string) $field, $diff['new'] ?? null),
            ];
        }

        return $lines;
    }

    private function formatValue(string $field, mixed $value): string
    {
        if ($value === null || $value === '') {
            return $field === 'time_slots' ? 'Full day' : '—';
        }

        if (in_array($field, self::MONEY_FIELDS, true) && is_numeric($value)) {
            return '₱'.number_format((float) $value, 2);
        }

        return (string) $value;
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class)->withTrashed();
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
