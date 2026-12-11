<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\Booking;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Public JSON shape of a booking. Expects the court.venue relations to be loaded.
 *
 * @mixin Booking
 */
class BookingResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $start = substr((string) $this->start_time, 0, 5);
        $end = substr((string) $this->end_time, 0, 5);

        return [
            'id' => $this->id,
            'booking_reference' => $this->booking_reference,
            'user_id' => $this->user_id,
            'court' => [
                'id' => $this->court->id,
                'name' => $this->court->name,
            ],
            'venue' => [
                'id' => $this->court->venue->id,
                'name' => $this->court->venue->name,
            ],
            'booking_date' => (string) $this->booking_date,
            'start_time' => $start,
            'end_time' => $end,
            'duration_minutes' => $this->minutes($end) - $this->minutes($start),
            'status' => $this->status->value,
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }

    private function minutes(string $time): int
    {
        [$hours, $minutes] = array_map('intval', explode(':', $time));

        return $hours * 60 + $minutes;
    }
}
