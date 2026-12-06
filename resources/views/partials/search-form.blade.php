@php
    /** @var \Illuminate\Support\Collection $airports */
    $v = array_merge([
        'from' => '', 'to' => '', 'trip' => 'one_way', 'depart' => '', 'return' => '',
        'class' => 'economy', 'adults' => 1, 'children' => 0, 'infants' => 0,
    ], array_filter((array) ($values ?? []), fn ($x) => $x !== null && $x !== ''));
    $errs = $errors ?? null;
    $errs = isset($searchErrors) ? $searchErrors : ($errs ? $errs->getBag('default') : new \Illuminate\Support\MessageBag());
    $compact = $compact ?? false;
    $today = today()->toDateString();
@endphp
<form action="{{ route('flights.search') }}" method="GET" class="search-card {{ $compact ? 'compact' : '' }}" data-flight-search novalidate aria-label="Search flights">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
        <div class="segmented" role="radiogroup" aria-label="Trip type">
            <input type="radio" name="trip" id="tripOne{{ $compact ? 'C' : '' }}" value="one_way" @checked($v['trip'] !== 'round_trip')>
            <label for="tripOne{{ $compact ? 'C' : '' }}"><i class="bi bi-arrow-right me-1"></i>One-Way</label>
            <input type="radio" name="trip" id="tripRound{{ $compact ? 'C' : '' }}" value="round_trip" @checked($v['trip'] === 'round_trip')>
            <label for="tripRound{{ $compact ? 'C' : '' }}"><i class="bi bi-arrow-left-right me-1"></i>Round-Trip</label>
        </div>
        @unless ($compact)
            <span class="small text-muted"><i class="bi bi-shield-check text-success me-1"></i>No payment needed to request a booking</span>
        @endunless
    </div>

    <div class="row g-3">
        <div class="col-lg-5">
            <div class="route-fields">
                <div>
                    <label class="form-label" for="sfFrom{{ $compact ? 'C' : '' }}">From</label>
                    <div class="input-icon">
                        <i class="bi bi-airplane"></i>
                        <select class="form-select @if ($errs->has('from')) is-invalid @endif" name="from" id="sfFrom{{ $compact ? 'C' : '' }}" required>
                            <option value="">Departure city</option>
                            @foreach ($airports as $a)
                                <option value="{{ $a->code }}" @selected($v['from'] === $a->code)>{{ $a->city }} ({{ $a->code }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="invalid-feedback d-block">{{ $errs->first('from') }}</div>
                </div>
                <button type="button" class="swap-btn" data-swap aria-label="Swap departure and destination" title="Swap"><i class="bi bi-arrow-left-right"></i></button>
                <div>
                    <label class="form-label" for="sfTo{{ $compact ? 'C' : '' }}">To</label>
                    <div class="input-icon">
                        <i class="bi bi-geo-alt"></i>
                        <select class="form-select @if ($errs->has('to')) is-invalid @endif" name="to" id="sfTo{{ $compact ? 'C' : '' }}" required>
                            <option value="">Destination city</option>
                            @foreach ($airports as $a)
                                <option value="{{ $a->code }}" @selected($v['to'] === $a->code)>{{ $a->city }} ({{ $a->code }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="invalid-feedback d-block" data-route-error data-server-error="{{ $errs->first('to') }}">{{ $errs->first('to') }}</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-lg-2">
            <label class="form-label" for="sfDepart{{ $compact ? 'C' : '' }}">Departure</label>
            <input type="date" class="form-control @if ($errs->has('depart')) is-invalid @endif" name="depart" id="sfDepart{{ $compact ? 'C' : '' }}" min="{{ $today }}" value="{{ $v['depart'] }}" required>
            <div class="invalid-feedback">{{ $errs->first('depart') ?: 'Choose a departure date (today or later).' }}</div>
        </div>
        <div class="col-6 col-lg-2" data-return-field>
            <label class="form-label" for="sfReturn{{ $compact ? 'C' : '' }}">Return</label>
            <input type="date" class="form-control @if ($errs->has('return')) is-invalid @endif" name="return" id="sfReturn{{ $compact ? 'C' : '' }}" min="{{ $v['depart'] ?: $today }}" value="{{ $v['return'] }}">
            <div class="invalid-feedback">{{ $errs->first('return') ?: 'Choose a return date on or after departure.' }}</div>
        </div>
        <div class="col-lg-3">
            <span class="form-label d-block">Passengers &amp; class</span>
            <div class="dropdown" data-pax-picker data-max="{{ config('booking.max_passengers') }}">
                <div class="input-icon">
                    <i class="bi bi-people"></i>
                    <button type="button" class="pax-toggle form-select @if ($errs->has('adults') || $errs->has('infants')) is-invalid @endif" data-bs-toggle="dropdown" data-bs-auto-close="outside" aria-expanded="false" data-pax-summary>1 Adult · Economy</button>
                    <div class="dropdown-menu pax-menu">
                        @foreach (['adults' => ['Adults', '12+ years'], 'children' => ['Children', '2–11 years'], 'infants' => ['Infants', 'Under 2, on lap']] as $name => [$label, $hint])
                            <div class="stepper-row">
                                <div><div class="fw-semibold">{{ $label }}</div><div class="small text-muted">{{ $hint }}</div></div>
                                <div class="stepper">
                                    <button type="button" data-pax-btn="{{ $name }}:-" aria-label="Fewer {{ strtolower($label) }}"><i class="bi bi-dash"></i></button>
                                    <output data-pax-out="{{ $name }}" aria-live="polite">{{ (int) $v[$name] }}</output>
                                    <button type="button" data-pax-btn="{{ $name }}:+" aria-label="More {{ strtolower($label) }}"><i class="bi bi-plus"></i></button>
                                </div>
                                <input type="hidden" name="{{ $name }}" value="{{ (int) $v[$name] }}">
                            </div>
                        @endforeach
                        <div class="pt-2 mt-1 border-top">
                            <label class="form-label" for="sfClass{{ $compact ? 'C' : '' }}">Travel class</label>
                            <select class="form-select" name="class" id="sfClass{{ $compact ? 'C' : '' }}">
                                @foreach (\App\Enums\TravelClass::cases() as $c)
                                    <option value="{{ $c->value }}" @selected($v['class'] === $c->value)>{{ $c->label() }}</option>
                                @endforeach
                            </select>
                            <p class="small text-muted mb-0 mt-2">Up to {{ config('booking.max_passengers') }} seated passengers. Each infant travels with an adult.</p>
                        </div>
                    </div>
                </div>
            </div>
            @foreach (['adults', 'infants'] as $f)
                @if ($errs->has($f))<div class="invalid-feedback d-block">{{ $errs->first($f) }}</div>@endif
            @endforeach
        </div>
    </div>
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mt-3">
        <p class="small text-muted mb-0"><i class="bi bi-info-circle me-1"></i>Fares shown per adult, before taxes and fees.</p>
        <button type="submit" class="btn btn-primary btn-lg px-4"><i class="bi bi-search me-2"></i>Search flights</button>
    </div>
</form>
