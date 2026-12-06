<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AppointmentStatus;
use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\AppointmentSlot;
use App\Services\AppointmentService;
use DomainException;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;

class AppointmentController extends Controller
{
    public function __construct(private readonly AppointmentService $service)
    {
    }

    public function index(Request $request)
    {
        $when = $request->query('when', 'upcoming');

        $appointments = Appointment::with('slot')
            ->join('appointment_slots as sl', 'sl.id', '=', 'appointments.appointment_slot_id')
            ->select('appointments.*')
            ->when($request->query('q'), fn ($q, $t) => $q->where(fn ($w) => $w
                ->where('appointments.reference', 'like', "%{$t}%")
                ->orWhere('appointments.name', 'like', "%{$t}%")
                ->orWhere('appointments.email', 'like', "%{$t}%")))
            ->when($request->query('status'), fn ($q, $s) => $q->where('appointments.status', $s))
            ->when($request->query('date'), fn ($q, $d) => $q->whereDate('sl.date', $d))
            ->when(! $request->query('date') && $when === 'upcoming', fn ($q) => $q->whereDate('sl.date', '>=', today())
                ->orderBy('sl.date')->orderBy('sl.start_time'))
            ->when(! $request->query('date') && $when === 'past', fn ($q) => $q->whereDate('sl.date', '<', today())
                ->orderByDesc('sl.date')->orderByDesc('sl.start_time'))
            ->orderBy('sl.start_time')
            ->paginate(20)
            ->withQueryString();

        return view('admin.appointments.index', compact('appointments', 'when'));
    }

    public function calendar(Request $request)
    {
        $month = rescue(fn () => Carbon::createFromFormat('Y-m', (string) $request->query('month'))->startOfMonth(), now()->startOfMonth(), false);

        $perDay = Appointment::with('slot')
            ->whereHas('slot', fn ($q) => $q->whereBetween('date', [$month->copy()->startOfMonth()->toDateString(), $month->copy()->endOfMonth()->toDateString()]))
            ->get()
            ->groupBy(fn ($a) => $a->slot->date->toDateString())
            ->map(fn ($day) => [
                'total' => $day->count(),
                'pending' => $day->where('status', AppointmentStatus::Pending)->count(),
                'approved' => $day->where('status', AppointmentStatus::Approved)->count(),
            ]);

        return view('admin.appointments.calendar', compact('month', 'perDay'));
    }

    public function show(Appointment $appointment)
    {
        $appointment->load('slot', 'user');

        $openSlots = AppointmentSlot::where('is_active', true)->upcoming()
            ->whereDate('date', '<=', today()->addDays(60))
            ->withCount('activeAppointments')
            ->orderBy('date')->orderBy('start_time')
            ->get()
            ->filter(fn ($s) => $s->remaining() > 0 && $s->id !== $appointment->appointment_slot_id);

        return view('admin.appointments.show', compact('appointment', 'openSlots'));
    }

    public function updateStatus(Request $request, Appointment $appointment)
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(AppointmentStatus::values())],
            'admin_notes' => [Rule::requiredIf(in_array($request->input('status'), ['rejected', 'cancelled'], true)), 'nullable', 'string', 'max:255'],
        ], ['admin_notes.required' => 'Add a note explaining the reason.']);

        try {
            $this->service->changeStatus($appointment, AppointmentStatus::from($data['status']), $data['admin_notes'] ?? null);
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', "Appointment {$appointment->reference} is now {$appointment->status->label()}.");
    }

    public function reschedule(Request $request, Appointment $appointment)
    {
        $data = $request->validate([
            'appointment_slot_id' => ['required', 'integer', 'exists:appointment_slots,id'],
            'admin_notes' => ['nullable', 'string', 'max:255'],
        ], [], ['appointment_slot_id' => 'new time slot']);

        try {
            $this->service->reschedule($appointment, (int) $data['appointment_slot_id'], $data['admin_notes'] ?? null);
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        $slot = $appointment->load('slot')->slot;

        return back()->with('success', "Appointment rescheduled to {$slot->date->format('D, M j')}, {$slot->timeLabel()}.");
    }
}
