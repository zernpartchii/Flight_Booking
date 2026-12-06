<?php

namespace App\Http\Controllers;

use App\Enums\AppointmentStatus;
use App\Models\Appointment;
use App\Models\AppointmentSlot;
use App\Models\Airport;
use App\Services\AppointmentService;
use DomainException;
use Illuminate\Http\Request;

/**
 * Appointments with our travel team to arrange a booking. These are not
 * flight reservations; guests can request one without an account.
 */
class AppointmentController extends Controller
{
    private const ACCESS = 'appointment_access';

    public function __construct(private readonly AppointmentService $service)
    {
    }

    public function create(Request $request)
    {
        $slots = AppointmentSlot::query()
            ->where('is_active', true)
            ->upcoming()
            ->whereDate('date', '<=', today()->addDays(60))
            ->withCount('activeAppointments')
            ->orderBy('date')->orderBy('start_time')
            ->get();

        // date => [slots...] for the picker; full slots are shown but disabled.
        $calendar = $slots->groupBy(fn ($s) => $s->date->toDateString())
            ->map(fn ($day) => $day->map(fn ($s) => [
                'id' => $s->id,
                'label' => $s->timeLabel(),
                'remaining' => $s->remaining(),
            ])->values());

        return view('appointments.create', [
            'calendar' => $calendar,
            'airports' => Airport::active()->orderBy('city')->get(),
            'user' => $request->user(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'appointment_slot_id' => ['required', 'integer', 'exists:appointment_slots,id'],
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email:rfc', 'max:255'],
            'phone' => ['required', 'string', 'regex:/^\+?[0-9\s\-()]{7,20}$/'],
            'origin' => ['required', 'string', 'max:100'],
            'destination' => ['required', 'string', 'max:100', 'different:origin'],
            'travel_date' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:today'],
            'passengers' => ['required', 'integer', 'min:1', 'max:50'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ], [
            'appointment_slot_id.required' => 'Choose a date and time for your appointment.',
            'phone.regex' => 'Enter a valid contact number, e.g. +63 917 123 4567.',
            'destination.different' => 'Departure and destination cannot be the same.',
        ], ['origin' => 'departure city', 'appointment_slot_id' => 'time slot']);

        $slotId = (int) $data['appointment_slot_id'];
        unset($data['appointment_slot_id']);

        try {
            $appointment = $this->service->book($data, $slotId, $request->user());
        } catch (DomainException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        $this->grantAccess($request, $appointment);

        return redirect()->route('appointments.show', $appointment)
            ->with('success', 'Appointment request received. We will email you once it is approved.');
    }

    public function show(Request $request, Appointment $appointment)
    {
        if (! $this->canAccess($request, $appointment)) {
            return redirect()->route('appointments.lookup')->with('error', 'Enter your reference and email to view this appointment.');
        }

        return view('appointments.show', ['appointment' => $appointment->load('slot')]);
    }

    public function lookupForm()
    {
        return view('appointments.lookup');
    }

    public function lookup(Request $request)
    {
        $data = $request->validate([
            'reference' => ['required', 'string', 'max:12'],
            'email' => ['required', 'email'],
        ]);

        $appointment = Appointment::where('reference', strtoupper(trim($data['reference'])))->first();

        if (! $appointment || strcasecmp($appointment->email, $data['email']) !== 0) {
            return back()->withInput()->with('error', 'No appointment matches that reference and email.');
        }

        $this->grantAccess($request, $appointment);

        return redirect()->route('appointments.show', $appointment);
    }

    public function cancel(Request $request, Appointment $appointment)
    {
        abort_unless($this->canAccess($request, $appointment), 404);

        if (! $appointment->customerCanCancel()) {
            return back()->with('error', 'This appointment can no longer be cancelled.');
        }

        $this->service->changeStatus($appointment, AppointmentStatus::Cancelled);

        return back()->with('success', 'Your appointment has been cancelled.');
    }

    private function grantAccess(Request $request, Appointment $appointment): void
    {
        $request->session()->push(self::ACCESS, $appointment->reference);
    }

    private function canAccess(Request $request, Appointment $appointment): bool
    {
        $user = $request->user();

        return ($user && ($user->isAdmin() || $appointment->user_id === $user->id))
            || in_array($appointment->reference, $request->session()->get(self::ACCESS, []), true);
    }
}
