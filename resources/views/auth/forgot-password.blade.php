@extends('layouts.site')

@section('title', 'Reset your password')

@section('content')
    <div class="auth-wrap">
        <div class="container">
            <div class="card auth-card">
                <div class="card-body">
                    <span class="feature-icon mb-3"><i class="bi bi-key"></i></span>
                    <h1 class="h3 mb-1">Forgot your password?</h1>
                    <p class="text-muted">Enter your email and we'll send you a link to choose a new one.</p>
                    <form method="POST" action="{{ route('password.email') }}" class="needs-validation d-grid gap-3" novalidate data-loading="Sending link…">
                        @csrf
                        <div>
                            <label class="form-label" for="email">Email address</label>
                            <input type="email" class="form-control @error('email') is-invalid @enderror" id="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="email">
                            <div class="invalid-feedback">{{ $errors->first('email') ?: 'Enter a valid email address.' }}</div>
                        </div>
                        <button class="btn btn-primary btn-lg">Email reset link</button>
                    </form>
                    <p class="text-center small text-muted mt-4 mb-0"><a href="{{ route('login') }}"><i class="bi bi-arrow-left me-1"></i>Back to log in</a></p>
                </div>
            </div>
        </div>
    </div>
@endsection
