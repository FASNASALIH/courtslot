<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\VenueReportRequest;
use App\Http\Resources\VenueReportResource;
use App\Services\VenueReportService;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class VenueReportController extends Controller
{
    public function index(VenueReportRequest $request, VenueReportService $reports): AnonymousResourceCollection
    {
        $filters = $request->toFilters();

        return VenueReportResource::collection($reports->paginate($filters))->additional([
            'highest_count_venues' => VenueReportResource::collection($reports->highest($filters))->resolve($request),
            'lowest_count_venues' => VenueReportResource::collection($reports->lowest($filters))->resolve($request),
            'filters' => [
                'month' => $filters->month,
                'year' => $filters->year,
                'venue_id' => $filters->venueId,
                'min_count' => $filters->minCount,
                'max_count' => $filters->maxCount,
                'sort_by' => $filters->sortBy,
                'sort_dir' => $filters->sortDir,
                'top_n' => $filters->topN,
            ],
        ]);
    }
}
