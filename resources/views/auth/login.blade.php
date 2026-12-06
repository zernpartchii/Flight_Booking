@extends('layouts.site')

@section('title', 'Log in')

@section('content')
    <div class="auth-wrap">
        <div class="container">
            <div class="card auth-card">
                <div class="card-body">
                    <h1 class="h3 mb-1">Welcome back</h1>
                    <p class="text-muted">Log in to book flights and manage your trips.</p>
                    @if (session('url.intended') && str_contains(session('url.intended'), '/booking'))
                        <div class="alert alert-info small"><i class="bi bi-info-circle"></i><div>Log in or create an account to continue your booking. Your flight selection is saved.</div></div>
                    @endif
                    <form method="POST" action="{{ route('login') }}" class="needs-validation d-grid gap-3" novalidate data-loading="Logging in…">
                        @csrf
                        <div>
                            <label class="form-label" for="email">Email address</label>
                            <input type="email" class="form-control @error('email') is-invalid @enderror" id="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="email">
                            <div class="invalid-feedback">{{ $errors->first('email') ?: 'Enter your email address.' }}</div>
                        </div>
                        <div>
                            <div class="d-flex justify-content-between"><label class="form-label" for="password">Password</label><a href="{{ route('password.request') }}" class="small">Forgot password?</a></div>
                            <input type="password" class="form-control" id="password" name="password" required autocomplete="current-password">
                            <div class="invalid-feedback">Enter your password.</div>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="remember" id="remember" value="1">
                            <label class="form-check-label" for="remember">Keep me logged in</label>
                        </div>
                        <button class="btn btn-primary btn-lg">Log in</button>
                    </form>
                    <p class="text-center small text-muted mt-4 mb-0">New here? <a href="{{ route('register') }}" class="fw-semibold">Create an account</a></p>
                </div>
            </div>
        </div>
    </div>
@endsection
