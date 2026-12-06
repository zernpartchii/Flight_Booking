<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="@yield('description', 'Search flights, compare fares and book your trip with ' . config('booking.company.name') . '.')">
    <title>@hasSection('title')@yield('title') · @endif{{ config('booking.company.name') }}</title>
    <link rel="icon" href="{{ asset('assets/images/airtic.png') }}" type="image/png">
    <link rel="stylesheet" href="{{ asset('assets/css/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/icon/font/bootstrap-icons.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/app.css') }}?v=1">
    @stack('head')
</head>
<body class="d-flex flex-column min-vh-100">
    <a class="visually-hidden-focusable position-absolute top-0 start-0 m-2 btn btn-primary" href="#main">Skip to content</a>

    @if (config('booking.demo_notice'))
        <div class="demo-banner"><i class="bi bi-info-circle me-1"></i>Demonstration data: the airlines and flights shown are fictional and for testing only.</div>
    @endif

    @include('partials.site-nav')

    <main id="main" class="flex-grow-1">
        @yield('content')
    </main>

    @include('partials.site-footer')
    @include('partials.toasts')
    @include('partials.confirm-modal')

    <script src="{{ asset('assets/js/bootstrap.bundle.min.js') }}"></script>
    <script src="{{ asset('assets/js/app.js') }}?v=1"></script>
    @stack('scripts')
</body>
</html>
