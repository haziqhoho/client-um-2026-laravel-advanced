<?php

namespace App\Actions;

use App\Data\BookingData;
use App\Models\Booking;
use App\Models\Facility;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CreateWeeklyBookings
{
    public function __construct(private CreateBooking $createBooking) {}

    /**
     * @return list<Booking>
     */
    public function handle(User $user, Facility $facility, BookingData $data, int $weeks): array
    {
        return DB::transaction(function () use ($user, $facility, $data, $weeks) {
            $bookings = [];

            for ($week = 0; $week < $weeks; $week++) {
                $startsAt = $data->startsAt->addWeeks($week);

                try {
                    $bookings[] = $this->createBooking->handle($user, $facility, new BookingData(
                        $startsAt,
                        $data->endsAt->addWeeks($week),
                        $data->purpose,
                        $data->attendees,
                    ));
                } catch (ValidationException $exception) {
                    throw ValidationException::withMessages([
                        'starts_at' => $startsAt->toDateString().': '.collect($exception->errors())->flatten()->first(),
                    ]);
                }
            }

            return $bookings;
        });
    }
}
