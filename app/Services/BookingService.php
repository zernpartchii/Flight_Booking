<?php

namespace App\Services;

use App\Enums\BookingStatus;
use App\Enums\PassengerType;
use App\Enums\PaymentMethod;
use App\Enums\PaymentRecordStatus;
use App\Enums\PaymentStatus;
use App\Enums\TravelClass;
use App\Enums\TripType;
use App\Models\Booking;
use App\Models\FlightSchedule;
use App\Models\Payment;
use App\Models\User;
use DomainException;
use Illuminate\Support\Facades\DB;

/**
 * The only place booking and payment states change, so that the two stay
 * consistent and every change is recorded in the booking's history.
 */
class BookingService
{
    public function __construct(
        private readonly SeatInventory $inventory,
        private readonly FareCalculator $fares,
    ) {
    }

    /**
     * Create a booking from a validated draft. Schedule rows are locked while
     * seats are counted so two customers cannot take the last seat at once.
     *
     * @throws DomainException when a flight is no longer bookable or is full
     */
    public function create(User $user, array $draft): Booking
    {
        return DB::transaction(function () use ($user, $draft) {
            $class = TravelClass::from($draft['travel_class']);
            $ids = array_values(array_filter([$draft['outbound_schedule_id'], $draft['return_schedule_id'] ?? null]));

            $schedules = FlightSchedule::with('flight.fares', 'flight.airline')
                ->whereIn('id', $ids)
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $seats = $draft['adults'] + $draft['children'];
            $legFares = [];

            foreach ($ids as $i => $id) {
                $schedule = $schedules->get($id);
                $label = $i === 0 ? 'Departure' : 'Return';

                if (! $schedule || ! $schedule->isBookable()) {
                    throw new DomainException("The {$label} flight is no longer available for booking.");
                }
                $fare = $schedule->flight->fareFor($class);
                if (! $fare) {
                    throw new DomainException("The {$label} flight does not offer {$class->label()}.");
                }
                if ($this->inventory->available($schedule, $class) < $seats) {
                    throw new DomainException("Not enough {$class->label()} seats left on the {$label} flight ({$schedule->flight->flight_number}).");
                }
                $legFares[$label] = (float) $fare->price;
            }

            if (count($ids) === 2 && $schedules[$ids[1]]->departs_at->lessThan($schedules[$ids[0]]->arrives_at)) {
                throw new DomainException('The return flight must depart after the departure flight arrives.');
            }

            $quote = $this->fares->quote($legFares, $draft['adults'], $draft['children'], $draft['infants']);

            $booking = Booking::create([
                'reference' => ReferenceGenerator::make('FB', Booking::class),
                'user_id' => $user->id,
                'trip_type' => count($ids) === 2 ? TripType::RoundTrip : TripType::OneWay,
                'outbound_schedule_id' => $ids[0],
                'return_schedule_id' => $ids[1] ?? null,
                'travel_class' => $class,
                'adults' => $draft['adults'],
                'children' => $draft['children'],
                'infants' => $draft['infants'],
                'outbound_fare' => $legFares['Departure'],
                'return_fare' => $legFares['Return'] ?? null,
                'base_amount' => $quote['base'],
                'taxes_amount' => $quote['taxes'],
                'fees_amount' => $quote['fees'],
                'total_amount' => $quote['total'],
                'contact_email' => $draft['contact_email'],
                'contact_phone' => $draft['contact_phone'],
                'status' => BookingStatus::Pending,
                'payment_status' => PaymentStatus::Unpaid,
            ]);

            foreach ($draft['passengers'] as $p) {
                $booking->passengers()->create([
                    'type' => PassengerType::from($p['type']),
                    'first_name' => $p['first_name'],
                    'last_name' => $p['last_name'],
                    'date_of_birth' => $p['date_of_birth'],
                    'gender' => $p['gender'] ?? null,
                    'nationality' => $p['nationality'] ?? null,
                ]);
            }

            $this->log($booking, 'status', null, BookingStatus::Pending->value, $user, 'Booking request submitted');

            return $booking;
        });
    }

    public function changeStatus(Booking $booking, BookingStatus $to, ?User $actor, ?string $note = null): void
    {
        $from = $booking->status;

        if (! $from->canTransitionTo($to)) {
            throw new DomainException("A {$from->label()} booking cannot be changed to {$to->label()}.");
        }
        if ($to === BookingStatus::Confirmed && $booking->payment_status !== PaymentStatus::Paid) {
            throw new DomainException('Verify the payment before confirming this booking.');
        }
        if ($to === BookingStatus::Completed && $booking->outbound->departs_at->isFuture()) {
            throw new DomainException('A booking can only be completed after its flight has departed.');
        }

        DB::transaction(function () use ($booking, $from, $to, $actor, $note) {
            $booking->status = $to;
            if ($to === BookingStatus::Cancelled) {
                $booking->cancelled_at = now();
                $booking->cancellation_reason = $note;
                // Payment awaiting review is moot once the booking is cancelled.
                $booking->payments()->where('status', PaymentRecordStatus::Submitted)
                    ->update(['status' => PaymentRecordStatus::Rejected, 'notes' => 'Booking cancelled']);
                if ($booking->payment_status === PaymentStatus::ForVerification) {
                    $this->setPaymentStatus($booking, PaymentStatus::Unpaid, $actor, 'Booking cancelled');
                }
            }
            $booking->save();
            $this->log($booking, 'status', $from->value, $to->value, $actor, $note);
        });
    }

