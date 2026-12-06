<?php

namespace App\Http\Controllers;

use App\Enums\BookingStatus;
use App\Enums\PaymentMethod;
use App\Models\Booking;
use App\Services\BookingService;
use DomainException;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** The signed-in customer's own bookings. */
class BookingController extends Controller
{
    public function __construct(private readonly BookingService $service)
    {
    }

    public function index(Request $request)
    {
        $tab = in_array($request->query('tab'), ['upcoming', 'past', 'cancelled'], true) ? $request->query('tab') : 'upcoming';
        $with = ['outbound.flight.airline', 'outbound.flight.origin', 'outbound.flight.destination', 'inbound.flight.airline'];

        $query = $request->user()->bookings()->with($with)
            ->join('flight_schedules as fs', 'fs.id', '=', 'bookings.outbound_schedule_id')
            ->select('bookings.*');

        $query = match ($tab) {
            'upcoming' => $query->whereIn('bookings.status', [BookingStatus::Pending->value, BookingStatus::Confirmed->value])
                ->where('fs.departs_at', '>=', now())->orderBy('fs.departs_at'),
            'past' => $query->where('bookings.status', '!=', BookingStatus::Cancelled->value)
                ->where('fs.departs_at', '<', now())->orderByDesc('fs.departs_at'),
            'cancelled' => $query->where('bookings.status', BookingStatus::Cancelled->value)->latest('bookings.updated_at'),
        };

        return view('bookings.index', ['bookings' => $query->paginate(10)->withQueryString(), 'tab' => $tab]);
    }

    public function show(Request $request, Booking $booking)
    {
        $this->authorizeOwner($request, $booking);

        $booking->load(['outbound.flight.airline', 'outbound.flight.origin', 'outbound.flight.destination',
            'inbound.flight.airline', 'inbound.flight.origin', 'inbound.flight.destination',
            'passengers', 'payments', 'histories']);

        return view('bookings.show', compact('booking'));
    }

    public function cancel(Request $request, Booking $booking)
    {
        $this->authorizeOwner($request, $booking);
        $data = $request->validate(['reason' => ['nullable', 'string', 'max:255']]);

        try {
            $this->service->cancelByCustomer($booking, $request->user(), $data['reason'] ?? null);
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', "Booking {$booking->reference} has been cancelled.");
    }

    public function payment(Request $request, Booking $booking)
    {
        $this->authorizeOwner($request, $booking);
        $data = $request->validate([
            'method' => ['required', Rule::in(PaymentMethod::values())],
            'reference' => ['required', 'string', 'min:4', 'max:100'],
        ], [], ['reference' => 'payment reference number']);

        try {
            $this->service->submitPayment($booking, PaymentMethod::from($data['method']), trim($data['reference']), $request->user());
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Payment details submitted. We will confirm your booking once the payment is verified.');
    }

    private function authorizeOwner(Request $request, Booking $booking): void
    {
        // 404 rather than 403 so references of other customers cannot be probed.
        abort_unless($booking->user_id === $request->user()->id, 404);
    }
}
