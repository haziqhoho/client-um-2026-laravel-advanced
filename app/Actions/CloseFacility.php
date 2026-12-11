<?php

namespace App\Actions;

use App\Enums\BookingStatus;
use App\Jobs\SendClosureNotice;
use App\Models\Booking;
use App\Models\Facility;
use App\Models\FacilityClosure;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\DB;

class CloseFacility
{
    public function __construct(private ChangeBookingStatus $changeStatus) {}

    public function handle(User $admin, Facility $facility, CarbonImmutable $startsAt, CarbonImmutable $endsAt, string $reason): FacilityClosure
    {
        [$closure, $cancelled] = DB::transaction(function () use ($admin, $facility, $startsAt, $endsAt, $reason) {
            Facility::whereKey($facility->id)->lockForUpdate()->first();

            $closure = FacilityClosure::create([
                'tenant_id' => $facility->tenant_id,
                'facility_id' => $facility->id,
                'closed_by' => $admin->id,
                'starts_at' => $startsAt,
                'ends_at' => $endsAt,
                'reason' => $reason,
            ]);

            $bookings = Booking::overlapping($facility->id, $startsAt->toDateTimeString(), $endsAt->toDateTimeString())->get();

            foreach ($bookings as $booking) {
                $this->changeStatus->handle($booking, BookingStatus::Cancelled, $admin, "Facility closed: {$reason}");
            }

            return [$closure, $bookings];
        });

        if ($cancelled->isNotEmpty()) {
            Bus::batch($cancelled->map(fn (Booking $booking) => new SendClosureNotice($booking, $reason))->all())
                ->name("Closure of {$facility->name}")
                ->allowFailures()
                ->dispatch();
        }

        return $closure;
    }
}
