<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\DataTransferObjects\VenueReportFilters;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class VenueReportRequest extends FormRequest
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
        $maxCountRules = ['nullable', 'integer', 'min:0'];
        if ($this->filled('min_count')) {
            // only compare when min_count was actually sent
            $maxCountRules[] = 'gte:min_count';
        }

        return [
            'month' => ['nullable', 'integer', 'between:1,12'],
            'year' => ['nullable', 'integer', 'between:2000,2100', 'required_with:month'],
            'venue_id' => ['nullable', 'integer', 'exists:venues,id'],
            'min_count' => ['nullable', 'integer', 'min:0'],
            'max_count' => $maxCountRules,
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'between:1,100'],
            'sort_by' => ['nullable', Rule::in(['booking_count', 'name', 'id'])],
            'sort_dir' => ['nullable', Rule::in(['asc', 'desc'])],
            'top_n' => ['nullable', 'integer', 'between:1,20'],
        ];
    }

    public function toFilters(): VenueReportFilters
    {
        $v = $this->validated();

        return new VenueReportFilters(
            month: isset($v['month']) ? (int) $v['month'] : null,
            year: isset($v['year']) ? (int) $v['year'] : null,
            venueId: isset($v['venue_id']) ? (int) $v['venue_id'] : null,
            minCount: isset($v['min_count']) ? (int) $v['min_count'] : null,
            maxCount: isset($v['max_count']) ? (int) $v['max_count'] : null,
            perPage: (int) ($v['per_page'] ?? 20),
            sortBy: $v['sort_by'] ?? 'booking_count',
            sortDir: $v['sort_dir'] ?? 'desc',
            topN: (int) ($v['top_n'] ?? 3),
        );
    }
}
