@extends('layouts.site')

@section('title', 'About Us')

@section('content')
    <section class="page-hero">
        <div class="container">
            <nav aria-label="breadcrumb"><ol class="breadcrumb"><li class="breadcrumb-item"><a href="{{ route('home') }}">Home</a></li><li class="breadcrumb-item active" aria-current="page">About us</li></ol></nav>
            <h1>About {{ config('booking.company.name') }}</h1>
            <p>A simple, honest way to book flights.</p>
        </div>
    </section>

    <section class="section">
        <div class="container">
            <div class="row g-5 align-items-center">
                <div class="col-lg-6">
                    <div class="section-head mb-3">
                        <span class="eyebrow">Who we are</span>
                        <h2>Travel booking without the guesswork</h2>
                    </div>
                    <p>{{ config('booking.company.name') }} helps travellers find and book flights with a clear view of what they're paying for. Every fare is broken down before you commit, and our team personally verifies each payment before confirming a booking.</p>
                    <p class="mb-0">Prefer a conversation? Book an appointment and one of our travel advisers will plan the trip with you, from choosing flights to completing your booking.</p>
                </div>
                <div class="col-lg-6">
                    <div class="row g-3">
                        <div class="col-sm-6"><div class="surface p-4 h-100"><div class="feature-icon mb-3"><i class="bi bi-eye"></i></div><h3 class="h6">Transparent</h3><p class="small text-muted mb-0">Base fare, taxes and fees are always itemised.</p></div></div>
                        <div class="col-sm-6"><div class="surface p-4 h-100"><div class="feature-icon mb-3"><i class="bi bi-person-check"></i></div><h3 class="h6">Personal</h3><p class="small text-muted mb-0">Real people verify payments and answer questions.</p></div></div>
                        <div class="col-sm-6"><div class="surface p-4 h-100"><div class="feature-icon mb-3"><i class="bi bi-lock"></i></div><h3 class="h6">Secure</h3><p class="small text-muted mb-0">We never ask for card details on this website.</p></div></div>
                        <div class="col-sm-6"><div class="surface p-4 h-100"><div class="feature-icon mb-3"><i class="bi bi-lightning-charge"></i></div><h3 class="h6">Simple</h3><p class="small text-muted mb-0">Search, enter passengers, review and submit. That's it.</p></div></div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="section-sm">
        <div class="container">
            <div class="cta-band d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3">
                <div><h2 class="h4 mb-1">Ready to fly?</h2><p class="mb-0 opacity-75">Search departures and request your booking in minutes.</p></div>
                <div class="d-flex flex-wrap gap-2">
                    <a href="{{ route('flights.search') }}" class="btn btn-accent btn-lg">Book a flight</a>
                    <a href="{{ route('contact') }}" class="btn btn-outline-light btn-lg">Contact us</a>
                </div>
            </div>
        </div>
    </section>
@endsection
