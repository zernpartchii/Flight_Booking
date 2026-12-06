@extends('layouts.site')

@section('title', 'Review your booking')

@php
    $paxLabel = collect(['Adult' => $selection->adults, 'Child' => $selection->children, 'Infant' => $selection->infants])
        ->filter()->map(fn ($n, $t) => $n . ' ' . ($n > 1 ? ($t === 'Child' ? 'Children' : $t . 's') : $t))->implode(', ');
@endphp

@section('content')
    <section class="page-hero">
        <div class="container d-flex flex-wrap justify-content-between align-items-end gap-3">
            <div>
                <h1>Review your booking</h1>
                <p>Check everything carefully. You can still go back and make changes.</p>
            </div>
            <x-booking-steps :current="3" />
        </div>
    </section>

    <div class="container py-4">
        <div class="row g-4">
            <div class="col-lg-8 d-grid gap-4 align-content-start">
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h2 class="card-title">Flights</h2>
                        <a href="{{ route('flights.search', $selection->searchQuery()) }}" class="small fw-semibold">Change flights</a>
                    </div>
                    <div class="card-body d-grid gap-4">
                        @foreach ($selection->legs() as $i => $leg)
                            <div>
                                <div class="d-flex flex-wrap justify-content-between gap-2 mb-2">
                                    <span class="small-caps">{{ $i ? 'Return' : 'Departure' }} · {{ $leg->departs_at->format('l, F j, Y') }}</span>
                                    <span class="small text-muted">{{ $leg->flight->airline->name }} · {{ $leg->flight->flight_number }} · {{ $selection->class->label() }}</span>
                                </div>
                                <x-flight-leg :schedule="$leg" />
                            </div>
                        @endforeach
                    </div>
                </div>

                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h2 class="card-title">Passengers</h2>
                        <a href="{{ route('booking.passengers', $selection->toQuery()) }}" class="small fw-semibold">Edit details</a>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-modern table-stack">
                            <thead><tr><th>#</th><th>Name</th><th>Type</th><th>Date of birth</th><th>Gender</th><th>Nationality</th></tr></thead>
                            <tbody>
                                @foreach ($draft['passengers'] as $i => $p)
                                    <tr>
                                        <td data-label="#">{{ $i + 1 }}</td>
                                        <td data-label="Name" class="cell-title">{{ $p['first_name'] }} {{ $p['last_name'] }}</td>
                                        <td data-label="Type">{{ \App\Enums\PassengerType::from($p['type'])->label() }}</td>
                                        <td data-label="Date of birth">{{ \Illuminate\Support\Carbon::parse($p['date_of_birth'])->format('M j, Y') }}</td>
                                        <td data-label="Gender">{{ $p['gender'] ? ucfirst($p['gender']) : '—' }}</td>
                                        <td data-label="Nationality">{{ $p['nationality'] ?: '—' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <div class="card-body border-top">
                        <dl class="kv">
                            <dt>Contact email</dt><dd>{{ $draft['contact_email'] }}</dd>
                            <dt>Contact number</dt><dd>{{ $draft['contact_phone'] }}</dd>
                        </dl>
                    </div>
                </div>

                <div class="card">
                    <div class="card-body">
                        <h2 class="card-title mb-3">What happens next</h2>
                        <ol class="timeline mb-3">
                            <li><strong class="text-dark">Booking request submitted</strong><div class="small text-muted">You receive a booking reference and your seats are held.</div></li>
                            <li><strong class="text-dark">Submit your payment</strong><div class="small text-muted">Pay by GCash, bank transfer or over the counter, then enter the payment reference in My Bookings.</div></li>
                            <li><strong class="text-dark">Booking confirmed</strong><div class="small text-muted">Our team verifies the payment and confirms your booking.</div></li>
                        </ol>
                        <form method="POST" action="{{ route('booking.store') }}" class="needs-validation" novalidate data-loading="Submitting booking…">
                            @csrf
                            <div class="form-check mb-3">
                                <input class="form-check-input @error('accept') is-invalid @enderror" type="checkbox" name="accept" id="accept" value="1" required>
                                <label class="form-check-label" for="accept">
                                    I confirm the passenger details are correct and understand that this booking is <strong>not confirmed until payment is verified</strong>. Cancellations are possible online up to {{ config('booking.cancellation_cutoff_hours') }} hours before departure.
                                </label>
                                <div class="invalid-feedback">{{ $errors->first('accept') ?: 'Please confirm to continue.' }}</div>
                            </div>
                            <div class="d-flex flex-wrap justify-content-between gap-2">
                                <a href="{{ route('booking.passengers', $selection->toQuery()) }}" class="btn btn-light"><i class="bi bi-arrow-left me-1"></i>Back</a>
                                <button type="submit" class="btn btn-primary btn-lg"><i class="bi bi-check2-circle me-2"></i>Submit booking request · @money($quote['total'])</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
            <div class="col-lg-4">
                @include('partials.trip-summary', ['legs' => $selection->legs(), 'class' => $selection->class, 'quote' => $quote, 'paxLabel' => $paxLabel])
            </div>
        </div>
    </div>
@endsection