    public function cancelByCustomer(Booking $booking, User $customer, ?string $reason): void
    {
        if (! $booking->customerCanCancel()) {
            throw new DomainException('This booking can no longer be cancelled online. Please contact us.');
        }

        $this->changeStatus($booking, BookingStatus::Cancelled, $customer, $reason ?: 'Cancelled by customer');
    }

    public function submitPayment(Booking $booking, PaymentMethod $method, string $reference, User $actor): Payment
    {
        if (! $booking->canSubmitPayment()) {
            throw new DomainException('Payment details cannot be submitted for this booking right now.');
        }

        return DB::transaction(function () use ($booking, $method, $reference, $actor) {
            $payment = $booking->payments()->create([
                'method' => $method,
                'reference' => $reference,
                'amount' => $booking->total_amount,
                'status' => PaymentRecordStatus::Submitted,
            ]);
            $this->setPaymentStatus($booking, PaymentStatus::ForVerification, $actor, "{$method->label()} reference {$reference} submitted");
            $booking->save();

            return $payment;
        });
    }

    /** Verifying a payment marks the booking paid and confirms it if still pending. */
    public function verifyPayment(Payment $payment, User $admin, ?string $note = null): void
    {
        if ($payment->status !== PaymentRecordStatus::Submitted) {
            throw new DomainException('Only payments awaiting verification can be verified.');
        }
        $booking = $payment->booking;
        if ($booking->status === BookingStatus::Cancelled) {
            throw new DomainException('This booking is cancelled.');
        }

        DB::transaction(function () use ($payment, $booking, $admin, $note) {
            $this->review($payment, PaymentRecordStatus::Verified, $admin, $note);
            $this->setPaymentStatus($booking, PaymentStatus::Paid, $admin, 'Payment verified');
            $booking->save();

            if ($booking->status === BookingStatus::Pending) {
                $this->changeStatus($booking, BookingStatus::Confirmed, $admin, 'Confirmed after payment verification');
            }
        });
    }

    public function rejectPayment(Payment $payment, User $admin, string $reason): void
    {
        if ($payment->status !== PaymentRecordStatus::Submitted) {
            throw new DomainException('Only payments awaiting verification can be rejected.');
        }

        DB::transaction(function () use ($payment, $admin, $reason) {
            $this->review($payment, PaymentRecordStatus::Rejected, $admin, $reason);
            $booking = $payment->booking;
            $this->setPaymentStatus($booking, PaymentStatus::Unpaid, $admin, "Payment rejected: {$reason}");
            $booking->save();
        });
    }

    public function refund(Booking $booking, User $admin, ?string $note = null): void
    {
        if ($booking->status !== BookingStatus::Cancelled || $booking->payment_status !== PaymentStatus::Paid) {
            throw new DomainException('Only paid bookings that are cancelled can be marked as refunded.');
        }

        DB::transaction(function () use ($booking, $admin, $note) {
            $booking->payments()->where('status', PaymentRecordStatus::Verified)
                ->update(['status' => PaymentRecordStatus::Refunded]);
            $this->setPaymentStatus($booking, PaymentStatus::Refunded, $admin, $note ?: 'Refund issued');
            $booking->save();
        });
    }

    private function review(Payment $payment, PaymentRecordStatus $status, User $admin, ?string $note): void
    {
        $payment->status = $status;
        $payment->notes = $note;
        $payment->reviewed_by = $admin->id;
        $payment->reviewed_at = now();
        $payment->save();
    }

    private function setPaymentStatus(Booking $booking, PaymentStatus $to, ?User $actor, ?string $note): void
    {
        $from = $booking->payment_status;
        $booking->payment_status = $to;
        $this->log($booking, 'payment_status', $from?->value, $to->value, $actor, $note);
    }

    private function log(Booking $booking, string $field, ?string $from, string $to, ?User $actor, ?string $note): void
    {
        $booking->histories()->create([
            'user_id' => $actor?->id,
            'field' => $field,
            'from_value' => $from,
            'to_value' => $to,
            'note' => $note ? mb_substr($note, 0, 255) : null,
        ]);
    }
}
