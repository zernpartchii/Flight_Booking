@extends('layouts.admin')

@section('title', 'Flight Schedules')
@section('breadcrumbs')<li class="breadcrumb-item active" aria-current="page">Schedules</li>@endsection

@section('content')
    <x-page-header subtitle="Each schedule is one dated departure that customers can book.">
        <div class="btn-group" role="group" aria-label="View">
            <a href="{{ route('admin.schedules.index') }}" class="btn btn-primary"><i class="bi bi-table me-1"></i>Table</a>
            <a href="{{ route('admin.schedules.calendar') }}" class="btn btn-light"><i class="bi bi-calendar3 me-1"></i>Calendar</a>
        </div>
        <a href="{{ route('admin.schedules.create', request()->only('flight')) }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i>Add schedules</a>
    </x-page-header>

    <div class="card card-table">
        <div class="card-header">
            <ul class="nav nav-tabs-modern border-0">
                @foreach (['upcoming' => 'Upcoming', 'past' => 'Past'] as $k => $l)
                    <li class="nav-item"><a class="nav-link {{ $when === $k && ! request('date') ? 'active' : '' }}" href="{{ route('admin.schedules.index', array_merge(request()->only('flight', 'status'), ['when' => $k])) }}">{{ $l }}</a></li>
                @endforeach
            </ul>
            <form class="filter-bar" method="GET" aria-label="Filter schedules">
                <input type="hidden" name="when" value="{{ $when }}">
                <select name="flight" class="form-select" aria-label="Flight">
                    <option value="">All flights</option>
                    @foreach ($flights as $f)<option value="{{ $f->id }}" @selected(request('flight') == $f->id)>{{ $f->flight_number }} · {{ $f->routeLabel() }}</option>@endforeach
                </select>
                <select name="status" class="form-select" aria-label="Status">
                    <option value="">Any status</option>
                    @foreach (\App\Enums\ScheduleStatus::options() as $v => $l)<option value="{{ $v }}" @selected(request('status') === $v)>{{ $l }}</option>@endforeach
                </select>
                <input type="date" name="date" class="form-control" value="{{ request('date') }}" aria-label="Date">
                <div class="fb-actions">
                    <button class="btn btn-primary btn-sm">Filter</button>
                    @if (request()->hasAny(['flight', 'status', 'date']))<a href="{{ route('admin.schedules.index') }}" class="btn btn-light btn-sm">Reset</a>@endif
                </div>
            </form>
        </div>

        @if ($schedules->isEmpty())
            <x-empty-state icon="calendar-x" title="No schedules found">
                <p>Create departures for a flight to make it bookable.</p>
                <a href="{{ route('admin.schedules.create', request()->only('flight')) }}" class="btn btn-primary btn-sm">Add schedules</a>
            </x-empty-state>
        @else
            <div class="table-responsive">
                <table class="table table-modern table-stack">
                    <thead><tr><th>Date</th><th>Flight</th><th>Route</th><th>Departs</th><th>Arrives</th><th>Status</th><th>Seats booked</th><th class="text-end">Actions</th></tr></thead>
                    <tbody>
                        @foreach ($schedules as $s)
                            <tr>
                                <td data-label="Date" class="cell-title">{{ $s->departs_at->format('D, M j, Y') }}</td>
                                <td data-label="Flight"><div class="d-flex align-items-center gap-2"><x-airline-mark :airline="$s->flight->airline" size="sm" /><a href="{{ route('admin.flights.show', $s->flight) }}">{{ $s->flight->flight_number }}</a></div></td>
                                <td data-label="Route">{{ $s->flight->routeLabel() }}</td>
                                <td data-label="Departs" class="tabular">{{ $s->departs_at->format('H:i') }}</td>
                                <td data-label="Arrives" class="tabular">{{ $s->arrives_at->format('H:i') }}@if ($s->dayOffset())<span class="day-offset">+{{ $s->dayOffset() }}</span>@endif</td>
                                <td data-label="Status"><x-badge :status="$s->status" />@if ($s->notes)<div class="cell-sub text-truncate" style="max-width:12rem" title="{{ $s->notes }}">{{ $s->notes }}</div>@endif</td>
                                <td data-label="Seats booked" class="occupancy">
                                    <div class="small tabular mb-1">{{ $s->occupancy['booked'] }} / {{ $s->occupancy['capacity'] }} <span class="text-muted">({{ $s->occupancy['rate'] }}%)</span></div>
                                    <div class="progress"><div class="progress-bar {{ $s->occupancy['rate'] >= 90 ? 'bg-danger' : '' }}" style="width: {{ $s->occupancy['rate'] }}%"></div></div>
                                </td>
                                <td class="td-actions text-end">
                                    <div class="dropdown">
                                        <button class="btn btn-light btn-sm btn-icon" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Actions"><i class="bi bi-three-dots"></i></button>
                                        <ul class="dropdown-menu dropdown-menu-end">
                                            <li><a class="dropdown-item" href="{{ route('admin.bookings.index', ['from' => $s->departs_at->toDateString(), 'to' => $s->departs_at->toDateString()]) }}"><i class="bi bi-ticket-perforated me-2"></i>Bookings that day</a></li>
                                            @if ($s->status !== \App\Enums\ScheduleStatus::Cancelled)
                                                <li><a class="dropdown-item" href="{{ route('admin.schedules.edit', $s) }}"><i class="bi bi-pencil me-2"></i>Edit / delay</a></li>
                                                <li>
                                                    <form method="POST" action="{{ route('admin.schedules.cancel', $s) }}">@csrf
                                                        <button class="dropdown-item text-danger" data-confirm="Cancel {{ $s->flight->flight_number }} on {{ $s->departs_at->format('M j') }}? All pending and confirmed bookings on this departure ({{ $s->occupancy['booked'] }} seats) will be cancelled." data-confirm-title="Cancel departure?" data-confirm-button="Cancel departure" data-confirm-reason="reason" data-confirm-reason-required data-confirm-reason-label="Reason shown to customers"><i class="bi bi-x-octagon me-2"></i>Cancel departure</button>
                                                    </form>
                                                </li>
                                            @endif
                                            <li>
                                                <form method="POST" action="{{ route('admin.schedules.destroy', $s) }}">@csrf @method('DELETE')
                                                    <button class="dropdown-item text-danger" data-confirm="Delete this departure? Departures with bookings can't be deleted; cancel them instead." data-confirm-title="Delete departure?" data-confirm-button="Delete"><i class="bi bi-trash me-2"></i>Delete</button>
                                                </form>
                                            </li>
                                        </ul>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if ($schedules->hasPages())<div class="card-footer">{{ $schedules->links() }}</div>@endif
        @endif
    </div>
@endsection
