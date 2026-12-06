@extends('layouts.admin')

@php use App\Enums\AppointmentStatus; $s = $appointment->status; @endphp

@section('title', "Appointment {$appointment->reference}")
@section('breadcrumbs')
    <li class="breadcrumb-item"><a href="{{ route('admin.appointments.index') }}">Appointments</a></li>
    <li class="breadcrumb-item active" aria-current="page">{{ $appointment->reference }}</li>
@endsection

@section('content')
    <x-page-header subtitle="Requested {{ $appointment->created_at->format('F j, Y g:i A') }}{{ $appointment->user ? ' by a registered customer' : ' as a guest' }}" />

    <div class="row g-4">
        <div class="col-xl-8 d-grid gap-4 align-content-start">
            <div class="card">
                <div class="card-body">
                    <div class="d-flex flex-wrap justify-content-between gap-3 mb-4">
                        <div class="d-flex align-items-center gap-3">
                            <span class="trip-date tone-violet"><span class="m d-block">{{ $appointment->slot->date->format('M') }}</span><span class="d d-block">{{ $appointment->slot->date->format('j') }}</span><span class="m d-block" style="font-size:.65rem">{{ $appointment->slot->date->format('D') }}</span></span>
                            <div><div class="fw-bold fs-5 text-dark">{{ $appointment->slot->date->format('l, F j, Y') }}</div><div class="text-muted">{{ $appointment->slot->timeLabel() }}</div></div>
                        </div>
                        <x-badge :status="$s" />
                    </div>
                    <dl class="kv">
                        <dt>Name</dt><dd>@if ($appointment->user)<a href="{{ route('admin.customers.show', $appointment->user) }}">{{ $appointment->name }}</a>@else{{ $appointment->name }}@endif</dd>
                        <dt>Email</dt><dd><a href="mailto:{{ $appointment->email }}">{{ $appointment->email }}</a></dd>
                        <dt>Phone</dt><dd>{{ $appointment->phone }}</dd>
                        <dt>Trip</dt><dd>{{ $appointment->origin }} → {{ $appointment->destination }}</dd>
                        <dt>Travel date</dt><dd>{{ $appointment->travel_date?->format('F j, Y') ?? 'Flexible' }}</dd>
                        <dt>Passengers</dt><dd>{{ $appointment->passengers }}</dd>
                        <dt>Customer notes</dt><dd class="fw-normal">{{ $appointment->notes ?: '—' }}</dd>
                        <dt>Staff note</dt><dd class="fw-normal">{{ $appointment->admin_notes ?: '—' }}</dd>
                    </dl>
                </div>
            </div>

            @if ($s->isOpen())
                <div class="card">
                    <div class="card-header"><h2 class="card-title">Reschedule</h2></div>
                    <div class="card-body">
                        @if ($openSlots->isEmpty())
                            <p class="text-muted small mb-2">No other open slots in the next 60 days.</p>
                            <a href="{{ route('admin.slots.index') }}" class="btn btn-light btn-sm">Create more slots</a>
                        @else
                            <form method="POST" action="{{ route('admin.appointments.reschedule', $appointment) }}" class="row g-3 needs-validation" novalidate data-loading="Rescheduling…">
                                @csrf @method('PATCH')
                                <div class="col-md-6">
                                    <label class="form-label required" for="newSlot">New time slot</label>
                                    <select class="form-select @error('appointment_slot_id') is-invalid @enderror" id="newSlot" name="appointment_slot_id" required>
                                        <option value="">Choose an open slot</option>
                                        @foreach ($openSlots->groupBy(fn ($x) => $x->date->format('l, M j')) as $day => $slots)
                                            <optgroup label="{{ $day }}">
                                                @foreach ($slots as $slot)<option value="{{ $slot->id }}">{{ $slot->timeLabel() }} ({{ $slot->remaining() }} left)</option>@endforeach
                                            </optgroup>
                                        @endforeach
                                    </select>
                                    <div class="invalid-feedback">Choose a new slot.</div>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label" for="reNote">Note to customer</label>
                                    <input type="text" class="form-control" id="reNote" name="admin_notes" maxlength="255" placeholder="Optional">
                                </div>
                                <div class="col-12"><button class="btn btn-primary">Reschedule</button></div>
                            </form>
                        @endif
                    </div>
                </div>
            @endif
        </div>

        <div class="col-xl-4">
            <div class="card">
                <div class="card-header"><h2 class="card-title">Actions</h2></div>
                <div class="card-body d-grid gap-2">
                    @php
                        $actions = match ($s) {
                            AppointmentStatus::Pending => [[AppointmentStatus::Approved, 'success', 'Approve', false], [AppointmentStatus::Rejected, 'outline-danger', 'Reject', true], [AppointmentStatus::Cancelled, 'outline-secondary', 'Cancel', true]],
                            AppointmentStatus::Approved => [[AppointmentStatus::Completed, 'primary', 'Mark completed', false], [AppointmentStatus::Cancelled, 'outline-danger', 'Cancel', true]],
                            default => [],
                        };
                    @endphp
                    @forelse ($actions as [$to, $variant, $label, $needsReason])
                        <form method="POST" action="{{ route('admin.appointments.status', $appointment) }}">@csrf @method('PATCH')
                            <input type="hidden" name="status" value="{{ $to->value }}">
                            <button class="btn btn-{{ $variant }} w-100"
                                    data-confirm="{{ $label }} appointment {{ $appointment->reference }} for {{ $appointment->name }}?"
                                    data-confirm-title="{{ $label }} appointment?" data-confirm-button="{{ $label }}"
                                    data-confirm-variant="{{ $needsReason ? 'danger' : 'primary' }}"
                                    data-confirm-reason="admin_notes" @if ($needsReason) data-confirm-reason-required data-confirm-reason-label="Reason (shown to customer)" @else data-confirm-reason-label="Note to customer (optional)" @endif>
                                {{ $label }}
                            </button>
                        </form>
                    @empty
                        <p class="text-muted small mb-0">This appointment is {{ strtolower($s->label()) }}. No further actions.</p>
                    @endforelse
                    <a href="mailto:{{ $appointment->email }}?subject={{ rawurlencode('Your appointment ' . $appointment->reference) }}" class="btn btn-light w-100"><i class="bi bi-envelope me-1"></i>Email customer</a>
                </div>
            </div>
        </div>
    </div>
@endsection
