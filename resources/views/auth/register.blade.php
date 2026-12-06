@extends('layouts.site')

@section('title', 'Create an account')

@section('content')
    <div class="auth-wrap">
        <div class="container">
            <div class="card auth-card" style="max-width: 34rem;">
                <div class="card-body">
                    <h1 class="h3 mb-1">Create your account</h1>
                    <p class="text-muted">Book flights, track payments and manage your trips in one place.</p>
                    <form method="POST" action="{{ route('register') }}" class="needs-validation row g-3" novalidate data-loading="Creating account…">
                        @csrf
                        <div class="col-12">
                            <label class="form-label required" for="name">Full name</label>
                            <input type="text" class="form-control @error('name') is-invalid @enderror" id="name" name="name" value="{{ old('name') }}" required maxlength="255" autofocus autocomplete="name">
                            <div class="invalid-feedback">{{ $errors->first('name') ?: 'Enter your name.' }}</div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label required" for="email">Email address</label>
                            <input type="email" class="form-control @error('email') is-invalid @enderror" id="email" name="email" value="{{ old('email') }}" required autocomplete="email">
                            <div class="invalid-feedback">{{ $errors->first('email') ?: 'Enter a valid email address.' }}</div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="phone">Contact number</label>
                            <input type="tel" class="form-control @error('phone') is-invalid @enderror" id="phone" name="phone" value="{{ old('phone') }}" pattern="^\+?[0-9\s\-()]{7,20}$" placeholder="+63 917 123 4567" autocomplete="tel">
                            <div class="invalid-feedback">{{ $errors->first('phone') ?: 'Enter a valid contact number.' }}</div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label required" for="password">Password</label>
                            <input type="password" class="form-control @error('password') is-invalid @enderror" id="password" name="password" required minlength="8" autocomplete="new-password">
                            <div class="invalid-feedback">{{ $errors->first('password') ?: 'Use at least 8 characters.' }}</div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label required" for="password_confirmation">Confirm password</label>
                            <input type="password" class="form-control" id="password_confirmation" name="password_confirmation" required data-match="password" autocomplete="new-password">
                            <div class="invalid-feedback">Passwords do not match.</div>
                        </div>
                        <div class="col-12"><p class="form-text mt-n2 mb-0">Use 8+ characters with letters and numbers.</p></div>
                        <div class="col-12">
                            <div class="form-check">
                                <input class="form-check-input @error('terms') is-invalid @enderror" type="checkbox" name="terms" id="terms" value="1" required>
                                <label class="form-check-label small" for="terms">I agree that my details will be used to process my bookings and contact me about them.</label>
                                <div class="invalid-feedback">{{ $errors->first('terms') ?: 'Please accept to continue.' }}</div>
                            </div>
                        </div>
                        <div class="col-12 d-grid"><button class="btn btn-primary btn-lg">Create account</button></div>
                    </form>
                    <p class="text-center small text-muted mt-4 mb-0">Already have an account? <a href="{{ route('login') }}" class="fw-semibold">Log in</a></p>
                </div>
            </div>
        </div>
    </div>
@endsection
