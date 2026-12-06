@php
    $links = [
        ['home', 'Home', 'home'],
        ['flights.search', 'Book a Flight', 'flights.*'],
        ['bookings.index', 'My Bookings', 'bookings.*'],
        ['appointments.create', 'Appointments', 'appointments.*'],
        ['about', 'About Us', 'about'],
        ['contact', 'Contact', 'contact'],
    ];
@endphp
<nav class="navbar navbar-expand-lg site-nav sticky-top py-2" aria-label="Main navigation">
    <div class="container">
        <a class="navbar-brand" href="{{ route('home') }}">
            <span class="brand-logo"><img src="{{ asset('assets/images/airtic.png') }}" alt=""></span>
            {{ config('booking.company.name') }}
        </a>
        <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#siteNav" aria-controls="siteNav" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="siteNav">
            <ul class="navbar-nav mx-auto mb-2 mb-lg-0 gap-lg-1">
                @foreach ($links as [$route, $label, $pattern])
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs($pattern) ? 'active' : '' }}" href="{{ route($route) }}" @if (request()->routeIs($pattern)) aria-current="page" @endif>{{ $label }}</a>
                    </li>
                @endforeach
            </ul>
            <div class="d-flex align-items-center gap-2 pb-2 pb-lg-0">
                @auth
                    <div class="dropdown">
                        <button class="btn btn-light d-flex align-items-center gap-2 py-1 ps-1 pe-3 rounded-pill" data-bs-toggle="dropdown" aria-expanded="false">
                            <span class="avatar">{{ auth()->user()->initials() }}</span>
                            <span class="fw-semibold small">{{ \Illuminate\Support\Str::words(auth()->user()->name, 1, '') }}</span>
                            <i class="bi bi-chevron-down small text-muted"></i>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li class="px-3 py-2 small text-muted border-bottom mb-1">{{ auth()->user()->email }}</li>
                            @if (auth()->user()->isAdmin())
                                <li><a class="dropdown-item" href="{{ route('admin.dashboard') }}"><i class="bi bi-speedometer2 me-2"></i>Admin dashboard</a></li>
                            @else
                                <li><a class="dropdown-item" href="{{ route('account') }}"><i class="bi bi-grid me-2"></i>My account</a></li>
                                <li><a class="dropdown-item" href="{{ route('bookings.index') }}"><i class="bi bi-ticket-perforated me-2"></i>My bookings</a></li>
                                <li><a class="dropdown-item" href="{{ route('account.profile') }}"><i class="bi bi-person me-2"></i>Profile &amp; password</a></li>
                            @endif
                            <li><hr class="dropdown-divider"></li>
                            <li>
                                <form method="POST" action="{{ route('logout') }}">@csrf
                                    <button class="dropdown-item text-danger"><i class="bi bi-box-arrow-right me-2"></i>Log out</button>
                                </form>
                            </li>
                        </ul>
                    </div>
                @else
                    <a href="{{ route('login') }}" class="btn btn-light">Log in</a>
                    <a href="{{ route('register') }}" class="btn btn-primary">Sign up</a>
                @endauth
            </div>
        </div>
    </div>
</nav>
