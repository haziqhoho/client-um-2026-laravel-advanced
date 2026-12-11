<?php

namespace App\Http\Requests;

use App\Data\BookingData;
use App\Models\Facility;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StoreBookingSeriesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'facility' => ['required', 'string', 'exists:facilities,uuid'],
            'weekday' => ['required', 'integer', 'between:1,5'],
            'starts' => ['required', 'date_format:H:i'],
            'ends' => ['required', 'date_format:H:i', 'after:starts'],
            'from' => ['required', 'date', 'after:today'],
            'until' => ['required', 'date', 'after_or_equal:from'],
            'purpose' => ['required', 'string', 'max:255'],
            'attendees' => ['required', 'integer', 'min:1'],
        ];
    }

    /**
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [function (Validator $validator) {
            if ($validator->errors()->isEmpty() && $this->firstWeek()->startsAt->addWeeks(14)->lte($this->until())) {
                $validator->errors()->add('until', 'A series runs for 14 weeks at most.');
            }
        }];
    }

    public function facility(): Facility
    {
        return Facility::where('uuid', $this->input('facility'))->firstOrFail();
    }

    public function firstWeek(): BookingData
    {
        $day = CarbonImmutable::parse($this->input('from'))->subDay()->next($this->integer('weekday') % 7);

        return new BookingData(
            $day->setTimeFromTimeString($this->input('starts')),
            $day->setTimeFromTimeString($this->input('ends')),
            $this->input('purpose'),
            $this->integer('attendees'),
        );
    }

    public function until(): CarbonImmutable
    {
        return CarbonImmutable::parse($this->input('until'));
    }
}
