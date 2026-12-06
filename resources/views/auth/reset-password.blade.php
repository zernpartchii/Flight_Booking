@extends('layouts.site')

@section('title', 'Choose a new password')

@section('content')
    <div class="auth-wrap">
        <div class="container">
            <div class="card auth-card">
                <div class="card-body">
                    <h1 class="h3 mb-1">Choose a new password</h1>
                    <p class="text-muted">Use at least 8 characters with letters and numbers.</p>
                    <form method="POST" action="{{ route('password.update') }}" class="needs-validation d-grid gap-3" novalidate data-loading="Saving…">
                        @csrf
                        <input type="hidden" name="token" value="{{ $token }}">
                        <div>
                            <label class="form-label" for="email">Email address</label>
                            <input type="email" class="form-control @error('email') is-invalid @enderror" id="email" name="email" value="{{ old('email', $email) }}" required autocomplete="email">
                            <div class="invalid-feedback">{{ $errors->first('email') ?: 'Enter your email address.' }}</div>
                        </div>
                        <div>
                            <label class="form-label" for="password">New password</label>
                            <input type="password" class="form-control @error('password') is-invalid @enderror" id="password" name="password" required minlength="8" autocomplete="new-password">
                            <div class="invalid-feedback">{{ $errors->first('password') ?: 'Use at least 8 characters.' }}</div>
                        </div>
                        <div>
                            <label class="form-label" for="password_confirmation">Confirm new password</label>
                            <input type="password" class="form-control" id="password_confirmation" name="password_confirmation" required data-match="password" autocomplete="new-password">
                            <div class="invalid-feedback">Passwords do not match.</div>
                        </div>
                        <button class="btn btn-primary btn-lg">Reset password</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection
