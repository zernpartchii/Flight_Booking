@extends('layouts.site')

@section('title', 'My Bookings')

@section('content')
    <section class="page-hero">
        <div class="container">
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="{{ route('account') }}">My account</a></li>
                    <li class="breadcrumb-item active" aria-current="page">My bookings</li>
                </ol>
            </nav>
            <h1>My Bookings</h1>
            <p>Track your booking requests, payments and trips.</p>
        </div>
    </section>

    <div class="container py-4">
        <div class="row g-4">
            <div class="col-lg-3">@include('account._nav')</div>
            <div class="col-lg-9">
                <ul class="nav nav-tabs-modern mb-3">
                    @foreach (['upcoming' => 'Upcoming', 'past' => 'Past trips', 'cancelled' => 'Cancelled'] as $key => $label)
                        <li class="nav-item"><a class="nav-link {{ $tab === $key ? 'active' : '' }}" href="{{ route('bookings.index', ['tab' => $key]) }}" @if ($tab === $key) aria-current="page" @endif>{{ $label }}</a></li>
                    @endforeach
                </ul>

                @forelse ($bookings as $b)
                    @include('bookings._trip-card', ['booking' => $b])
                @empty
                    <div class="surface">
                        <x-empty-state icon="ticket-perforated" title="{{ $tab === 'upcoming' ? 'No upcoming trips' : ($tab === 'past' ? 'No past trips yet' : 'No cancelled bookings') }}">
                            <p>{{ $tab === 'upcoming' ? 'When you book a flight it will appear here.' : 'Nothing to show here.' }}</p>
                            @if ($tab === 'upcoming')<a href="{{ route('flights.search') }}" class="btn btn-primary">Book a flight</a>@endif
                        </x-empty-state>
                    </div>
                @endforelse

                <div class="mt-3">{{ $bookings->links() }}</div>
            </div>
        </div>
    </div>
@endsection
