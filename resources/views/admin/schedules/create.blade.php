@extends('layouts.admin')

@section('title', 'Add Schedules')
@section('breadcrumbs')
    <li class="breadcrumb-item"><a href="{{ route('admin.schedules.index') }}">Schedules</a></li>
    <li class="breadcrumb-item active" aria-current="page">Add</li>
@endsection

@section('content')
    @if ($flights->isEmpty())
        <div class="card">
            <x-empty-state icon="airplane" title="No active flights">
                <p>Create or activate a flight before scheduling departures.</p>
                <a href="{{ route('admin.flights.create') }}" class="btn btn-primary btn-sm">Add flight</a>
            </x-empty-state>
        </div>
    @else
        <div class="row justify-content-center">
            <div class="col-xl-8">
                <form method="POST" action="{{ route('admin.schedules.store') }}" class="card needs-validation" novalidate data-loading="Creating departures…">
                    @csrf
                    <div class="card-header"><h2 class="card-title">Create departures</h2></div>
                    <div class="card-body row g-3">
                        <div class="col-12">
                            <label class="form-label required" for="flight_id">Flight</label>
                            <select class="form-select @error('flight_id') is-invalid @enderror" id="flight_id" name="flight_id" required>
                                <option value="">Select flight</option>
                                @foreach ($flights as $f)
                                    <option value="{{ $f->id }}" @selected(old('flight_id', $selected) == $f->id)>{{ $f->flight_number }} · {{ $f->origin->city }} → {{ $f->destination->city }} · departs {{ substr($f->departure_time, 0, 5) }} ({{ $f->durationLabel() }})</option>
                                @endforeach
                            </select>
                            <div class="invalid-feedback">{{ $errors->first('flight_id') ?: 'Choose a flight.' }}</div>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label required" for="start_date">First date</label>
                            <input type="date" class="form-control @error('start_date') is-invalid @enderror" id="start_date" name="start_date" value="{{ old('start_date', today()->addDay()->toDateString()) }}" min="{{ today()->toDateString() }}" required>
                            <div class="invalid-feedback">{{ $errors->first('start_date') ?: 'Choose a start date (today or later).' }}</div>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label required" for="end_date">Last date</label>
                            <input type="date" class="form-control @error('end_date') is-invalid @enderror" id="end_date" name="end_date" value="{{ old('end_date', today()->addDays(30)->toDateString()) }}" min="{{ today()->toDateString() }}" max="{{ now()->addYear()->toDateString() }}" required>
                            <div class="form-text">Same as first date for a single departure.</div>
                            <div class="invalid-feedback">{{ $errors->first('end_date') ?: 'Choose an end date on or after the first date.' }}</div>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label" for="departure_time">Departure time</label>
                            <input type="time" class="form-control @error('departure_time') is-invalid @enderror" id="departure_time" name="departure_time" value="{{ old('departure_time') }}">
                            <div class="form-text">Leave empty to use the flight's default.</div>
                        </div>
                        <div class="col-12">
                            <span class="form-label d-block">Repeat on</span>
                            <div class="d-flex flex-wrap gap-2">
                                @foreach ([1 => 'Mon', 2 => 'Tue', 3 => 'Wed', 4 => 'Thu', 5 => 'Fri', 6 => 'Sat', 7 => 'Sun'] as $n => $l)
                                    <input type="checkbox" class="btn-check" name="weekdays[]" id="wd{{ $n }}" value="{{ $n }}" autocomplete="off" @checked(in_array($n, old('weekdays', [])))>
                                    <label class="btn btn-outline-primary btn-sm" for="wd{{ $n }}">{{ $l }}</label>
                                @endforeach
                            </div>
                            <div class="form-text">Leave all unselected to create a departure every day in the range.</div>
                        </div>
                        <div class="col-12">
                            <div class="alert alert-info small mb-0"><i class="bi bi-shield-check"></i><div>Days on which this flight already operates are skipped automatically, so a flight is never scheduled twice on the same day. Arrival times are calculated from the flight's duration.</div></div>
                        </div>
                    </div>
                    <div class="card-footer bg-white d-flex justify-content-end gap-2 py-3">
                        <a href="{{ route('admin.schedules.index') }}" class="btn btn-light">Cancel</a>
                        <button class="btn btn-primary">Create departures</button>
                    </div>
                </form>
            </div>
        </div>
    @endif
@endsection
