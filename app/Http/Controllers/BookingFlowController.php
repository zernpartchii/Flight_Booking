<?php

namespace App\Http\Controllers;

use App\Enums\PassengerType;
use App\Services\BookingService;
use App\Support\FlightSelection;
use DomainException;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Search → passengers → review → confirm. The draft lives in the session
 * between steps; nothing is saved until the customer confirms.
 */
class BookingFlowController extends Controller
{
    private const DRAFT = 'booking_draft';

    public function passengers(Request $request)
    {
        $selection = $this->selectionOrBack($request->query());
        if (! $selection instanceof FlightSelection) {
            return $selection;
        }

        // Keep what was typed when coming back from the review step.
        $draft = $request->session()->get(self::DRAFT);
        $prefill = ($draft && $draft['selection'] == $selection->toQuery()) ? $draft : null;

        return view('booking.passengers', [
            'selection' => $selection,
            'quote' => $selection->quote(),
            'prefill' => $prefill,
            'user' => $request->user(),
        ]);
    }

    public function savePassengers(Request $request)
    {
        $selection = $this->selectionOrBack($request->input('selection', []));
        if (! $selection instanceof FlightSelection) {
            return $selection;
        }

        $types = $selection->passengerTypes();
        $count = count($types);
        $travelDate = $selection->outbound->departs_at->copy()->startOfDay();

        $rules = [
            'passengers' => ['required', 'array', "size:{$count}"],
            'contact_email' => ['required', 'email:rfc', 'max:255'],
            'contact_phone' => ['required', 'string', 'regex:/^\+?[0-9\s\-()]{7,20}$/'],
        ];
        $attributes = [];

        foreach ($types as $i => $type) {
            $n = $i + 1;
            $rules["passengers.{$i}.first_name"] = ['required', 'string', 'max:100', "regex:/^[\pL\s'.-]+$/u"];
            $rules["passengers.{$i}.last_name"] = ['required', 'string', 'max:100', "regex:/^[\pL\s'.-]+$/u"];
            $rules["passengers.{$i}.date_of_birth"] = ['required', 'date_format:Y-m-d', 'before_or_equal:today', 'after:1900-01-01'];
            $rules["passengers.{$i}.gender"] = ['nullable', Rule::in(['male', 'female', 'other'])];
            $rules["passengers.{$i}.nationality"] = ['nullable', 'string', 'max:60'];
            foreach (['first_name' => 'first name', 'last_name' => 'last name', 'date_of_birth' => 'date of birth', 'gender' => 'gender', 'nationality' => 'nationality'] as $field => $label) {
                $attributes["passengers.{$i}.{$field}"] = "passenger {$n} {$label}";
            }
        }

        $validator = validator($request->all(), $rules, [
            'contact_phone.regex' => 'Enter a valid contact number, e.g. +63 917 123 4567.',
            'regex' => 'The :attribute may only contain letters, spaces, apostrophes, periods and hyphens.',
        ], $attributes);

        // Ages are checked against the travel date, as airlines do.
        $validator->after(function ($v) use ($request, $types, $travelDate) {
            foreach ($types as $i => $type) {
                $dob = $request->input("passengers.{$i}.date_of_birth");
                if (! $dob || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $dob)) {
                    continue;
                }
                $age = Carbon::parse($dob)->diffInYears($travelDate);
                $ok = match ($type) {
                    PassengerType::Adult => $age >= 12,
                    PassengerType::Child => $age >= 2 && $age <= 11,
                    PassengerType::Infant => $age < 2,
                };
                if (! $ok) {
                    $v->errors()->add("passengers.{$i}.date_of_birth", 'Passenger ' . ($i + 1) . " must be {$type->ageRule()} old ({$type->label()}) on the travel date.");
                }
            }
        });

        $data = $validator->validate();

        $passengers = [];
        foreach ($types as $i => $type) {
            $p = $data['passengers'][$i];
            $passengers[] = [
                'type' => $type->value,
                'first_name' => trim($p['first_name']),
                'last_name' => trim($p['last_name']),
                'date_of_birth' => $p['date_of_birth'],
                'gender' => $p['gender'] ?? null,
                'nationality' => isset($p['nationality']) ? trim($p['nationality']) : null,
            ];
        }

        $request->session()->put(self::DRAFT, [
            'selection' => $selection->toQuery(),
            'passengers' => $passengers,
            'contact_email' => $data['contact_email'],
            'contact_phone' => $data['contact_phone'],
        ]);

        return redirect()->route('booking.review');
    }

    public function review(Request $request)
    {
        $draft = $request->session()->get(self::DRAFT);
        if (! $draft) {
            return redirect()->route('flights.search')->with('error', 'Your booking session has expired. Please search again.');
        }

        $selection = $this->selectionOrBack($draft['selection']);
        if (! $selection instanceof FlightSelection) {
            return $selection;
        }

        return view('booking.review', ['selection' => $selection, 'quote' => $selection->quote(), 'draft' => $draft]);
    }

    public function store(Request $request, BookingService $bookings)
    {
        $request->validate(['accept' => ['accepted']], ['accept.accepted' => 'Please confirm that the details are correct and accept the booking terms.']);

        $draft = $request->session()->get(self::DRAFT);
        if (! $draft) {
            return redirect()->route('flights.search')->with('error', 'Your booking session has expired. Please search again.');
        }

        $selection = $this->selectionOrBack($draft['selection']);
        if (! $selection instanceof FlightSelection) {
            return $selection;
        }

        try {
            $booking = $bookings->create($request->user(), [
                'outbound_schedule_id' => $selection->outbound->id,
                'return_schedule_id' => $selection->inbound?->id,
                'travel_class' => $selection->class->value,
                'adults' => $selection->adults,
                'children' => $selection->children,
                'infants' => $selection->infants,
                'passengers' => $draft['passengers'],
                'contact_email' => $draft['contact_email'],
                'contact_phone' => $draft['contact_phone'],
            ]);
        } catch (DomainException $e) {
            return redirect()->route('booking.review')->with('error', $e->getMessage());
        }

        $request->session()->forget(self::DRAFT);

        return redirect()->route('bookings.show', $booking)
            ->with('success', "Booking request {$booking->reference} received. Submit your payment so our team can confirm it.");
    }

    /** Resolve the selection or send the customer back to search with the reason. */
    private function selectionOrBack(array $input): FlightSelection|\Illuminate\Http\RedirectResponse
    {
        try {
            return FlightSelection::fromInput($input);
        } catch (ValidationException $e) {
            return redirect()->route('flights.search')->with('error', collect($e->errors())->flatten()->first());
        }
    }
}
