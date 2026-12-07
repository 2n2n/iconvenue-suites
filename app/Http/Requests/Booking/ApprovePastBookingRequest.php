<?php

declare(strict_types=1);

namespace App\Http\Requests\Booking;

use Illuminate\Foundation\Http\FormRequest;

/**
 * An admin approves a staff-encoded past event. Only admins may approve.
 *
 * @see docs/decisions/2026-12-07-encode-past-events.md
 */
class ApprovePastBookingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->isAdmin();
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [];
    }
}
