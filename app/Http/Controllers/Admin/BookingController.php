<?php

namespace App\Http\Controllers\Admin;

use App\Enums\BookingStatus;
use App\Enums\PaymentStatus;
use App\Http\Controllers\Controller;
use App\Models\Airline;
use App\Models\Booking;
use App\Services\BookingService;
use DomainException;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class BookingController extends Controller
{
    public function __construct(private readonly BookingService $service)
    {
    }

    public function index(Request $request)
    {
        $bookings = Booking::with('user', 'outbound.flight.airline', 'outbound.flight.origin', 'outbound.flight.destination')
            ->search($request->query('q'))
            ->when($request->query('status'), fn ($q, $s) => $q->where('status', $s))
            ->when($request->query('payment'), fn ($q, $s) => $q->where('payment_status', $s))
            ->when($request->query('airline'), fn ($q, $id) => $q->whereHas('outbound.flight', fn ($f) => $f->where('airline_id', $id)))
            ->when($request->query('customer'), fn ($q, $id) => $q->where('user_id', $id))
            ->when($request->query('from'), fn ($q, $d) => $q->whereHas('outbound', fn ($s) => $s->whereDate('departs_at', '>=', $d)))
            ->when($request->query('to'), fn ($q, $d) => $q->whereHas('outbound', fn ($s) => $s->whereDate('departs_at', '<=', $d)))
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('admin.bookings.index', [
            'bookings' => $bookings,
            'airlines' => Airline::orderBy('name')->get(),
        ]);
    }

    public function show(Booking $booking)
    {
        $booking->load(['user', 'passengers', 'payments.reviewer', 'histories.user',
            'outbound.flight.airline', 'outbound.flight.origin', 'outbound.flight.destination',
            'inbound.flight.airline', 'inbound.flight.origin', 'inbound.flight.destination']);

        return view('admin.bookings.show', compact('booking'));
    }

    public function updateStatus(Request $request, Booking $booking)
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(BookingStatus::values())],
            'note' => [Rule::requiredIf($request->input('status') === BookingStatus::Cancelled->value), 'nullable', 'string', 'max:255'],
        ], ['note.required' => 'Give a reason for cancelling.']);

        try {
            $this->service->changeStatus($booking, BookingStatus::from($data['status']), $request->user(), $data['note'] ?? null);
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', "Booking {$booking->reference} is now {$booking->status->label()}.");
    }

    public function refund(Request $request, Booking $booking)
    {
        $data = $request->validate(['note' => ['nullable', 'string', 'max:255']]);

        try {
            $this->service->refund($booking, $request->user(), $data['note'] ?? null);
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Booking marked as refunded.');
    }
}
