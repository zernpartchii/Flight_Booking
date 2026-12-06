@extends('layouts.site')

@section('title', "Appointment {$appointment->reference}")

@php
    use App\Enums\AppointmentStatus;
    $s = $appointment->status;
    [$tone, $icon, $title, $text] = match ($s) {
        AppointmentStatus::Pending => ['warning', 'hourglass-split', 'Request received: awaiting approval', 'Our team will review your request and confirm the time. Keep your reference handy.'],
        AppointmentStatus::Approved => ['success', 'check-circle', 'Your appointment is approved', 'We look forward to seeing you. Please arrive a few minutes early.'],
        AppointmentStatus::Rejected => ['danger', 'x-octagon', 'We could not accommodate this request', 'Please choose another time or contact us.'],
        AppointmentStatus::Cancelled => ['secondary', 'x-circle', 'This appointment is cancelled', 'You can book a new appointment at any time.'],
        AppointmentStatus::Completed => ['info', 'flag', 'Appointment completed', 'Thank you for visiting us.'],
    };
@endphp

@section('content')
    <section class="page-hero">
        <div class="container">
            <nav aria-label="breadcrumb"><ol class="breadcrumb"><li class="breadcrumb-item"><a href="{{ route('appointments.create') }}">Appointments</a></li><li class="breadcrumb-item active" aria-current="page">{{ $appointment->reference }}</li></ol></nav>
            <h1>Appointment <span class="ref-code">{{ $appointment->reference }}</span></h1>
            <p>Booking consultation · requested {{ $appointment->created_at->format('F j, Y') }}</p>
        </div>
    </section>

    <div class="container py-4" style="max-width: 920px;">
        <div class="alert alert-{{ $tone === 'secondary' ? 'warning' : $tone }} mb-4" role="status">
            <i class="bi bi-{{ $icon }}"></i>
            <div><strong class="d-block">{{ $title }}</strong>{{ $text }}@if ($appointment->admin_notes && ! $s->isOpen())<br><span class="small">Note from our team: {{ $appointment->admin_notes }}</span>@endif</div>
        </div>

        <div class="card">
            <div class="card-body p-4">
                <div class="d-flex flex-wrap justify-content-between gap-3 mb-4">
                    <div class="d-flex align-items-center gap-3">
                        <span class="trip-date tone-violet">
                            <span class="m d-block">{{ $appointment->slot->date->format('M') }}</span>
                            <span class="d d-block">{{ $appointment->slot->date->format('j') }}</span>
                            <span class="m d-block" style="font-size:.65rem">{{ $appointment->slot->date->format('D') }}</span>
                        </span>
                        <div>
                            <div class="fw-bold text-dark fs-5">{{ $appointment->slot->date->format('l, F j, Y') }}</div>
                            <div class="text-muted"><i class="bi bi-clock me-1"></i>{{ $appointment->slot->timeLabel() }}</div>
                        </div>
                    </div>
                    <div><x-badge :status="$s" /></div>
                </div>
                <dl class="kv">
                    <dt>Reference</dt><dd class="ref-code">{{ $appointment->reference }}</dd>
                    <dt>Name</dt><dd>{{ $appointment->name }}</dd>
                    <dt>Email</dt><dd>{{ $appointment->email }}</dd>
                    <dt>Contact number</dt><dd>{{ $appointment->phone }}</dd>
                    <dt>Trip</dt><dd>{{ $appointment->origin }} → {{ $appointment->destination }}</dd>
                    <dt>Intended travel date</dt><dd>{{ $appointment->travel_date?->format('F j, Y') ?? 'Flexible' }}</dd>
                    <dt>Passengers</dt><dd>{{ $appointment->passengers }}</dd>
                    @if ($appointment->notes)<dt>Notes</dt><dd class="fw-normal">{{ $appointment->notes }}</dd>@endif
                    @if ($appointment->admin_notes && $s->isOpen())<dt>Message from our team</dt><dd class="fw-normal">{{ $appointment->admin_notes }}</dd>@endif
                </dl>
                <p class="small text-muted mt-4 mb-0"><i class="bi bi-geo-alt me-1"></i>{{ config('booking.company.address') }} · {{ config('booking.company.phone') }}</p>
            </div>
            <div class="card-body border-top d-flex flex-wrap gap-2 no-print">
                <button type="button" class="btn btn-light" onclick="window.print()"><i class="bi bi-printer me-2"></i>Print</button>
                @if ($appointment->customerCanCancel())
                    <form method="POST" action="{{ route('appointments.cancel', $appointment) }}">
                        @csrf
                        <button type="submit" class="btn btn-outline-danger" data-confirm="Cancel your appointment on {{ $appointment->slot->date->format('M j') }} at {{ $appointment->slot->timeLabel() }}? The time will be released to other customers." data-confirm-title="Cancel appointment?" data-confirm-button="Yes, cancel it">
                            <i class="bi bi-x-circle me-2"></i>Cancel appointment
                        </button>
                    </form>
                @endif
                <a href="{{ route('appointments.create') }}" class="btn btn-outline-primary ms-auto">Book another appointment</a>
            </div>
        </div>
    </div>
@endsection
