@extends('layouts.admin')

@section('title', "Flight {$flight->flight_number}")
@section('breadcrumbs')
    <li class="breadcrumb-item"><a href="{{ route('admin.flights.index') }}">Flights</a></li>
    <li class="breadcrumb-item active" aria-current="page">{{ $flight->flight_number }}</li>
@endsection

@section('content')
    <x-page-header subtitle="{{ $flight->airline->name }} · {{ $flight->origin->city }} to {{ $flight->destination->city }}">
        <form method="POST" action="{{ route('admin.flights.toggle', $flight) }}">@csrf @method('PATCH')
            <button class="btn btn-light"><i class="bi bi-{{ $flight->is_active ? 'pause-circle' : 'play-circle' }} me-1"></i>{{ $flight->is_active ? 'Deactivate' : 'Activate' }}</button>
        </form>
        <a href="{{ route('admin.flights.edit', $flight) }}" class="btn btn-light"><i class="bi bi-pencil me-1"></i>Edit</a>
        <a href="{{ route('admin.schedules.create', ['flight' => $flight->id]) }}" class="btn btn-primary"><i class="bi bi-calendar-plus me-1"></i>Add schedules</a>
    </x-page-header>

    @unless ($flight->is_active)
        <div class="alert alert-warning"><i class="bi bi-pause-circle"></i><div>This flight is <strong>inactive</strong> and hidden from customer search. Existing bookings are unaffected.</div></div>
    @endunless

    <div class="row g-4">
        <div class="col-xl-4 d-grid gap-4 align-content-start">
            <div class="card">
                <div class="card-body">
                    <div class="d-flex align-items-center gap-3 mb-3">
                        <x-airline-mark :airline="$flight->airline" size="lg" />
                        <div><div class="h4 mb-0">{{ $flight->flight_number }}</div><div class="text-muted small">{{ $flight->airline->name }}</div></div>
                        <span class="badge-soft badge-soft-{{ $flight->is_active ? 'success' : 'secondary' }} ms-auto">{{ $flight->is_active ? 'Active' : 'Inactive' }}</span>
                    </div>
                    <dl class="kv">
                        <dt>Route</dt><dd>{{ $flight->origin->code }} → {{ $flight->destination->code }}</dd>
                        <dt>From</dt><dd class="fw-normal">{{ $flight->origin->name }}</dd>
                        <dt>To</dt><dd class="fw-normal">{{ $flight->destination->name }}</dd>
                        <dt>Departs</dt><dd>{{ substr($flight->departure_time, 0, 5) }}</dd>
                        <dt>Duration</dt><dd>{{ $flight->durationLabel() }} · {{ $flight->stopsLabel() }}</dd>
                        <dt>Baggage</dt><dd class="fw-normal">{{ $flight->baggage_allowance ?: '—' }}</dd>
                    </dl>
                </div>
            </div>
            <div class="card">
                <div class="card-header"><h2 class="card-title">Fares &amp; capacity</h2></div>
                <ul class="list-group list-group-flush">
                    @foreach ($flight->fares as $fare)
                        <li class="list-group-item d-flex justify-content-between"><span>{{ $fare->travel_class->label() }}<span class="d-block small text-muted">{{ $fare->seats }} seats</span></span><strong class="tabular">@money($fare->price)</strong></li>
                    @endforeach
                </ul>
            </div>
            <div class="row g-3">
                <div class="col-6"><x-stat-card icon="calendar3" label="Upcoming" :value="$stats['upcoming']" tone="info" /></div>
                <div class="col-6"><x-stat-card icon="ticket-perforated" label="Bookings" :value="$stats['bookings']" tone="violet" /></div>
            </div>
        </div>

        <div class="col-xl-8">
            <div class="card card-table">
                <div class="card-header">
                    <h2 class="card-title">Next departures</h2>
                    <a href="{{ route('admin.schedules.index', ['flight' => $flight->id]) }}" class="small fw-semibold">All schedules</a>
                </div>
                @if ($schedules->isEmpty())
                    <x-empty-state icon="calendar-plus" title="No upcoming departures">
                        <p>Customers can only book this flight once it has schedules.</p>
                        <a href="{{ route('admin.schedules.create', ['flight' => $flight->id]) }}" class="btn btn-primary btn-sm">Add schedules</a>
                    </x-empty-state>
                @else
                    <div class="table-responsive">
                        <table class="table table-modern table-stack">
                            <thead><tr><th>Date</th><th>Departs</th><th>Arrives</th><th>Status</th><th>Seats booked</th><th></th></tr></thead>
                            <tbody>
                                @foreach ($schedules as $s)
                                    <tr>
                                        <td data-label="Date" class="cell-title">{{ $s->departs_at->format('D, M j') }}</td>
                                        <td data-label="Departs" class="tabular">{{ $s->departs_at->format('H:i') }}</td>
                                        <td data-label="Arrives" class="tabular">{{ $s->arrives_at->format('H:i') }}</td>
                                        <td data-label="Status"><x-badge :status="$s->status" /></td>
                                        <td data-label="Seats booked" class="occupancy">
                                            <div class="small tabular mb-1">{{ $s->occupancy['booked'] }} / {{ $s->occupancy['capacity'] }}</div>
                                            <div class="progress"><div class="progress-bar" style="width: {{ $s->occupancy['rate'] }}%"></div></div>
                                        </td>
                                        <td class="td-actions text-end"><a href="{{ route('admin.schedules.edit', $s) }}" class="btn btn-light btn-sm">Manage</a></td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </div>
    </div>
@endsection
