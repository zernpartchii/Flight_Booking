@extends('layouts.admin')

@php
    $editing = $flight->exists;
    $hours = old('duration_hours', $editing ? intdiv($flight->duration_minutes, 60) : 1);
    $mins = old('duration_mins', $editing ? $flight->duration_minutes % 60 : 30);
@endphp

@section('title', $editing ? "Edit {$flight->flight_number}" : 'Add Flight')
@section('breadcrumbs')
    <li class="breadcrumb-item"><a href="{{ route('admin.flights.index') }}">Flights</a></li>
    <li class="breadcrumb-item active" aria-current="page">{{ $editing ? 'Edit' : 'Add' }}</li>
@endsection

@section('content')
    @if ($airlines->isEmpty() || $airports->count() < 2)
        <div class="card">
            <x-empty-state icon="exclamation-circle" title="Set up airlines and airports first">
                <p>A flight needs an airline and two active airports.</p>
                <a href="{{ route('admin.airlines.index') }}" class="btn btn-primary btn-sm">Manage airlines</a>
                <a href="{{ route('admin.airports.index') }}" class="btn btn-light btn-sm">Manage airports</a>
            </x-empty-state>
        </div>
    @else
        <form method="POST" action="{{ $editing ? route('admin.flights.update', $flight) : route('admin.flights.store') }}" class="needs-validation" novalidate data-loading="Saving…">
            @csrf
            @if ($editing) @method('PUT') @endif

            @if ($errors->any())
                <div class="alert alert-danger"><i class="bi bi-exclamation-triangle"></i><div><strong>Please fix the highlighted fields.</strong>@if ($errors->has('fares')) {{ $errors->first('fares') }}@endif</div></div>
            @endif

            <div class="row g-4">
                <div class="col-xl-7 d-grid gap-4 align-content-start">
                    <div class="card">
                        <div class="card-header"><h2 class="card-title">Flight details</h2></div>
                        <div class="card-body row g-3">
                            <div class="col-md-6">
                                <label class="form-label required" for="airline_id">Airline</label>
                                <select class="form-select @error('airline_id') is-invalid @enderror" id="airline_id" name="airline_id" required>
                                    <option value="">Select airline</option>
                                    @foreach ($airlines as $a)
                                        <option value="{{ $a->airline_id }}" @selected(old('airline_id', $flight->airline_id) == $a->airline_id)>{{ $a->name }} ({{ $a->code }}){{ $a->is_active ? '' : ' (inactive)' }}</option>
                                    @endforeach
                                </select>
                                <div class="invalid-feedback">{{ $errors->first('airline_id') ?: 'Choose an airline.' }}</div>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label required" for="flight_number">Flight number</label>
                                <input type="text" class="form-control text-uppercase @error('flight_number') is-invalid @enderror" id="flight_number" name="flight_number" value="{{ old('flight_number', $flight->flight_number) }}" required maxlength="6" pattern="^[A-Za-z0-9]{2}[0-9]{1,4}$" placeholder="XA101">
                                <div class="invalid-feedback">{{ $errors->first('flight_number') ?: 'Airline code followed by up to 4 digits, e.g. XA101.' }}</div>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label required" for="origin_airport_id">Departure airport</label>
                                <select class="form-select @error('origin_airport_id') is-invalid @enderror" id="origin_airport_id" name="origin_airport_id" required>
                                    <option value="">Select airport</option>
                                    @foreach ($airports as $a)<option value="{{ $a->id }}" @selected(old('origin_airport_id', $flight->origin_airport_id) == $a->id)>{{ $a->city }} ({{ $a->code }})</option>@endforeach
                                </select>
                                <div class="invalid-feedback">{{ $errors->first('origin_airport_id') ?: 'Choose the departure airport.' }}</div>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label required" for="destination_airport_id">Arrival airport</label>
                                <select class="form-select @error('destination_airport_id') is-invalid @enderror" id="destination_airport_id" name="destination_airport_id" required>
                                    <option value="">Select airport</option>
                                    @foreach ($airports as $a)<option value="{{ $a->id }}" @selected(old('destination_airport_id', $flight->destination_airport_id) == $a->id)>{{ $a->city }} ({{ $a->code }})</option>@endforeach
                                </select>
                                <div class="invalid-feedback">{{ $errors->first('destination_airport_id') ?: 'Choose the arrival airport.' }}</div>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label required" for="departure_time">Departure time</label>
                                <input type="time" class="form-control @error('departure_time') is-invalid @enderror" id="departure_time" name="departure_time" value="{{ old('departure_time', $flight->departure_time ? substr($flight->departure_time, 0, 5) : '') }}" required>
                                <div class="form-text">Default time for new schedules.</div>
                                <div class="invalid-feedback">{{ $errors->first('departure_time') ?: 'Enter the departure time.' }}</div>
                            </div>
                            <div class="col-md-4">
                                <span class="form-label d-block required">Duration</span>
                                <div class="input-group">
                                    <input type="number" class="form-control @error('duration_hours') is-invalid @enderror" name="duration_hours" value="{{ $hours }}" min="0" max="20" required aria-label="Hours">
                                    <span class="input-group-text">h</span>
                                    <input type="number" class="form-control" name="duration_mins" value="{{ $mins }}" min="0" max="59" required aria-label="Minutes">
                                    <span class="input-group-text">m</span>
                                </div>
                                @error('duration_hours')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-4">
                                <label class="form-label required" for="stops">Stops</label>
                                <select class="form-select" id="stops" name="stops">
                                    @foreach ([0 => 'Non-stop', 1 => '1 stop', 2 => '2 stops', 3 => '3 stops'] as $v => $l)<option value="{{ $v }}" @selected((int) old('stops', $flight->stops) === $v)>{{ $l }}</option>@endforeach
                                </select>
                            </div>
                            <div class="col-12">
                                <label class="form-label" for="baggage_allowance">Baggage allowance</label>
                                <input type="text" class="form-control @error('baggage_allowance') is-invalid @enderror" id="baggage_allowance" name="baggage_allowance" value="{{ old('baggage_allowance', $flight->baggage_allowance) }}" maxlength="255" placeholder="7 kg cabin + 20 kg checked">
                            </div>
                            <div class="col-12">
                                <div class="form-check form-switch">
                                    <input type="hidden" name="is_active" value="0">
                                    <input class="form-check-input" type="checkbox" role="switch" id="is_active" name="is_active" value="1" @checked(old('is_active', $flight->is_active))>
                                    <label class="form-check-label" for="is_active">Active: shown in customer search when scheduled</label>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-xl-5">
                    <div class="card">
                        <div class="card-header"><h2 class="card-title">Travel classes, fares &amp; seats</h2></div>
                        <div class="card-body">
                            <p class="small text-muted">Fare is per adult, per flight, before taxes and fees. Seats are the capacity of each class on every departure.</p>
                            <div class="class-fare-row small-caps pt-0"><span>Class</span><span>Fare ({{ config('booking.currency_symbol') }})</span><span>Seats</span></div>
                            @foreach (\App\Enums\TravelClass::cases() as $c)
                                @php
                                    $fare = $editing ? $flight->fareFor($c) : null;
                                    $enabled = old("fares.{$c->value}.enabled", $fare ? 1 : (! $editing && $c === \App\Enums\TravelClass::Economy ? 1 : 0));
                                @endphp
                                <div class="class-fare-row">
                                    <div class="form-check mb-0">
                                        <input type="hidden" name="fares[{{ $c->value }}][enabled]" value="0">
                                        <input class="form-check-input" type="checkbox" id="fare_{{ $c->value }}" name="fares[{{ $c->value }}][enabled]" value="1" data-fare-toggle @checked($enabled)>
                                        <label class="form-check-label fw-semibold" for="fare_{{ $c->value }}">{{ $c->label() }}</label>
                                    </div>
                                    <div>
                                        <input type="number" class="form-control form-control-sm @error("fares.{$c->value}.price") is-invalid @enderror" name="fares[{{ $c->value }}][price]" value="{{ old("fares.{$c->value}.price", $fare?->price) }}" min="1" step="0.01" aria-label="{{ $c->label() }} fare">
                                        @error("fares.{$c->value}.price")<div class="invalid-feedback">{{ $message }}</div>@enderror
                                    </div>
                                    <div>
                                        <input type="number" class="form-control form-control-sm @error("fares.{$c->value}.seats") is-invalid @enderror" name="fares[{{ $c->value }}][seats]" value="{{ old("fares.{$c->value}.seats", $fare?->seats) }}" min="1" max="1000" aria-label="{{ $c->label() }} seats">
                                        @error("fares.{$c->value}.seats")<div class="invalid-feedback">{{ $message }}</div>@enderror
                                    </div>
                                </div>
                            @endforeach
                            @error('fares')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                        </div>
                    </div>
                    @if ($editing)
                        <div class="alert alert-info small mt-3"><i class="bi bi-info-circle"></i><div>Changing the duration updates arrival times of upcoming departures. Changing the departure time only affects schedules you create from now on. Seats can't be reduced below what's already booked.</div></div>
                    @endif
                </div>
            </div>

            <div class="d-flex justify-content-end gap-2 mt-4">
                <a href="{{ $editing ? route('admin.flights.show', $flight) : route('admin.flights.index') }}" class="btn btn-light">Cancel</a>
                <button class="btn btn-primary">{{ $editing ? 'Save changes' : 'Create flight' }}</button>
            </div>
        </form>
    @endif
@endsection
