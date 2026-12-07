<?php

declare(strict_types=1);

namespace App\Http\Requests\Booking;

use Illuminate\Foundation\Http\FormRequest;

/**
 * An admin rejects a staff-encoded past event and must say why. Only admins may reject.
 *
 * @see docs/decisions/2026-12-07-encode-past-events.md
 */
class RejectPastBookingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->isAdmin();
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'rejection_reason' => ['required', 'string', 'max:500'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'rejection_reason.required' => 'Please give a reason for rejecting this past event.',
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['rejection_reason' => trim((string) $this->input('rejection_reason'))]);
    }
}
