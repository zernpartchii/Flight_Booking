@extends('layouts.site')

@php
    $hasResults = isset($results);
    $base = $hasResults ? collect($search)->only(['from', 'to', 'trip', 'depart', 'return', 'class', 'adults', 'children', 'infants'])->filter(fn ($v) => $v !== null && $v !== '')->all() : [];
    $isRound = $hasResults && $search['trip'] === 'round_trip';
    $seats = $hasResults ? $search['adults'] + $search['children'] : 0;
    $paxText = $hasResults
        ? collect(['adults' => 'Adult', 'children' => 'Child', 'infants' => 'Infant'])
            ->filter(fn ($l, $k) => $search[$k] > 0)
            ->map(fn ($l, $k) => $search[$k] . ' ' . ($search[$k] > 1 ? ($k === 'children' ? 'Children' : $l . 's') : $l))
            ->implode(', ')
        : '';
    $filtersActive = $hasResults && ($search['airlines'] || $search['stops'] !== null || $search['time']);
@endphp

@section('title', $hasResults ? "Flights {$from->city} to {$to->city}" : 'Book a Flight')

@section('content')
    <section class="page-hero">
        <div class="container">
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="{{ route('home') }}">Home</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Book a Flight</li>
                </ol>
            </nav>
            <div class="d-flex flex-wrap justify-content-between align-items-end gap-3">
                <div>
                    @if ($hasResults)
                        <h1>{{ $from->city }} <i class="bi bi-arrow-right fs-4"></i> {{ $to->city }}</h1>
                        <p>{{ \Illuminate\Support\Carbon::parse($date)->format('l, F j, Y') }} · {{ $paxText }} · {{ $class->label() }}</p>
                    @else
                        <h1>Book a Flight</h1>
                        <p>Search available departures and compare fares.</p>
                    @endif
                </div>
                <x-booking-steps :current="1" />
            </div>
        </div>
    </section>

    <div class="container py-4">
        @if (! $hasResults)
            @include('partials.search-form', ['airports' => $airports, 'values' => $search ?? ($prefill ?? []), 'searchErrors' => $searchErrors ?? null])

            @isset($searchErrors)
                <div class="alert alert-danger mt-3" role="alert"><i class="bi bi-exclamation-triangle"></i><div><strong>Please check your search.</strong> {{ $searchErrors->first() }}</div></div>
            @else
                <div class="row g-4 mt-2">
                    <div class="col-md-4"><div class="feature"><span class="feature-icon"><i class="bi bi-arrow-left-right"></i></span><div><h3>One-way or round-trip</h3><p>For round trips you'll choose your departure flight first, then your return.</p></div></div></div>
                    <div class="col-md-4"><div class="feature"><span class="feature-icon"><i class="bi bi-sort-down"></i></span><div><h3>Compare easily</h3><p>Sort by price, duration or departure time and filter by airline and stops.</p></div></div></div>
                    <div class="col-md-4"><div class="feature"><span class="feature-icon"><i class="bi bi-calendar-check"></i></span><div><h3>Need help planning?</h3><p><a href="{{ route('appointments.create') }}">Book an appointment</a> with our travel team instead.</p></div></div></div>
                </div>
            @endisset
        @else
            {{-- Modify search --}}
            <div class="surface p-3 mb-4 d-flex flex-wrap align-items-center justify-content-between gap-3">
                <div class="results-summary small">
                    <span><i class="bi bi-geo-alt text-primary me-1"></i><strong>{{ $search['from'] }} → {{ $search['to'] }}</strong></span>
                    <span><i class="bi bi-calendar3 text-primary me-1"></i>{{ \Illuminate\Support\Carbon::parse($search['depart'])->format('M j') }}@if ($isRound) – {{ \Illuminate\Support\Carbon::parse($search['return'])->format('M j') }}@endif</span>
                    <span><i class="bi bi-people text-primary me-1"></i>{{ $paxText }}</span>
                    <span><i class="bi bi-star text-primary me-1"></i>{{ $class->label() }}</span>
                    <span class="badge-soft badge-soft-primary no-dot">{{ $isRound ? 'Round-Trip' : 'One-Way' }}</span>
                </div>
                <button class="btn btn-outline-primary btn-sm" type="button" data-bs-toggle="collapse" data-bs-target="#modifySearch" aria-expanded="false" aria-controls="modifySearch">
                    <i class="bi bi-pencil me-1"></i>Modify search
                </button>
            </div>
            <div class="collapse mb-4" id="modifySearch">
                @include('partials.search-form', ['airports' => $airports, 'values' => $search, 'compact' => true])
            </div>

            @if ($leg === 'return' && $outbound)
                <div class="selected-leg mb-4">
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                        <div class="fw-bold text-dark"><i class="bi bi-check-circle-fill text-success me-2"></i>Departure flight selected</div>
                        <a href="{{ route('flights.search', $base) }}" class="small fw-semibold">Change departure flight</a>
                    </div>
                    <div class="d-flex flex-wrap align-items-center gap-3">
                        <x-airline-mark :airline="$outbound->flight->airline" size="sm" />
                        <div class="small"><strong>{{ $outbound->flight->airline->name }}</strong><br>{{ $outbound->flight->flight_number }} · {{ $outbound->departs_at->format('D, M j') }}</div>
                        <x-flight-leg :schedule="$outbound" class="flex-grow-1" style="max-width: 32rem" />
                        <div class="ms-auto text-end"><span class="small text-muted d-block">per adult</span><strong class="fs-5">@money($outbound->flight->fareFor($class)->price)</strong></div>
                    </div>
                </div>
            @endif

            <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
                <div>
                    <h2 class="h4 mb-0">{{ $leg === 'return' ? 'Choose your return flight' : ($isRound ? 'Choose your departure flight' : 'Choose your flight') }}</h2>
                    <p class="text-muted small mb-0">
                        {{ $results->count() }} of {{ $all->count() }} {{ \Illuminate\Support\Str::plural('flight', $all->count()) }} on {{ \Illuminate\Support\Carbon::parse($date)->format('D, M j') }}
                    </p>
                </div>
                <div class="d-flex gap-2 align-items-center">
                    @php
                        $dateKey = $leg === 'return' ? 'return' : 'depart';
                        $prev = \Illuminate\Support\Carbon::parse($date)->subDay();
                        $next = \Illuminate\Support\Carbon::parse($date)->addDay();
                        $minDate = $leg === 'return' ? \Illuminate\Support\Carbon::parse($search['depart']) : today();
                        $extra = $leg === 'return' ? ['outbound' => $outbound->id] : [];
                        $nextParams = array_merge($base, $extra, [$dateKey => $next->toDateString()]);
                        if ($leg === 'outbound' && $isRound && $next->toDateString() > $search['return']) { $nextParams['return'] = $next->toDateString(); }
                    @endphp
                    @if ($prev->gte($minDate))
                        <a class="btn btn-light btn-sm" href="{{ route('flights.search', array_merge($base, $extra, [$dateKey => $prev->toDateString()])) }}" aria-label="Previous day"><i class="bi bi-chevron-left"></i> {{ $prev->format('M j') }}</a>
                    @endif
                    <a class="btn btn-light btn-sm" href="{{ route('flights.search', $nextParams) }}" aria-label="Next day">{{ $next->format('M j') }} <i class="bi bi-chevron-right"></i></a>
                    <button class="btn btn-light btn-sm d-lg-none" type="button" data-bs-toggle="collapse" data-bs-target="#filters" aria-controls="filters" aria-expanded="false"><i class="bi bi-funnel"></i> Filters</button>
                </div>
            </div>

            <div class="row g-4">
                <aside class="col-lg-3">
                    <div class="collapse d-lg-block" id="filters">
                        <form id="filterForm" method="GET" action="{{ route('flights.search') }}" class="surface p-3 filter-panel" data-autosubmit="#resultsList" aria-label="Filter flights">
                            @foreach ($base as $k => $val)
                                @if ($k !== 'class')<input type="hidden" name="{{ $k }}" value="{{ $val }}">@endif
                            @endforeach
                            @if ($leg === 'return')<input type="hidden" name="outbound" value="{{ $outbound->id }}">@endif

                            <div class="filter-group">
                                <label class="form-label" for="sortSelect">Sort by</label>
                                <select class="form-select form-select-sm" name="sort" id="sortSelect">
                                    @foreach (['price' => 'Lowest price', 'duration' => 'Shortest duration', 'earliest' => 'Earliest departure', 'latest' => 'Latest departure'] as $key => $label)
                                        <option value="{{ $key }}" @selected($search['sort'] === $key)>{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <fieldset class="filter-group">
                                <legend class="form-label fs-6">Travel class</legend>
                                @foreach (\App\Enums\TravelClass::cases() as $c)
                                    <div class="form-check">
                                        <input class="form-check-input" type="radio" name="class" id="fc{{ $c->value }}" value="{{ $c->value }}" @checked($class === $c)>
                                        <label class="form-check-label" for="fc{{ $c->value }}">{{ $c->label() }}</label>
                                    </div>
                                @endforeach
                            </fieldset>

                            <fieldset class="filter-group">
                                <legend class="form-label fs-6">Stops</legend>
                                @foreach (['' => 'Any', '0' => 'Non-stop only', '1' => '1+ stops'] as $val => $label)
                                    <div class="form-check">
                                        <input class="form-check-input" type="radio" name="stops" id="fs{{ $val ?: 'any' }}" value="{{ $val }}" @checked((string) $search['stops'] === (string) $val)>
                                        <label class="form-check-label" for="fs{{ $val ?: 'any' }}">{{ $label }}</label>
                                    </div>
                                @endforeach
                            </fieldset>

                            <fieldset class="filter-group">
                                <legend class="form-label fs-6">Departure time</legend>
                                @foreach (['' => 'Any time', 'morning' => 'Morning (5–12)', 'afternoon' => 'Afternoon (12–17)', 'evening' => 'Evening (17–21)', 'night' => 'Night (21–5)'] as $val => $label)
                                    <div class="form-check">
                                        <input class="form-check-input" type="radio" name="time" id="ft{{ $val ?: 'any' }}" value="{{ $val }}" @checked((string) $search['time'] === (string) $val)>
                                        <label class="form-check-label" for="ft{{ $val ?: 'any' }}">{{ $label }}</label>
                                    </div>
                                @endforeach
                            </fieldset>

                            @if ($airlines->count() > 1)
                                <fieldset class="filter-group">
                                    <legend class="form-label fs-6">Airlines</legend>
                                    @foreach ($airlines as $a)
                                        <div class="form-check">
                                            <input class="form-check-input" type="checkbox" name="airlines[]" id="fa{{ $a->airline_id }}" value="{{ $a->airline_id }}" @checked(in_array($a->airline_id, array_map('intval', $search['airlines'])))>
                                            <label class="form-check-label" for="fa{{ $a->airline_id }}">{{ $a->name }}</label>
                                        </div>
                                    @endforeach
                                </fieldset>
                            @endif

                            <noscript><button class="btn btn-primary btn-sm w-100 mt-3">Apply filters</button></noscript>
                            @if ($filtersActive)
                                <a href="{{ route('flights.search', array_merge($base, $extra)) }}" class="btn btn-link btn-sm px-0 mt-2">Clear filters</a>
                            @endif
                        </form>
                    </div>
                </aside>

                <div class="col-lg-9" id="resultsList" aria-live="polite">
                    @if ($all->isEmpty())
                        <div class="surface">
                            <x-empty-state icon="calendar-x" title="No flights on this date">
                                <p>There are no available {{ $class->label() }} departures from {{ $from->city }} to {{ $to->city }} on {{ \Illuminate\Support\Carbon::parse($date)->format('F j') }}.</p>
                                @if ($alternativeDates->isNotEmpty())
                                    <p class="small fw-semibold text-dark mb-2">This route flies on:</p>
                                    <div class="d-flex flex-wrap justify-content-center gap-2 mb-3">
                                        @foreach ($alternativeDates as $alt)
                                            @php
                                                $altParams = array_merge($base, $extra, [$dateKey => $alt]);
                                                if ($leg === 'outbound' && $isRound && $alt > $search['return']) { $altParams['return'] = $alt; }
                                            @endphp
                                            <a class="date-chip" href="{{ route('flights.search', $altParams) }}">
                                                {{ \Illuminate\Support\Carbon::parse($alt)->format('M j') }}
                                                <small>{{ \Illuminate\Support\Carbon::parse($alt)->format('l') }}</small>
                                            </a>
                                        @endforeach
                                    </div>
                                @else
                                    <p class="small">We couldn't find upcoming departures on this route. Try another class or destination.</p>
                                @endif
                                <a href="{{ route('appointments.create') }}" class="btn btn-outline-primary btn-sm">Ask our travel team</a>
                            </x-empty-state>
                        </div>
                    @elseif ($results->isEmpty())
                        <div class="surface">
                            <x-empty-state icon="funnel" title="No flights match your filters">
                                <p>{{ $all->count() }} {{ \Illuminate\Support\Str::plural('flight', $all->count()) }} are available on this date with other filters.</p>
                                <a href="{{ route('flights.search', array_merge($base, $extra)) }}" class="btn btn-primary btn-sm">Clear filters</a>
                            </x-empty-state>
                        </div>
                    @else
                        <div class="d-grid gap-3">
                            @foreach ($results as $r)
                                @php
                                    $s = $r['schedule'];
                                    $f = $s->flight;
                                    if ($isRound && $leg === 'outbound') {
                                        $selectUrl = route('flights.search', array_merge($base, ['outbound' => $s->id]));
                                    } else {
                                        $selectUrl = route('booking.passengers', array_filter([
                                            'outbound' => $leg === 'return' ? $outbound->id : $s->id,
                                            'return' => $leg === 'return' ? $s->id : null,
                                            'class' => $class->value,
                                            'adults' => $search['adults'], 'children' => $search['children'], 'infants' => $search['infants'],
                                        ], fn ($v) => $v !== null));
                                    }
                                @endphp
                                <article class="flight-card fade-up {{ $r['enough'] ? '' : 'is-unavailable' }}" aria-label="{{ $f->airline->name }} {{ $f->flight_number }}, departs {{ $s->departs_at->format('H:i') }}, @money($r['fare']->price)">
                                    <div class="fc-main">
                                        <div class="d-flex align-items-center gap-2">
                                            <x-airline-mark :airline="$f->airline" />
                                            <div class="min-w-0">
                                                <div class="fw-semibold text-dark small text-truncate">{{ $f->airline->name }}</div>
                                                <div class="small text-muted">{{ $f->flight_number }}</div>
                                            </div>
                                        </div>
                                        <x-flight-leg :schedule="$s" />
                                        <div class="fc-price">
                                            <div>
                                                <div class="amount">@money($r['fare']->price)</div>
                                                <div class="small text-muted">per adult · {{ $class->label() }}</div>
                                            </div>
                                            @if ($r['enough'])
                                                <a href="{{ $selectUrl }}" class="btn btn-primary mt-lg-2">Select <span class="visually-hidden">{{ $f->flight_number }}</span><i class="bi bi-arrow-right ms-1"></i></a>
                                            @else
                                                <button class="btn btn-light mt-lg-2" disabled>{{ $r['available'] ? 'Not enough seats' : 'Sold out' }}</button>
                                            @endif
                                        </div>
                                    </div>
                                    <div class="fc-meta">
                                        <span><i class="bi bi-clock"></i>{{ \App\Models\Flight::formatDuration($s->durationMinutes()) }}</span>
                                        <span><i class="bi bi-signpost-split"></i>{{ $f->stopsLabel() }}</span>
                                        @if ($f->baggage_allowance)<span><i class="bi bi-suitcase2"></i>{{ $f->baggage_allowance }}</span>@endif
                                        <span><i class="bi bi-person-check"></i>
                                            @if ($r['available'] === 0) No seats left
                                            @elseif ($r['available'] <= 9)<strong class="text-danger">Only {{ $r['available'] }} {{ \Illuminate\Support\Str::plural('seat', $r['available']) }} left</strong>
                                            @else {{ $r['available'] }} seats available
                                            @endif
                                        </span>
                                        @if ($s->status === \App\Enums\ScheduleStatus::Delayed)
                                            <span class="text-warning-emphasis fw-semibold"><i class="bi bi-exclamation-triangle"></i>Delayed{{ $s->notes ? ': ' . $s->notes : '' }}</span>
                                        @endif
                                    </div>
                                </article>
                            @endforeach
                        </div>
                        <p class="small text-muted mt-3"><i class="bi bi-info-circle me-1"></i>Taxes ({{ config('booking.tax_rate') * 100 }}%) and a service fee of @money(config('booking.service_fee'), false) per seated passenger per flight are added at checkout. Times are local.</p>
                    @endif
                </div>
            </div>
        @endif
    </div>
@endsection
