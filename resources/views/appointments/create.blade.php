@extends('layouts.site')

@section('title', 'Schedule a Booking Appointment')

@section('content')
    <section class="page-hero">
        <div class="container">
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="{{ route('home') }}">Home</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Appointments</li>
                </ol>
            </nav>
            <h1>Schedule a booking appointment</h1>
            <p>Meet our travel team to plan your trip and arrange your flight booking together.</p>
        </div>
    </section>

    <div class="container py-4">
        <div class="alert alert-info mb-4">
            <i class="bi bi-info-circle"></i>
            <div><strong>This is a consultation, not a flight reservation.</strong> No seats are held and no ticket is issued by booking an appointment. If you already know your flight, <a href="{{ route('flights.search') }}">book it online</a> instead.</div>
        </div>

        @if ($calendar->isEmpty())
            <div class="surface">
                <x-empty-state icon="calendar-x" title="No appointment times available right now">
                    <p>Our team hasn't opened new appointment times yet. Please check back soon or send us a message.</p>
                    <a href="{{ route('contact') }}" class="btn btn-primary">Contact us</a>
                </x-empty-state>
            </div>
        @else
            <form method="POST" action="{{ route('appointments.store') }}" class="needs-validation" novalidate data-loading="Booking appointment…">
                @csrf
                <div class="row g-4">
                    <div class="col-lg-7 d-grid gap-4 align-content-start">
                        <div class="card">
                            <div class="card-header"><h2 class="card-title"><span class="text-primary me-1">1.</span> Choose a date and time</h2></div>
                            <div class="card-body" data-slot-picker data-slots='@json($calendar)' data-selected="{{ old('appointment_slot_id') }}">
                                <div class="date-picker-strip mb-3" role="group" aria-label="Available dates">
                                    @foreach ($calendar as $date => $slots)
                                        @php
                                            $d = \Illuminate\Support\Carbon::parse($date);
                                            $open = collect($slots)->sum(fn ($s) => $s['remaining'] > 0 ? 1 : 0);
                                        @endphp
                                        <button type="button" class="date-btn {{ $open ? '' : 'is-full' }}" data-date="{{ $date }}" aria-pressed="false" aria-label="{{ $d->format('l, F j') }}, {{ $open }} times available">
                                            <span class="dow d-block">{{ $d->format('D') }}</span>
                                            <span class="day d-block">{{ $d->format('j') }}</span>
                                            <span class="mon d-block">{{ $d->format('M') }}</span>
                                            <span class="avail d-block">{{ $open ? "{$open} open" : 'Full' }}</span>
                                        </button>
                                    @endforeach
                                </div>
                                <p class="fw-semibold text-dark mb-2" data-slot-date-label aria-live="polite"></p>
                                <div class="slot-grid" data-slot-grid role="radiogroup" aria-label="Available times"></div>
                                @error('appointment_slot_id')<div class="invalid-feedback d-block mt-2">{{ $message }}</div>@enderror
                                <noscript><p class="text-danger small mt-2">Please enable JavaScript to choose a time slot.</p></noscript>
                            </div>
                        </div>

                        <div class="card">
                            <div class="card-header"><h2 class="card-title"><span class="text-primary me-1">2.</span> About your trip</h2></div>
                            <div class="card-body row g-3">
                                <div class="col-md-6">
                                    <label class="form-label required" for="apOrigin">Departure city</label>
                                    <input type="text" class="form-control @error('origin') is-invalid @enderror" id="apOrigin" name="origin" value="{{ old('origin') }}" required maxlength="100" list="apCities" placeholder="e.g. Manila">
                                    <div class="invalid-feedback">{{ $errors->first('origin') ?: 'Where will you fly from?' }}</div>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label required" for="apDest">Destination</label>
                                    <input type="text" class="form-control @error('destination') is-invalid @enderror" id="apDest" name="destination" value="{{ old('destination') }}" required maxlength="100" list="apCities" placeholder="e.g. Cebu">
                                    <div class="invalid-feedback">{{ $errors->first('destination') ?: 'Where would you like to go?' }}</div>
                                </div>
                                <datalist id="apCities">@foreach ($airports as $a)<option value="{{ $a->city }}">@endforeach</datalist>
                                <div class="col-md-6">
                                    <label class="form-label" for="apTravel">Intended travel date</label>
                                    <input type="date" class="form-control @error('travel_date') is-invalid @enderror" id="apTravel" name="travel_date" value="{{ old('travel_date') }}" min="{{ today()->toDateString() }}">
                                    <div class="invalid-feedback">{{ $errors->first('travel_date') ?: 'The travel date cannot be in the past.' }}</div>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label required" for="apPax">Number of passengers</label>
                                    <input type="number" class="form-control @error('passengers') is-invalid @enderror" id="apPax" name="passengers" value="{{ old('passengers', 1) }}" required min="1" max="50">
                                    <div class="invalid-feedback">{{ $errors->first('passengers') ?: 'Enter between 1 and 50.' }}</div>
                                </div>
                                <div class="col-12">
                                    <label class="form-label" for="apNotes">Additional notes</label>
                                    <textarea class="form-control @error('notes') is-invalid @enderror" id="apNotes" name="notes" rows="3" maxlength="1000" placeholder="Preferred airline, budget, special assistance…">{{ old('notes') }}</textarea>
                                    <div class="invalid-feedback">{{ $errors->first('notes') }}</div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-lg-5">
                        <div class="card summary-sticky">
                            <div class="card-header"><h2 class="card-title"><span class="text-primary me-1">3.</span> Your details</h2></div>
                            <div class="card-body row g-3">
                                <div class="col-12">
                                    <label class="form-label required" for="apName">Full name</label>
                                    <input type="text" class="form-control @error('name') is-invalid @enderror" id="apName" name="name" value="{{ old('name', $user?->name) }}" required maxlength="255" autocomplete="name">
                                    <div class="invalid-feedback">{{ $errors->first('name') ?: 'Enter your name.' }}</div>
                                </div>
                                <div class="col-12">
                                    <label class="form-label required" for="apEmail">Email address</label>
                                    <input type="email" class="form-control @error('email') is-invalid @enderror" id="apEmail" name="email" value="{{ old('email', $user?->email) }}" required autocomplete="email">
                                    <div class="invalid-feedback">{{ $errors->first('email') ?: 'Enter a valid email address.' }}</div>
                                </div>
                                <div class="col-12">
                                    <label class="form-label required" for="apPhone">Contact number</label>
                                    <input type="tel" class="form-control @error('phone') is-invalid @enderror" id="apPhone" name="phone" value="{{ old('phone', $user?->phone) }}" required pattern="^\+?[0-9\s\-()]{7,20}$" placeholder="+63 917 123 4567" autocomplete="tel">
                                    <div class="invalid-feedback">{{ $errors->first('phone') ?: 'Enter a valid contact number.' }}</div>
                                </div>
                                <div class="col-12">
                                    <button type="submit" class="btn btn-primary btn-lg w-100"><i class="bi bi-calendar-check me-2"></i>Request appointment</button>
                                    <p class="small text-muted mt-2 mb-0">Our team will review and approve your request. You'll get a reference to view or cancel it. @guest Already booked? <a href="{{ route('appointments.lookup') }}">Manage your appointment</a>.@endguest</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </form>
        @endif
    </div>
@endsection
