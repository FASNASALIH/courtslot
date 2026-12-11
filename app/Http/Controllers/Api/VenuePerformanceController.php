<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\VenuePerformanceRequest;
use App\Http\Resources\VenuePerformanceResource;
use App\Services\VenuePerformanceService;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class VenuePerformanceController extends Controller
{
    public function index(VenuePerformanceRequest $request, VenuePerformanceService $performance): AnonymousResourceCollection
    {
        $filters = $request->toFilters();

        return VenuePerformanceResource::collection($performance->paginate($filters))->additional([
            'period' => [
                'month' => $filters->month,
                'year' => $filters->year,
            ],
            'ranking_method' => 'dense', // ties share a rank; the next rank is NOT skipped (1,1,2)
            'categories' => [
                'A' => 'more than 15 bookings',
                'B' => '10 to 15 bookings',
                'C' => '5 to 9 bookings',
                'D' => 'fewer than 5 bookings',
            ],
        ]);
    }
}
