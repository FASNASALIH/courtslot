<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\DataTransferObjects\CreateBookingData;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Validates the SHAPE of the request (types, formats, existence, start < end).
 * Rules that depend on the venue (working hours, 30-day window, duration, overlap)
 * live in ReserveSlotAction because they need database state.
 */
class StoreBookingRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Authorization is done by BookingPolicy inside the action (needs the court + venue).
        return true;
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'user_id' => ['prohibited'],
            'court_id' => ['required', 'integer', 'exists:courts,id'],
            'booking_date' => ['required', 'date_format:Y-m-d'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
        ];
    }

    public function messages(): array
    {
        return [
            'end_time.after' => 'The end time must be after the start time.',
            'booking_date.date_format' => 'The booking date must be in YYYY-MM-DD format.',
            'start_time.date_format' => 'The start time must be in 24-hour HH:MM format.',
            'end_time.date_format' => 'The end time must be in 24-hour HH:MM format.',
        ];
    }

    public function toData(int $userId): CreateBookingData
    {
        $validated = $this->validated();

        return new CreateBookingData(
            userId: $userId,
            courtId: (int) $validated['court_id'],
            bookingDate: $validated['booking_date'],
            startTime: $validated['start_time'].':00',
            endTime: $validated['end_time'].':00',
        );
    }
}
