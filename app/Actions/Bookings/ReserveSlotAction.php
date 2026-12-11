<?php

declare(strict_types=1);

namespace App\Actions\Bookings;

use App\DataTransferObjects\CreateBookingData;
use App\Enums\BookingStatus;
use App\Exceptions\SlotUnavailableException;
use App\Models\Booking;
use App\Models\Court;
use App\Models\User;
use App\Models\Venue;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

/**
 * API 1 use case: reserve a court slot exclusively.
 *
 * Order of work (cheap checks first, lock last and shortest):
 *   1. load user + court (404-style failure if missing)
 *   2. authorize via BookingPolicy            -> 403
 *   3. business rules (hours, 30 days, 30m-2h) -> 422
 *   4. BEGIN TRANSACTION
 *        lock the court row (SELECT ... FOR UPDATE)
 *        re-check overlap against CONFIRMED bookings -> 409
 *        INSERT the booking
 *      COMMIT
 *
 * Why lock the COURT row and not the booking rows? An overlap check on
 * "existing rows" cannot lock rows that do not exist yet, so two concurrent
 * requests could both see "no clash" and both insert. Every booking for a court
 * first has to take that court's row lock, so bookings for the SAME court are
 * serialized, while bookings for different courts still run in parallel.
 */
final class ReserveSlotAction
{
    public const MIN_DURATION_MINUTES = 30;
    public const MAX_DURATION_MINUTES = 120;
    public const MAX_ADVANCE_DAYS = 30;

    public function execute(CreateBookingData $data): Booking
    {
        $user = User::findOrFail($data->userId);
        $court = Court::with('venue')->findOrFail($data->courtId);

        Gate::forUser($user)->authorize('create', [Booking::class, $court]);

        $this->assertBusinessRules($court->venue, $data);

        // The 2nd argument retries the whole transaction on a database deadlock (up to 3 attempts).
        return DB::transaction(function () use ($data, $court): Booking {
            Court::whereKey($court->id)->lockForUpdate()->firstOrFail();

            if ($this->overlapsConfirmedBooking($data)) {
                Log::warning('booking.conflict', [
                    'court_id' => $data->courtId,
                    'user_id' => $data->userId,
                    'date' => $data->bookingDate,
                    'start' => $data->startTime,
                    'end' => $data->endTime,
                ]);

                throw new SlotUnavailableException();
            }

            $booking = Booking::create([
                'user_id' => $data->userId,
                'court_id' => $data->courtId,
                'booking_date' => $data->bookingDate,
                'start_time' => $data->startTime,
                'end_time' => $data->endTime,
                'status' => BookingStatus::Confirmed,
            ]);

            Log::info('booking.created', [
                'booking_id' => $booking->id,
                'court_id' => $data->courtId,
                'user_id' => $data->userId,
                'date' => $data->bookingDate,
                'start' => $data->startTime,
                'end' => $data->endTime,
            ]);

            return $booking;
        }, 3);
    }

    /**
     * Two time ranges overlap when each one starts before the other ends.
     * Strict comparisons (< and >) mean back-to-back slots (10:00-11:00 and 11:00-12:00) are allowed.
     * Cancelled bookings never block a slot.
     */
    private function overlapsConfirmedBooking(CreateBookingData $data): bool
    {
        return Booking::where('court_id', $data->courtId)
            ->where('booking_date', $data->bookingDate)
            ->where('status', BookingStatus::Confirmed->value)
            ->where('start_time', '<', $data->endTime)
            ->where('end_time', '>', $data->startTime)
            ->exists();
    }

    /**
     * Rules that need the venue's configuration. Checked BEFORE taking the lock so that
     * invalid requests never hold a database lock. All problems are reported together.
     */
    private function assertBusinessRules(Venue $venue, CreateBookingData $data): void
    {
        $timezone = $venue->timezone ?: config('app.timezone');
        $errors = [];

        $start = $this->minutesOfDay($data->startTime);
        $end = $this->minutesOfDay($data->endTime);
        $duration = $end - $start;

        // Slot duration: 30 minutes .. 2 hours
        if ($duration < self::MIN_DURATION_MINUTES || $duration > self::MAX_DURATION_MINUTES) {
            $errors['end_time'][] = 'Booking duration must be between 30 minutes and 2 hours.';
        }

        // Inside the venue's working hours
        if ($start < $this->minutesOfDay($venue->open_time) || $end > $this->minutesOfDay($venue->close_time)) {
            $errors['start_time'][] = sprintf(
                'Booking must be within the venue working hours (%s - %s).',
                substr((string) $venue->open_time, 0, 5),
                substr((string) $venue->close_time, 0, 5),
            );
        }

        // Date window: today .. today + 30 days, evaluated in the VENUE's timezone
        $now = Carbon::now($timezone);
        $today = $now->copy()->startOfDay();
        $date = Carbon::createFromFormat('!Y-m-d', $data->bookingDate, $timezone);

        if ($date->lt($today)) {
            $errors['booking_date'][] = 'Booking date cannot be in the past.';
        } elseif ($date->gt($today->copy()->addDays(self::MAX_ADVANCE_DAYS))) {
            $errors['booking_date'][] = 'Bookings can only be made up to 30 days in advance.';
        } elseif ($date->equalTo($today) && $start < ($now->hour * 60 + $now->minute)) {
            $errors['start_time'][] = 'The start time has already passed.';
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }
    }

    /**
     * "HH:MM" or "HH:MM:SS" -> minutes since midnight.
     */
    private function minutesOfDay(string $time): int
    {
        [$hours, $minutes] = array_map('intval', explode(':', $time));

        return $hours * 60 + $minutes;
    }
}
