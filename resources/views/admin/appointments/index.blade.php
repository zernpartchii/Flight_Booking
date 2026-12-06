@extends('layouts.admin')

@section('title', 'Appointment Management')
@section('breadcrumbs')<li class="breadcrumb-item active" aria-current="page">Appointments</li>@endsection

@section('content')
    <x-page-header subtitle="Consultations customers booked with your travel team. These are not flight reservations.">
        <div class="btn-group" role="group" aria-label="View">
            <a href="{{ route('admin.appointments.index') }}" class="btn btn-primary"><i class="bi bi-table me-1"></i>Table</a>
            <a href="{{ route('admin.appointments.calendar') }}" class="btn btn-light"><i class="bi bi-calendar3 me-1"></i>Calendar</a>
        </div>
        <a href="{{ route('admin.slots.index') }}" class="btn btn-light"><i class="bi bi-clock me-1"></i>Manage slots</a>
    </x-page-header>

    <div class="card card-table">
        <div class="card-header">
            <ul class="nav nav-tabs-modern border-0">
                @foreach (['upcoming' => 'Upcoming', 'past' => 'Past'] as $k => $l)
                    <li class="nav-item"><a class="nav-link {{ $when === $k && ! request('date') ? 'active' : '' }}" href="{{ route('admin.appointments.index', array_merge(request()->only('status', 'q'), ['when' => $k])) }}">{{ $l }}</a></li>
                @endforeach
            </ul>
            <form class="filter-bar" method="GET" role="search" aria-label="Filter appointments">
                <input type="hidden" name="when" value="{{ $when }}">
                <div class="input-icon"><i class="bi bi-search"></i><input type="search" name="q" class="form-control" placeholder="Reference, name, email" value="{{ request('q') }}" aria-label="Search"></div>
                <select name="status" class="form-select" aria-label="Status">
                    <option value="">Any status</option>
                    @foreach (\App\Enums\AppointmentStatus::options() as $v => $l)<option value="{{ $v }}" @selected(request('status') === $v)>{{ $l }}</option>@endforeach
                </select>
                <input type="date" name="date" class="form-control" value="{{ request('date') }}" aria-label="Date">
                <div class="fb-actions">
                    <button class="btn btn-primary btn-sm">Filter</button>
                    @if (request()->hasAny(['q', 'status', 'date']))<a href="{{ route('admin.appointments.index') }}" class="btn btn-light btn-sm">Reset</a>@endif
                </div>
            </form>
        </div>

        @if ($appointments->isEmpty())
            <x-empty-state icon="calendar-event" title="No appointments found">
                <p>Appointment requests from the website appear here.</p>
            </x-empty-state>
        @else
            <div class="table-responsive">
                <table class="table table-modern table-stack">
                    <thead><tr><th>Date &amp; time</th><th>Reference</th><th>Customer</th><th>Trip</th><th>Pax</th><th>Status</th><th class="text-end"></th></tr></thead>
                    <tbody>
                        @foreach ($appointments as $a)
                            <tr>
                                <td data-label="Date" class="cell-title">{{ $a->slot->date->format('D, M j') }}<div class="cell-sub">{{ $a->slot->timeLabel() }}</div></td>
                                <td data-label="Reference"><a href="{{ route('admin.appointments.show', $a) }}" class="ref-code">{{ $a->reference }}</a></td>
                                <td data-label="Customer"><span class="cell-title">{{ $a->name }}</span><div class="cell-sub">{{ $a->email }} · {{ $a->phone }}</div></td>
                                <td data-label="Trip">{{ $a->origin }} → {{ $a->destination }}<div class="cell-sub">{{ $a->travel_date ? 'Travel ' . $a->travel_date->format('M j') : 'Flexible dates' }}</div></td>
                                <td data-label="Passengers">{{ $a->passengers }}</td>
                                <td data-label="Status"><x-badge :status="$a->status" /></td>
                                <td class="td-actions text-end">
                                    @if ($a->status === \App\Enums\AppointmentStatus::Pending)
                                        <form method="POST" action="{{ route('admin.appointments.status', $a) }}" class="d-inline">@csrf @method('PATCH')
                                            <input type="hidden" name="status" value="approved">
                                            <button class="btn btn-success btn-sm">Approve</button>
                                        </form>
                                    @endif
                                    <a href="{{ route('admin.appointments.show', $a) }}" class="btn btn-light btn-sm">Open</a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if ($appointments->hasPages())<div class="card-footer">{{ $appointments->links() }}</div>@endif
        @endif
    </div>
@endsection
