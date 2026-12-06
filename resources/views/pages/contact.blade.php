@extends('layouts.site')

@section('title', 'Contact Us')

@section('content')
    <section class="page-hero">
        <div class="container">
            <nav aria-label="breadcrumb"><ol class="breadcrumb"><li class="breadcrumb-item"><a href="{{ route('home') }}">Home</a></li><li class="breadcrumb-item active" aria-current="page">Contact</li></ol></nav>
            <h1>Contact &amp; feedback</h1>
            <p>Questions about a booking, or feedback on your trip? We'd love to hear from you.</p>
        </div>
    </section>

    <div class="container py-5">
        <div class="row g-4">
            <div class="col-lg-4 d-grid gap-3 align-content-start">
                @foreach ([
                    ['envelope', 'Email', config('booking.company.email'), 'mailto:' . config('booking.company.email')],
                    ['telephone', 'Phone', config('booking.company.phone'), null],
                    ['geo-alt', 'Office', config('booking.company.address'), null],
                    ['clock', 'Hours', config('booking.company.hours'), null],
                ] as [$icon, $label, $value, $href])
                    <div class="surface p-3 d-flex gap-3 align-items-center">
                        <span class="feature-icon"><i class="bi bi-{{ $icon }}"></i></span>
                        <div><div class="small-caps">{{ $label }}</div>@if ($href)<a href="{{ $href }}" class="fw-semibold">{{ $value }}</a>@else<div class="fw-semibold text-dark">{{ $value }}</div>@endif</div>
                    </div>
                @endforeach
                <div class="surface p-3 small text-muted">
                    <strong class="text-dark d-block mb-1">Have a booking?</strong>
                    Include your booking reference (e.g. FBXXXXXX) so we can help faster. You can also manage bookings in <a href="{{ route('bookings.index') }}">My Bookings</a>.
                </div>
            </div>
            <div class="col-lg-8">
                <div class="card">
                    <div class="card-body p-4">
                        <h2 class="h5 mb-3">Send us a message</h2>
                        <form method="POST" action="{{ route('contact.store') }}" class="needs-validation row g-3" novalidate data-loading="Sending…">
                            @csrf
                            <div class="col-md-6">
                                <label class="form-label required" for="ctName">Name</label>
                                <input type="text" class="form-control @error('name') is-invalid @enderror" id="ctName" name="name" value="{{ old('name', $user?->name) }}" required maxlength="255" autocomplete="name">
                                <div class="invalid-feedback">{{ $errors->first('name') ?: 'Enter your name.' }}</div>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label required" for="ctEmail">Email</label>
                                <input type="email" class="form-control @error('email') is-invalid @enderror" id="ctEmail" name="email" value="{{ old('email', $user?->email) }}" required autocomplete="email">
                                <div class="invalid-feedback">{{ $errors->first('email') ?: 'Enter a valid email address.' }}</div>
                            </div>
                            <div class="col-md-8">
                                <label class="form-label" for="ctSubject">Subject</label>
                                <input type="text" class="form-control @error('subject') is-invalid @enderror" id="ctSubject" name="subject" value="{{ old('subject') }}" maxlength="150">
                                <div class="invalid-feedback">{{ $errors->first('subject') }}</div>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label" for="ctRating">Rate your experience</label>
                                <select class="form-select" id="ctRating" name="rating">
                                    <option value="">No rating</option>
                                    @for ($r = 5; $r >= 1; $r--)
                                        <option value="{{ $r }}" @selected((string) old('rating') === (string) $r)>{{ str_repeat('★', $r) }} ({{ $r }})</option>
                                    @endfor
                                </select>
                            </div>
                            <div class="col-12">
                                <label class="form-label required" for="ctMessage">Message</label>
                                <textarea class="form-control @error('message') is-invalid @enderror" id="ctMessage" name="message" rows="6" required minlength="10" maxlength="2000">{{ old('message') }}</textarea>
                                <div class="invalid-feedback">{{ $errors->first('message') ?: 'Write at least 10 characters.' }}</div>
                            </div>
                            <div class="col-12 d-flex flex-wrap justify-content-between align-items-center gap-2">
                                <span class="small text-muted">Rated feedback may be shown on our homepage (first name only).</span>
                                <button class="btn btn-primary btn-lg"><i class="bi bi-send me-2"></i>Send message</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
