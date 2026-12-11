<?php

declare(strict_types=1);

namespace App\Exceptions;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use RuntimeException;

/**
 * Thrown when the requested slot overlaps an existing confirmed booking.
 * Rendered as HTTP 409 Conflict (the request is valid, but clashes with current state).
 */
final class SlotUnavailableException extends RuntimeException
{
    public function __construct(string $message = 'The selected slot overlaps with an existing booking for this court.')
    {
        parent::__construct($message);
    }

    public function render(Request $request): JsonResponse
    {
        return response()->json([
            'message' => $this->getMessage(),
            'code' => 'slot_unavailable',
        ], 409);
    }
}
