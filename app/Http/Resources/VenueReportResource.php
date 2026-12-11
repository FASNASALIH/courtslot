<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\Venue;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * One venue + its confirmed booking_count (an extra column selected by VenueBookingCountQuery).
 *
 * @mixin Venue
 */
class VenueReportResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'address' => $this->address,
            'open_time' => substr((string) $this->open_time, 0, 5),
            'close_time' => substr((string) $this->close_time, 0, 5),
            'timezone' => $this->timezone,
            'is_active' => (bool) $this->is_active,
            'booking_count' => (int) $this->booking_count,
        ];
    }
}
