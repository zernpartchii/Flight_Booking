@extends('layouts.site')

@section('title', 'My Account')

@section('content')
    <section class="page-hero">
        <div class="container d-flex flex-wrap justify-content-between align-items-end gap-3">
            <div>
                <h1>Hello, {{ \Illuminate\Support\Str::words($user->name, 1, '') }}</h1>
                <p>Manage your trips, payments and appointments.</p>
            </div>
            <a href="{{ route('flights.search') }}" class="btn btn-accent"><i class="bi bi-search me-2"></i>Book a flight</a>
        </div>
    </section>

    <div class="container py-4">
        <div class="row g-4">
            <div class="col-lg-3">@include('account._nav')</div>
            <div class="col-lg-9 d-grid gap-4 align-content-start">
                <div class="row g-3">
                    <div class="col-sm-4"><x-stat-card icon="airplane" label="Upcoming trips" :value="$stats['upcoming']" tone="primary" :href="route('bookings.index')" /></div>
                    <div class="col-sm-4"><x-stat-card icon="wallet2" label="Awaiting payment" :value="$stats['awaiting_payment']" tone="warning" :href="route('bookings.index')" /></div>
                    <div class="col-sm-4"><x-stat-card icon="flag" label="Completed trips" :value="$stats['completed']" tone="success" :href="route('bookings.index', ['tab' => 'past'])" /></div>
                </div>

                <section aria-labelledby="upTitle">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <h2 class="h5 mb-0" id="upTitle">Upcoming trips</h2>
                        <a href="{{ route('bookings.index') }}" class="small fw-semibold">View all</a>
                    </div>
                    @forelse ($upcoming as $b)
                        @include('bookings._trip-card', ['booking' => $b])
                    @empty
                        <div class="surface">
                            <x-empty-state icon="airplane" title="No upcoming trips">
                                <p>Find a flight and your booking will show up here.</p>
                                <a href="{{ route('flights.search') }}" class="btn btn-primary">Search flights</a>
                            </x-empty-state>
                        </div>
                    @endforelse
                </section>

                <section id="appointments" aria-labelledby="apTitle">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <h2 class="h5 mb-0" id="apTitle">Upcoming appointments</h2>
                        <a href="{{ route('appointments.create') }}" class="small fw-semibold">Book an appointment</a>
                    </div>
                    @forelse ($appointments as $a)
                        <a href="{{ route('appointments.show', $a) }}" class="trip-card mb-3">
                            <span class="trip-date tone-violet">
                                <span class="m d-block">{{ $a->slot->date->format('M') }}</span>
                                <span class="d d-block">{{ $a->slot->date->format('j') }}</span>
                                <span class="m d-block" style="font-size:.65rem">{{ $a->slot->date->format('D') }}</span>
                            </span>
                            <span class="flex-grow-1 min-w-0">
                                <span class="d-flex flex-wrap align-items-center gap-2 mb-1"><strong class="text-dark">Travel consultation</strong><x-badge :status="$a->status" /></span>
                                <span class="small text-muted d-block text-truncate"><span class="ref-code text-dark">{{ $a->reference }}</span> · {{ $a->slot->timeLabel() }} · {{ $a->origin }} → {{ $a->destination }}</span>
                            </span>
                            <i class="bi bi-chevron-right text-muted"></i>
                        </a>
                    @empty
                        <div class="surface p-4 text-center text-muted small">No upcoming appointments. <a href="{{ route('appointments.create') }}">Schedule one</a> if you'd like help planning a trip.</div>
                    @endforelse
                </section>
            </div>
        </div>
    </div>
@endsection
