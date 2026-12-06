@extends('layouts.admin')

@section('title', 'Appointment Calendar')
@section('breadcrumbs')
    <li class="breadcrumb-item"><a href="{{ route('admin.appointments.index') }}">Appointments</a></li>
    <li class="breadcrumb-item active" aria-current="page">Calendar</li>
@endsection

@section('content')
    <x-page-header subtitle="Appointments per day. Select a day to review them.">
        <div class="btn-group" role="group" aria-label="View">
            <a href="{{ route('admin.appointments.index') }}" class="btn btn-light"><i class="bi bi-table me-1"></i>Table</a>
            <a href="{{ route('admin.appointments.calendar') }}" class="btn btn-primary"><i class="bi bi-calendar3 me-1"></i>Calendar</a>
        </div>
        <a href="{{ route('admin.slots.index') }}" class="btn btn-light"><i class="bi bi-clock me-1"></i>Manage slots</a>
    </x-page-header>

    <div class="card">
        <div class="card-body">
            @include('admin.partials.month-calendar', [
                'month' => $month,
                'route' => 'admin.appointments.calendar',
                'dayUrl' => fn ($date) => route('admin.appointments.index', ['date' => $date]),
                'cell' => function ($date) use ($perDay) {
                    $d = $perDay[$date] ?? null;
                    if (! $d) return '';
                    $html = '';
                    if ($d['approved']) $html .= '<span class="cal-pill tone-success">' . $d['approved'] . ' approved</span>';
                    if ($d['pending']) $html .= '<span class="cal-pill tone-warning">' . $d['pending'] . ' pending</span>';
                    $other = $d['total'] - $d['approved'] - $d['pending'];
                    if ($other) $html .= '<span class="cal-pill tone-secondary">' . $other . ' other</span>';
                    return $html;
                },
            ])
            <div class="d-flex flex-wrap gap-3 small text-muted mt-3">
                <span><span class="cal-pill tone-success">&nbsp;</span> Approved</span>
                <span><span class="cal-pill tone-warning">&nbsp;</span> Awaiting approval</span>
                <span><span class="cal-pill tone-secondary">&nbsp;</span> Cancelled, rejected or completed</span>
            </div>
        </div>
    </div>
@endsection
