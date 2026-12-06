<?php

namespace App\Support;

use App\Enums\TravelClass;
use App\Enums\TripType;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

/** Validation for the flight search query string (a GET form, so not a FormRequest). */
class FlightSearchRules
{
    public static function normalize(Request $request): array
    {
        $trip = $request->query('trip', TripType::OneWay->value);

        return array_merge($request->query(), [
            'from' => strtoupper((string) $request->query('from')),
            'to' => strtoupper((string) $request->query('to')),
            'trip' => $trip,
            'class' => $request->query('class', TravelClass::Economy->value),
            'adults' => (int) $request->query('adults', 1),
            'children' => (int) $request->query('children', 0),
            'infants' => (int) $request->query('infants', 0),
            'return' => $trip === TripType::RoundTrip->value ? $request->query('return') : null,
        ]);
    }

    public static function validator(array $data): \Illuminate\Validation\Validator
    {
        $max = config('booking.max_passengers');

        $validator = Validator::make($data, [
            'from' => ['required', Rule::exists('airports', 'code')->where('is_active', true)],
            'to' => ['required', 'different:from', Rule::exists('airports', 'code')->where('is_active', true)],
            'trip' => ['required', Rule::in(TripType::values())],
            'depart' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'return' => ['nullable', 'required_if:trip,' . TripType::RoundTrip->value, 'date_format:Y-m-d', 'after_or_equal:depart'],
            'class' => ['required', Rule::in(TravelClass::values())],
            'adults' => ['required', 'integer', 'min:1', "max:{$max}"],
            'children' => ['required', 'integer', 'min:0', "max:{$max}"],
            'infants' => ['required', 'integer', 'min:0', 'lte:adults'],
            'outbound' => ['nullable', 'integer'],
            'sort' => ['nullable', Rule::in(['price', 'duration', 'earliest', 'latest'])],
            'airlines' => ['nullable', 'array'],
            'airlines.*' => ['integer'],
            'stops' => ['nullable', Rule::in(['0', '1'])],
            'time' => ['nullable', Rule::in(['morning', 'afternoon', 'evening', 'night'])],
        ], [
            'from.required' => 'Choose where you are flying from.',
            'from.exists' => 'Choose a departure airport from the list.',
            'to.required' => 'Choose where you are flying to.',
            'to.exists' => 'Choose a destination airport from the list.',
            'to.different' => 'Departure and destination cannot be the same.',
            'depart.required' => 'Choose a departure date.',
            'depart.after_or_equal' => 'The departure date cannot be in the past.',
            'return.required_if' => 'Choose a return date for a round trip.',
            'return.after_or_equal' => 'The return date must be on or after the departure date.',
            'adults.min' => 'At least one adult must travel.',
            'infants.lte' => 'Each infant must travel with an adult.',
        ], ['depart' => 'departure date', 'return' => 'return date']);

        $validator->after(function ($v) use ($data, $max) {
            if ((int) $data['adults'] + (int) $data['children'] > $max) {
                $v->errors()->add('adults', "A booking can include at most {$max} seated passengers.");
            }
        });

        return $validator;
    }
}
