@extends('layouts.site')

@section('title', 'Book flights across the Philippines')

@section('content')
    <section class="hero" aria-labelledby="heroTitle">
        <div class="container">
            <div class="row">
                <div class="col-lg-8 fade-up">
                    <span class="hero-badge mb-3"><i class="bi bi-stars"></i> Transparent fares, no surprises</span>
                    <h1 id="heroTitle" class="mb-3">Your next trip starts with the right flight.</h1>
                    <p class="lead mb-0">Compare departures, see the full fare before you book, and pay only once our team has confirmed your seats.</p>
                </div>
            </div>
        </div>
    </section>

    <div class="container hero-search" id="search">
        @include('partials.search-form', ['airports' => $airports, 'values' => []])
    </div>

    {{-- How it works / Why choose us --}}
    <section class="section" aria-labelledby="whyTitle">
        <div class="container">
            <div class="row g-5 align-items-center">
                <div class="col-lg-5">
                    <div class="section-head mb-4">
                        <span class="eyebrow">Why book with us</span>
                        <h2 id="whyTitle">Simple booking, clear prices, real people</h2>
                        <p>Everything you need to plan a trip, and nothing that gets in the way.</p>
                    </div>
                    <ol class="list-unstyled steps-strip d-grid gap-3 mb-0">
                        <li class="d-flex gap-3 align-items-center"><span class="step-num">1</span><span><strong>Search &amp; compare</strong> departures by price, time and duration.</span></li>
                        <li class="d-flex gap-3 align-items-center"><span class="step-num">2</span><span><strong>Enter passengers</strong> and review every peso of the fare.</span></li>
                        <li class="d-flex gap-3 align-items-center"><span class="step-num">3</span><span><strong>Pay &amp; get confirmed</strong> once our team verifies your payment.</span></li>
                    </ol>
                </div>
                <div class="col-lg-7">
                    <div class="row g-4">
                        <div class="col-sm-6"><div class="feature"><span class="feature-icon"><i class="bi bi-receipt"></i></span><div><h3>Full fare breakdown</h3><p>Base fare, taxes and service fees are shown before you submit anything.</p></div></div></div>
                        <div class="col-sm-6"><div class="feature"><span class="feature-icon"><i class="bi bi-shield-check"></i></span><div><h3>Seats held for you</h3><p>Your request reserves the seats while our team confirms the booking.</p></div></div></div>
                        <div class="col-sm-6"><div class="feature"><span class="feature-icon"><i class="bi bi-wallet2"></i></span><div><h3>Local payment options</h3><p>Pay by GCash, bank transfer or over the counter.</p></div></div></div>
                        <div class="col-sm-6"><div class="feature"><span class="feature-icon"><i class="bi bi-headset"></i></span><div><h3>Help when you want it</h3><p>Book an appointment and our travel team will arrange the trip with you.</p></div></div></div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    @if ($destinations->isNotEmpty())
        <section class="section bg-white-section" aria-labelledby="destTitle">
            <div class="container">
                <div class="section-head d-flex flex-wrap justify-content-between align-items-end gap-3">
                    <div>
                        <span class="eyebrow">Featured destinations</span>
                        <h2 id="destTitle">Where to next?</h2>
                        <p>Popular places to fly to, with the lowest economy fare currently on sale.</p>
                    </div>
                    <a href="{{ route('flights.search') }}" class="btn btn-outline-primary">Search all flights <i class="bi bi-arrow-right ms-1"></i></a>
                </div>
                <div class="row g-4">
                    @foreach ($destinations as $i => $d)
                        <div class="col-sm-6 col-lg-4">
                            <a href="{{ route('flights.search', ['to' => $d->code]) }}" class="dest-card">
                                @if ($d->imageUrl())
                                    <span class="dest-bg" style="background-image: url('{{ $d->imageUrl() }}')"></span>
                                @else
                                    <span class="dest-bg dest-pattern" style="--hue: {{ (crc32($d->code) % 160) + 170 }}"></span>
                                @endif
                                <span class="dest-code">{{ $d->code }}</span>
                                <span class="dest-body">
                                    <h3>{{ $d->city }}</h3>
                                    <span class="small opacity-75">
                                        @if ($d->from_price)
                                            Flights from <strong class="text-white">@money($d->from_price, false)</strong>
                                        @else
                                            Check available dates
                                        @endif
                                    </span>
                                </span>
                            </a>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    @if ($popularRoutes->isNotEmpty() || $lowestFares->isNotEmpty())
        <section class="section" aria-labelledby="routesTitle">
            <div class="container">
                <div class="row g-5">
                    @if ($popularRoutes->isNotEmpty())
                        <div class="{{ $lowestFares->isNotEmpty() ? 'col-lg-6' : 'col-12' }}">
                            <div class="section-head">
                                <span class="eyebrow">Popular routes</span>
                                <h2 id="routesTitle">Most-travelled routes</h2>
                                <p>Ranked by bookings, with the lowest economy fare on sale.</p>
                            </div>
                            <div class="row g-3">
                                @foreach ($popularRoutes as $r)
                                    <div class="{{ $lowestFares->isNotEmpty() ? 'col-12' : 'col-md-6' }}">
                                        <a class="route-tile" href="{{ route('flights.search', ['from' => $r->origin->code, 'to' => $r->destination->code]) }}">
                                            <span class="feature-icon" style="flex-basis:2.6rem;width:2.6rem;height:2.6rem;font-size:1.1rem"><i class="bi bi-airplane"></i></span>
                                            <span>
                                                <span class="codes d-block">{{ $r->origin->code }} <i class="bi bi-arrow-right small text-muted"></i> {{ $r->destination->code }}</span>
                                                <span class="small text-muted">{{ $r->origin->city }} to {{ $r->destination->city }} · {{ $r->departures }} departures</span>
                                            </span>
                                            <span class="price"><span class="small text-muted d-block">from</span><strong>@money($r->price, false)</strong></span>
                                        </a>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    @if ($lowestFares->isNotEmpty())
                        <div class="{{ $popularRoutes->isNotEmpty() ? 'col-lg-6' : 'col-12' }}">
                            <div class="section-head">
                                <span class="eyebrow">Fare deals</span>
                                <h2>Lowest fares in the next 30 days</h2>
                                <p>The cheapest departure on each route. Seats at these fares are limited.</p>
                            </div>
                            <div class="row g-3">
                                @foreach ($lowestFares as $f)
                                    <div class="col-sm-6">
                                        <div class="offer-card">
                                            <div class="small-caps mb-1">{{ $f->departs_at->format('D, M j') }} · {{ $f->flight_number }}</div>
                                            <div class="fw-bold text-dark mb-2">{{ $f->origin->city }} <i class="bi bi-arrow-right small"></i> {{ $f->destination->city }}</div>
                                            <div class="price mb-3">@money($f->price, false)<span class="fs-6 fw-semibold text-muted"> /adult</span></div>
                                            <a class="btn btn-primary btn-sm mt-auto align-self-start"
                                               href="{{ route('flights.search', ['from' => $f->origin->code, 'to' => $f->destination->code, 'depart' => $f->departs_at->toDateString(), 'trip' => 'one_way', 'adults' => 1, 'sort' => 'price']) }}">
                                                View flights
                                            </a>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif
                </div>
            </div>
        </section>
    @endif

    <section class="section-sm">
        <div class="container">
            <div class="cta-band d-flex flex-column flex-lg-row align-items-lg-center justify-content-between gap-4">
                <div>
                    <h2 class="h3 mb-2">Prefer to plan with a travel adviser?</h2>
                    <p class="mb-0 opacity-75">Book an appointment and our team will help you choose flights and arrange your booking. An appointment is a consultation, not a ticket.</p>
                </div>
                <div class="d-flex flex-wrap gap-2 flex-shrink-0">
                    <a href="{{ route('appointments.create') }}" class="btn btn-accent btn-lg"><i class="bi bi-calendar-plus me-2"></i>Book an appointment</a>
                    <a href="{{ route('appointments.lookup') }}" class="btn btn-outline-light btn-lg">Manage appointment</a>
                </div>
            </div>
        </div>
    </section>

    @if ($testimonials->isNotEmpty())
        <section class="section" aria-labelledby="testiTitle">
            <div class="container">
                <div class="section-head text-center mx-auto" style="max-width: 40rem;">
                    <span class="eyebrow">Customer feedback</span>
                    <h2 id="testiTitle">What travellers tell us</h2>
                </div>
                <div class="row g-4">
                    @foreach ($testimonials as $t)
                        <div class="col-md-4">
                            <figure class="testimonial mb-0">
                                @if ($t->rating)
                                    <div class="stars mb-2" aria-label="{{ $t->rating }} out of 5 stars">{{ str_repeat('★', $t->rating) }}<span class="text-body-tertiary">{{ str_repeat('★', 5 - $t->rating) }}</span></div>
                                @endif
                                <blockquote class="mb-3">“{{ \Illuminate\Support\Str::limit($t->message, 220) }}”</blockquote>
                                <figcaption class="small fw-semibold text-dark">{{ \Illuminate\Support\Str::words($t->name, 2, '') }}<span class="text-muted fw-normal"> · {{ $t->created_at->format('M Y') }}</span></figcaption>
                            </figure>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    <section class="section bg-white-section" id="faq" aria-labelledby="faqTitle">
        <div class="container">
            <div class="row g-5">
                <div class="col-lg-4">
                    <div class="section-head">
                        <span class="eyebrow">FAQ</span>
                        <h2 id="faqTitle">Frequently asked questions</h2>
                        <p>Can't find your answer? <a href="{{ route('contact') }}">Send us a message</a>.</p>
                    </div>
                </div>
                <div class="col-lg-8">
                    @php
                        $faqs = [
                            ['Is my flight confirmed as soon as I submit a booking?', 'No. Submitting creates a booking request that holds your seats. Your booking is confirmed once you submit your payment details and our team verifies the payment. Its status is shown in My Bookings at every step.'],
                            ['How do I pay?', 'After submitting your booking, open it in My Bookings and choose GCash, bank transfer or over-the-counter payment. Enter the reference number of your payment and we will verify it. We do not take card details on this website.'],
                            ['What do children and infants pay?', 'Children (2–11 years) pay ' . (config('booking.child_fare_rate') * 100) . '% of the adult fare and infants (under 2, on an adult\'s lap) pay ' . (config('booking.infant_fare_rate') * 100) . '%. Taxes and a service fee per seated passenger are added, and the full breakdown is shown before you book.'],
                            ['Can I cancel my booking?', 'You can cancel online up to ' . config('booking.cancellation_cutoff_hours') . ' hours before departure from My Bookings. If you have already paid, our team will process your refund.'],
                            ['What is a booking appointment?', 'An appointment is a consultation with our travel team, in person or by phone, to plan and arrange your trip. It is not a flight reservation or a ticket.'],
                            ['How late can I book?', 'Online bookings close ' . config('booking.booking_cutoff_hours') . ' hours before departure.'],
                        ];
                    @endphp
                    <div class="accordion faq" id="faqAccordion">
                        @foreach ($faqs as $i => [$q, $a])
                            <div class="accordion-item">
                                <h3 class="accordion-header">
                                    <button class="accordion-button {{ $i ? 'collapsed' : '' }}" type="button" data-bs-toggle="collapse" data-bs-target="#faq{{ $i }}" aria-expanded="{{ $i ? 'false' : 'true' }}" aria-controls="faq{{ $i }}">{{ $q }}</button>
                                </h3>
                                <div id="faq{{ $i }}" class="accordion-collapse collapse {{ $i ? '' : 'show' }}" data-bs-parent="#faqAccordion">
                                    <div class="accordion-body text-muted">{{ $a }}</div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection
