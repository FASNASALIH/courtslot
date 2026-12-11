<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\DataTransferObjects\VenuePerformanceFilters;
use App\Enums\VenueCategory;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;

class VenuePerformanceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'month' => ['nullable', 'integer', 'between:1,12'],
            'year' => ['nullable', 'integer', 'between:2000,2100'],
            'category' => ['nullable', Rule::enum(VenueCategory::class)],
            'venue_id' => ['nullable', 'integer', 'exists:venues,id'],
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'between:1,100'],
            'sort_by' => ['nullable', Rule::in(['rank', 'booking_count', 'venue_name'])],
            'sort_dir' => ['nullable', Rule::in(['asc', 'desc'])],
        ];
    }

    public function toFilters(): VenuePerformanceFilters
    {
        $v = $this->validated();
        $now = Carbon::now(); // app timezone (set APP_TIMEZONE=Asia/Kolkata in .env)

        return new VenuePerformanceFilters(
            month: (int) ($v['month'] ?? $now->month),
            year: (int) ($v['year'] ?? $now->year),
            category: isset($v['category']) ? VenueCategory::from($v['category']) : null,
            venueId: isset($v['venue_id']) ? (int) $v['venue_id'] : null,
            perPage: (int) ($v['per_page'] ?? 20),
            sortBy: $v['sort_by'] ?? 'rank',
            sortDir: $v['sort_dir'] ?? 'asc',
        );
    }
}
