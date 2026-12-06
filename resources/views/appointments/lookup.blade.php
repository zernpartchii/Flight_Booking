@extends('layouts.site')

@section('title', 'Manage your appointment')

@section('content')
    <div class="auth-wrap">
        <div class="container">
            <div class="card auth-card">
                <div class="card-body">
                    <span class="feature-icon mb-3"><i class="bi bi-calendar-check"></i></span>
                    <h1 class="h3">Manage your appointment</h1>
                    <p class="text-muted">Enter the reference you received and the email you used to book.</p>
                    <form method="POST" action="{{ route('appointments.lookup.submit') }}" class="needs-validation d-grid gap-3" novalidate data-loading="Finding…">
                        @csrf
                        <div>
                            <label class="form-label required" for="luRef">Appointment reference</label>
                            <input type="text" class="form-control text-uppercase ref-code @error('reference') is-invalid @enderror" id="luRef" name="reference" value="{{ old('reference') }}" required maxlength="12" placeholder="APXXXXXX">
                            <div class="invalid-feedback">{{ $errors->first('reference') ?: 'Enter your reference.' }}</div>
                        </div>
                        <div>
                            <label class="form-label required" for="luEmail">Email address</label>
                            <input type="email" class="form-control @error('email') is-invalid @enderror" id="luEmail" name="email" value="{{ old('email') }}" required autocomplete="email">
                            <div class="invalid-feedback">{{ $errors->first('email') ?: 'Enter a valid email address.' }}</div>
                        </div>
                        <button class="btn btn-primary btn-lg">Find appointment</button>
                    </form>
                    <p class="small text-muted mt-3 mb-0">Need a new one? <a href="{{ route('appointments.create') }}">Schedule an appointment</a>.</p>
                </div>
            </div>
        </div>
    </div>
@endsection
