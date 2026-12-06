<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>Admin login · {{ config('booking.company.name') }}</title>
    <link rel="icon" href="{{ asset('assets/images/airtic.png') }}" type="image/png">
    <link rel="stylesheet" href="{{ asset('assets/css/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/icon/font/bootstrap-icons.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/app.css') }}?v=1">
</head>
<body style="background: linear-gradient(160deg, var(--fb-navy) 0%, var(--fb-navy-2) 60%, var(--fb-primary-700) 100%); min-height: 100vh;">
    <main class="container d-flex align-items-center justify-content-center py-5" style="min-height: 100vh;">
        <div class="w-100" style="max-width: 26rem;">
            <div class="text-center mb-4">
                <span class="brand-logo mb-3" style="width:3.25rem;height:3.25rem;border-radius:1rem"><img src="{{ asset('assets/images/airtic.png') }}" alt=""></span>
                <h1 class="h4 text-white mb-1">{{ config('booking.company.name') }}</h1>
                <p class="text-white-50 small mb-0">Admin console</p>
            </div>
            <div class="card border-0 shadow-lg">
                <div class="card-body p-4">
                    <h2 class="h5 mb-3">Sign in to continue</h2>
                    <form method="POST" action="{{ route('admin.login') }}" class="needs-validation d-grid gap-3" novalidate data-loading="Signing in…">
                        @csrf
                        <div>
                            <label class="form-label" for="email">Email address</label>
                            <div class="input-icon">
                                <i class="bi bi-envelope"></i>
                                <input type="email" class="form-control @error('email') is-invalid @enderror" id="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username">
                            </div>
                            @error('email')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                        </div>
                        <div>
                            <label class="form-label" for="password">Password</label>
                            <div class="input-icon">
                                <i class="bi bi-lock"></i>
                                <input type="password" class="form-control" id="password" name="password" required autocomplete="current-password">
                            </div>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="remember" id="remember" value="1">
                            <label class="form-check-label" for="remember">Keep me signed in</label>
                        </div>
                        <button class="btn btn-primary btn-lg">Sign in</button>
                    </form>
                </div>
            </div>
            <p class="text-center mt-4 mb-0"><a href="{{ route('home') }}" class="text-white-50 small text-decoration-none"><i class="bi bi-arrow-left me-1"></i>Back to website</a></p>
        </div>
    </main>
    @include('partials.toasts')
    <script src="{{ asset('assets/js/bootstrap.bundle.min.js') }}"></script>
    <script src="{{ asset('assets/js/app.js') }}?v=1"></script>
</body>
</html>
