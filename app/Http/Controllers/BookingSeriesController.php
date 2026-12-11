<?php

namespace App\Http\Controllers;

use App\Actions\CreateBookingSeries;
use App\Http\Requests\StoreBookingSeriesRequest;
use Illuminate\Http\RedirectResponse;

class BookingSeriesController extends Controller
{
    public function store(StoreBookingSeriesRequest $request, CreateBookingSeries $createBookingSeries): RedirectResponse
    {
        ['bookings' => $bookings, 'skipped' => $skipped] = $createBookingSeries->handle(
            $request->user(),
            $request->facility(),
            $request->firstWeek(),
            $request->until(),
        );

        $status = count($bookings).' weekly bookings received. An admin will confirm them shortly.';

        if ($skipped) {
            $status .= ' Skipped, public holiday: '.collect($skipped)->map(fn (string $name, string $date) => "{$date} ({$name})")->join(', ').'.';
        }

        return redirect()->route('bookings.index')->with('status', $status);
    }
}
