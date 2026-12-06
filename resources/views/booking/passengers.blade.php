@extends('layouts.site')

@section('title', 'Passenger details')

@php
    $types = $selection->passengerTypes();
    $paxLabel = collect(['Adult' => $selection->adults, 'Child' => $selection->children, 'Infant' => $selection->infants])
        ->filter()->map(fn ($n, $t) => $n . ' ' . ($n > 1 ? ($t === 'Child' ? 'Children' : $t . 's') : $t))->implode(', ');
    $old = fn ($i, $field, $default = '') => old("passengers.$i.$field", $prefill['passengers'][$i][$field] ?? $default);
@endphp

@section('content')
    <section class="page-hero">
        <div class="container d-flex flex-wrap justify-content-between align-items-end gap-3">
            <div>
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item"><a href="{{ route('home') }}">Home</a></li>
                        <li class="breadcrumb-item"><a href="{{ route('flights.search', $selection->searchQuery()) }}">Flights</a></li>
                        <li class="breadcrumb-item active" aria-current="page">Passengers</li>
                    </ol>
                </nav>
                <h1>Who's travelling?</h1>
                <p>Enter each passenger's details exactly as they appear on their ID.</p>
            </div>
            <x-booking-steps :current="2" />
        </div>
    </section>

    <div class="container py-4">
        <div class="row g-4">
            <div class="col-lg-8">
                @if ($errors->any())
                    <div class="alert alert-danger" role="alert"><i class="bi bi-exclamation-triangle"></i><div><strong>Some details need your attention.</strong> Please check the highlighted fields below.</div></div>
                @endif

                <form method="POST" action="{{ route('booking.passengers.save') }}" class="needs-validation d-grid gap-4" novalidate data-loading="Saving…">
                    @csrf
                    @foreach ($selection->toQuery() as $k => $val)
                        <input type="hidden" name="selection[{{ $k }}]" value="{{ $val }}">
                    @endforeach

                    @foreach ($types as $i => $type)
                        <fieldset class="passenger-block">
                            <legend class="pb-head m-0 float-none w-auto fs-6">
                                <span class="pb-num">{{ $i + 1 }}</span>
                                <span><strong class="text-dark">Passenger {{ $i + 1 }}</strong> <span class="text-muted small">· {{ $type->label() }} ({{ $type->ageRule() }})</span></span>
                            </legend>
                            <div class="p-3 p-md-4">
                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <label class="form-label required" for="p{{ $i }}first">First name</label>
                                        <input type="text" class="form-control @error("passengers.$i.first_name") is-invalid @enderror" id="p{{ $i }}first" name="passengers[{{ $i }}][first_name]" value="{{ $old($i, 'first_name', $i === 0 ? \Illuminate\Support\Str::beforeLast($user->name, ' ') : '') }}" required maxlength="100" autocomplete="{{ $i === 0 ? 'given-name' : 'off' }}">
                                        <div class="invalid-feedback">{{ $errors->first("passengers.$i.first_name") ?: 'Enter the first name.' }}</div>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label required" for="p{{ $i }}last">Last name</label>
                                        <input type="text" class="form-control @error("passengers.$i.last_name") is-invalid @enderror" id="p{{ $i }}last" name="passengers[{{ $i }}][last_name]" value="{{ $old($i, 'last_name', $i === 0 && str_contains($user->name, ' ') ? \Illuminate\Support\Str::afterLast($user->name, ' ') : '') }}" required maxlength="100" autocomplete="{{ $i === 0 ? 'family-name' : 'off' }}">
                                        <div class="invalid-feedback">{{ $errors->first("passengers.$i.last_name") ?: 'Enter the last name.' }}</div>
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label required" for="p{{ $i }}dob">Date of birth</label>
                                        <input type="date" class="form-control @error("passengers.$i.date_of_birth") is-invalid @enderror" id="p{{ $i }}dob" name="passengers[{{ $i }}][date_of_birth]" value="{{ $old($i, 'date_of_birth') }}" required max="{{ today()->toDateString() }}" min="1900-01-02">
                                        <div class="invalid-feedback">{{ $errors->first("passengers.$i.date_of_birth") ?: 'Enter the date of birth.' }}</div>
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label" for="p{{ $i }}gender">Gender <span class="text-muted fw-normal">(optional)</span></label>
                                        <select class="form-select @error("passengers.$i.gender") is-invalid @enderror" id="p{{ $i }}gender" name="passengers[{{ $i }}][gender]">
                                            <option value="">Prefer not to say</option>
                                            @foreach (['male' => 'Male', 'female' => 'Female', 'other' => 'Other'] as $gv => $gl)
                                                <option value="{{ $gv }}" @selected($old($i, 'gender') === $gv)>{{ $gl }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label" for="p{{ $i }}nat">Nationality <span class="text-muted fw-normal">(optional)</span></label>
                                        <input type="text" class="form-control @error("passengers.$i.nationality") is-invalid @enderror" id="p{{ $i }}nat" name="passengers[{{ $i }}][nationality]" value="{{ $old($i, 'nationality', 'Filipino') }}" maxlength="60" list="nationalities">
                                        <div class="invalid-feedback">{{ $errors->first("passengers.$i.nationality") }}</div>
                                    </div>
                                </div>
                            </div>
                        </fieldset>
                    @endforeach
                    <datalist id="nationalities">
                        @foreach (['Filipino', 'American', 'Australian', 'British', 'Canadian', 'Chinese', 'Indian', 'Indonesian', 'Japanese', 'Korean', 'Malaysian', 'Singaporean', 'Thai', 'Vietnamese'] as $n)<option value="{{ $n }}">@endforeach
                    </datalist>

                    <fieldset class="passenger-block">
                        <legend class="pb-head m-0 float-none w-auto fs-6">
                            <span class="pb-num"><i class="bi bi-envelope"></i></span>
                            <span><strong class="text-dark">Contact details</strong> <span class="text-muted small">· where we send booking updates</span></span>
                        </legend>
                        <div class="p-3 p-md-4 row g-3 m-0">
                            <div class="col-md-6 ps-md-0">
                                <label class="form-label required" for="contactEmail">Email address</label>
                                <input type="email" class="form-control @error('contact_email') is-invalid @enderror" id="contactEmail" name="contact_email" value="{{ old('contact_email', $prefill['contact_email'] ?? $user->email) }}" required autocomplete="email">
                                <div class="invalid-feedback">{{ $errors->first('contact_email') ?: 'Enter a valid email address.' }}</div>
                            </div>
                            <div class="col-md-6 pe-md-0">
                                <label class="form-label required" for="contactPhone">Contact number</label>
                                <input type="tel" class="form-control @error('contact_phone') is-invalid @enderror" id="contactPhone" name="contact_phone" value="{{ old('contact_phone', $prefill['contact_phone'] ?? $user->phone) }}" required pattern="^\+?[0-9\s\-()]{7,20}$" placeholder="+63 917 123 4567" autocomplete="tel">
                                <div class="invalid-feedback">{{ $errors->first('contact_phone') ?: 'Enter a valid contact number.' }}</div>
                            </div>
                        </div>
                    </fieldset>

                    <div class="d-flex flex-wrap justify-content-between gap-2">
                        <a href="{{ route('flights.search', $selection->searchQuery()) }}" class="btn btn-light"><i class="bi bi-arrow-left me-1"></i>Back to flights</a>
                        <button type="submit" class="btn btn-primary btn-lg">Continue to review <i class="bi bi-arrow-right ms-1"></i></button>
                    </div>
                </form>
            </div>
            <div class="col-lg-4">
                @include('partials.trip-summary', ['legs' => $selection->legs(), 'class' => $selection->class, 'quote' => $quote, 'paxLabel' => $paxLabel])
            </div>
        </div>
    </div>
@endsection
