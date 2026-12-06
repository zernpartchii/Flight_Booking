@extends('layouts.admin')

@section('title', 'Flight Management')
@section('breadcrumbs')<li class="breadcrumb-item active" aria-current="page">Flights</li>@endsection

@section('content')
    <x-page-header subtitle="Flights are routes with a flight number, timing, fares and seat capacity. Add schedules to make them bookable.">
        <a href="{{ route('admin.flights.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i>Add flight</a>
    </x-page-header>

    <div class="card card-table">
        <div class="card-header">
            <form class="filter-bar w-100" method="GET" role="search" aria-label="Filter flights">
                <div class="input-icon"><i class="bi bi-search"></i><input type="search" name="q" class="form-control" placeholder="Flight number" value="{{ request('q') }}" aria-label="Flight number"></div>
                <select name="airline" class="form-select" aria-label="Airline">
                    <option value="">All airlines</option>
                    @foreach ($airlines as $a)<option value="{{ $a->airline_id }}" @selected(request('airline') == $a->airline_id)>{{ $a->name }}</option>@endforeach
                </select>
                <select name="origin" class="form-select" aria-label="From">
                    <option value="">Any origin</option>
                    @foreach ($airports as $a)<option value="{{ $a->id }}" @selected(request('origin') == $a->id)>{{ $a->city }} ({{ $a->code }})</option>@endforeach
                </select>
                <select name="destination" class="form-select" aria-label="To">
                    <option value="">Any destination</option>
                    @foreach ($airports as $a)<option value="{{ $a->id }}" @selected(request('destination') == $a->id)>{{ $a->city }} ({{ $a->code }})</option>@endforeach
                </select>
                <select name="status" class="form-select" aria-label="Status">
                    <option value="">Any status</option>
                    <option value="active" @selected(request('status') === 'active')>Active</option>
                    <option value="inactive" @selected(request('status') === 'inactive')>Inactive</option>
                </select>
                <div class="fb-actions">
                    <button class="btn btn-primary btn-sm">Filter</button>
                    @if (request()->hasAny(['q', 'airline', 'origin', 'destination', 'status']))<a href="{{ route('admin.flights.index') }}" class="btn btn-light btn-sm">Reset</a>@endif
                </div>
            </form>
        </div>

        @if ($flights->isEmpty())
            <x-empty-state icon="airplane" title="No flights found">
                <p>{{ request()->hasAny(['q', 'airline', 'origin', 'destination', 'status']) ? 'Try different filters.' : 'Create your first flight to start taking bookings.' }}</p>
                <a href="{{ route('admin.flights.create') }}" class="btn btn-primary btn-sm">Add flight</a>
            </x-empty-state>
        @else
            <div class="table-responsive">
                <table class="table table-modern table-stack">
                    <thead><tr><th>Flight</th><th>Route</th><th>Departs</th><th>Duration</th><th>Classes &amp; fares</th><th>Upcoming</th><th>Status</th><th class="text-end">Actions</th></tr></thead>
                    <tbody>
                        @foreach ($flights as $f)
                            <tr>
                                <td data-label="Flight">
                                    <div class="d-flex align-items-center gap-2">
                                        <x-airline-mark :airline="$f->airline" size="sm" />
                                        <div><a href="{{ route('admin.flights.show', $f) }}" class="cell-title">{{ $f->flight_number }}</a><div class="cell-sub">{{ $f->airline->name }}</div></div>
                                    </div>
                                </td>
                                <td data-label="Route"><span class="cell-title">{{ $f->routeLabel() }}</span><div class="cell-sub">{{ $f->origin->city }} – {{ $f->destination->city }}</div></td>
                                <td data-label="Departs" class="tabular">{{ substr($f->departure_time, 0, 5) }}</td>
                                <td data-label="Duration">{{ $f->durationLabel() }}<div class="cell-sub">{{ $f->stopsLabel() }}</div></td>
                                <td data-label="Classes">
                                    @foreach ($f->fares->sortBy(fn ($x) => array_search($x->travel_class->value, \App\Enums\TravelClass::values())) as $fare)
                                        <div class="small"><span class="text-muted">{{ $fare->travel_class->label() }}:</span> <span class="tabular">@money($fare->price, false)</span> <span class="text-muted">· {{ $fare->seats }} seats</span></div>
                                    @endforeach
                                </td>
                                <td data-label="Upcoming"><a href="{{ route('admin.schedules.index', ['flight' => $f->id]) }}">{{ $f->upcoming_count }} {{ \Illuminate\Support\Str::plural('departure', $f->upcoming_count) }}</a></td>
                                <td data-label="Status"><span class="badge-soft badge-soft-{{ $f->is_active ? 'success' : 'secondary' }}">{{ $f->is_active ? 'Active' : 'Inactive' }}</span></td>
                                <td class="td-actions text-end">
                                    <div class="dropdown">
                                        <button class="btn btn-light btn-sm btn-icon" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Actions for {{ $f->flight_number }}"><i class="bi bi-three-dots"></i></button>
                                        <ul class="dropdown-menu dropdown-menu-end">
                                            <li><a class="dropdown-item" href="{{ route('admin.flights.show', $f) }}"><i class="bi bi-eye me-2"></i>View</a></li>
                                            <li><a class="dropdown-item" href="{{ route('admin.flights.edit', $f) }}"><i class="bi bi-pencil me-2"></i>Edit</a></li>
                                            <li><a class="dropdown-item" href="{{ route('admin.schedules.create', ['flight' => $f->id]) }}"><i class="bi bi-calendar-plus me-2"></i>Add schedules</a></li>
                                            <li>
                                                <form method="POST" action="{{ route('admin.flights.toggle', $f) }}">@csrf @method('PATCH')
                                                    <button class="dropdown-item"><i class="bi bi-{{ $f->is_active ? 'pause-circle' : 'play-circle' }} me-2"></i>{{ $f->is_active ? 'Deactivate' : 'Activate' }}</button>
                                                </form>
                                            </li>
                                            <li><hr class="dropdown-divider"></li>
                                            <li>
                                                <form method="POST" action="{{ route('admin.flights.destroy', $f) }}">@csrf @method('DELETE')
                                                    <button class="dropdown-item text-danger" data-confirm="Delete flight {{ $f->flight_number }} and all of its schedules? Flights with bookings cannot be deleted." data-confirm-title="Delete flight?" data-confirm-button="Delete"><i class="bi bi-trash me-2"></i>Delete</button>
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
            @if ($flights->hasPages())<div class="card-footer">{{ $flights->links() }}</div>@endif
        @endif
    </div>
@endsection
