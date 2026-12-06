<?php

namespace App\Support;

use App\Enums\PassengerType;
use App\Enums\TravelClass;
use App\Models\FlightSchedule;
use App\Services\FareCalculator;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * The flights and passenger counts a customer chose, re-checked against the
 * database at every step of the booking flow (prices and seats can change).
 */
class FlightSelection
{
    private function __construct(
        public readonly FlightSchedule $outbound,
        public readonly ?FlightSchedule $inbound,
        public readonly TravelClass $class,
        public readonly int $adults,
        public readonly int $children,
        public readonly int $infants,
    ) {
    }

    /**
     * @throws ValidationException with a customer-facing reason
     */
    public static function fromInput(array $input): self
    {
        $max = config('booking.max_passengers');
        $data = Validator::make($input, [
            'outbound' => ['required', 'integer'],
            'return' => ['nullable', 'integer', 'different:outbound'],
            'class' => ['required', Rule::in(TravelClass::values())],
            'adults' => ['required', 'integer', 'min:1', "max:{$max}"],
            'children' => ['nullable', 'integer', 'min:0', "max:{$max}"],
            'infants' => ['nullable', 'integer', 'min:0', 'lte:adults'],
        ])->validate();

        $class = TravelClass::from($data['class']);
        $adults = (int) $data['adults'];
        $children = (int) ($data['children'] ?? 0);
        $infants = (int) ($data['infants'] ?? 0);

        if ($adults + $children > $max) {
            self::fail("A booking can include at most {$max} seated passengers.");
        }

        $with = ['flight.airline', 'flight.origin', 'flight.destination', 'flight.fares'];
        $outbound = FlightSchedule::with($with)->find($data['outbound']);
        $inbound = ! empty($data['return']) ? FlightSchedule::with($with)->find($data['return']) : null;

        if (! $outbound || (! empty($data['return']) && ! $inbound)) {
            self::fail('The selected flight could not be found. Please search again.');
        }

        foreach (array_filter(['departure' => $outbound, 'return' => $inbound]) as $label => $schedule) {
            if (! $schedule->isBookable()) {
                self::fail("The {$label} flight is no longer available for booking.");
            }
            if (! $schedule->flight->fareFor($class)) {
                self::fail("The {$label} flight does not offer {$class->label()}.");
            }
            if ($schedule->seatsAvailable($class) < $adults + $children) {
                self::fail("There are not enough {$class->label()} seats left on the {$label} flight.");
            }
        }

        if ($inbound) {
            $reversed = $inbound->flight->origin_airport_id === $outbound->flight->destination_airport_id
                && $inbound->flight->destination_airport_id === $outbound->flight->origin_airport_id;
            if (! $reversed || $inbound->departs_at->lessThanOrEqualTo($outbound->arrives_at)) {
                self::fail('The return flight does not match the departure flight.');
            }
        }

        return new self($outbound, $inbound, $class, $adults, $children, $infants);
    }

    private static function fail(string $message): never
    {
        throw ValidationException::withMessages(['selection' => $message]);
    }

    /** @return array<FlightSchedule> */
    public function legs(): array
    {
        return array_values(array_filter([$this->outbound, $this->inbound]));
    }

    public function quote(): array
    {
        $fares = ['Departure' => (float) $this->outbound->flight->fareFor($this->class)->price];
        if ($this->inbound) {
            $fares['Return'] = (float) $this->inbound->flight->fareFor($this->class)->price;
        }

        return app(FareCalculator::class)->quote($fares, $this->adults, $this->children, $this->infants);
    }

    /** One entry per passenger, adults first. @return array<PassengerType> */
    public function passengerTypes(): array
    {
        return array_merge(
            array_fill(0, $this->adults, PassengerType::Adult),
            array_fill(0, $this->children, PassengerType::Child),
            array_fill(0, $this->infants, PassengerType::Infant),
        );
    }

    public function toQuery(): array
    {
        return array_filter([
            'outbound' => $this->outbound->id,
            'return' => $this->inbound?->id,
            'class' => $this->class->value,
            'adults' => $this->adults,
            'children' => $this->children,
            'infants' => $this->infants,
        ], fn ($v) => $v !== null);
    }

    /** Query string to go back to the search results for this trip. */
    public function searchQuery(): array
    {
        return array_filter([
            'from' => $this->outbound->flight->origin->code,
            'to' => $this->outbound->flight->destination->code,
            'depart' => $this->outbound->departs_at->toDateString(),
            'return' => $this->inbound?->departs_at->toDateString(),
            'trip' => $this->inbound ? 'round_trip' : 'one_way',
            'class' => $this->class->value,
            'adults' => $this->adults,
            'children' => $this->children,
            'infants' => $this->infants,
        ], fn ($v) => $v !== null);
    }

    public function totalPassengers(): int
    {
        return $this->adults + $this->children + $this->infants;
    }
}
