<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\DataTransferObjects\VenuePerformanceRow;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Output of API 3: venue_id, venue_name, booking_count, category, rank.
 *
 * @mixin VenuePerformanceRow
 */
class VenuePerformanceResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'venue_id' => $this->venueId,
            'venue_name' => $this->venueName,
            'booking_count' => $this->bookingCount,
            'category' => $this->category->value,
            'rank' => $this->rank,
        ];
    }
}
