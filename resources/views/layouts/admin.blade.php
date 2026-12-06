<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>@yield('title', 'Dashboard') · Admin · {{ config('booking.company.name') }}</title>
    <link rel="icon" href="{{ asset('assets/images/airtic.png') }}" type="image/png">
    <link rel="stylesheet" href="{{ asset('assets/css/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/icon/font/bootstrap-icons.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/app.css') }}?v=1">
    @stack('head')
</head>
<body class="admin-body">
    <a class="visually-hidden-focusable position-absolute top-0 start-0 m-2 btn btn-primary" style="z-index:2000" href="#main">Skip to content</a>

    @include('partials.admin-sidebar')

    <div class="admin-main">
        <header class="admin-topbar">
            <button class="btn btn-light btn-icon d-lg-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#adminSidebar" aria-controls="adminSidebar" aria-label="Open menu">
                <i class="bi bi-list fs-5"></i>
            </button>
            <div class="min-w-0 flex-grow-1">
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Admin</a></li>
                        @yield('breadcrumbs')
                    </ol>
                </nav>
                <h1 class="page-title text-truncate">@yield('title', 'Dashboard')</h1>
            </div>

            <form class="topbar-search d-none d-md-block flex-grow-1" action="{{ route('admin.bookings.index') }}" role="search">
                <div class="input-icon">
                    <i class="bi bi-search"></i>
                    <input type="search" name="q" class="form-control form-control-sm py-2" placeholder="Find booking ref, email…" aria-label="Search bookings" value="{{ request()->routeIs('admin.bookings.index') ? request('q') : '' }}">
                </div>
            </form>

            <div class="dropdown">
                <button class="btn btn-light btn-icon position-relative" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Notifications ({{ $adminAlertTotal }})">
                    <i class="bi bi-bell"></i>
                    @if ($adminAlertTotal > 0)
                        <span class="notif-dot">{{ $adminAlertTotal > 99 ? '99+' : $adminAlertTotal }}</span>
                    @endif
                </button>
                <div class="dropdown-menu dropdown-menu-end p-0" style="width: 20rem;">
                    <div class="px-3 py-2 border-bottom fw-semibold">Needs attention</div>
                    @php
                        $alerts = [
                            ['payments', 'Payments to verify', 'admin.payments.index', 'cash-coin', 'tone-info'],
                            ['bookings', 'Pending bookings', 'admin.bookings.index', 'hourglass-split', 'tone-warning'],
                            ['appointments', 'Appointment requests', 'admin.appointments.index', 'calendar-event', 'tone-violet'],
                            ['messages', 'Unread messages', 'admin.messages.index', 'envelope', 'tone-primary'],
                        ];
                    @endphp
                    @foreach ($alerts as [$key, $label, $route, $icon, $tone])
                        @php $params = match ($key) { 'bookings' => ['status' => 'pending'], 'appointments' => ['status' => 'pending'], 'messages' => ['filter' => 'unread'], default => [] }; @endphp
                        <a class="dropdown-item notif-item py-2" href="{{ route($route, $params) }}">
                            <span class="ni-icon {{ $tone }}"><i class="bi bi-{{ $icon }}"></i></span>
                            <span class="flex-grow-1">{{ $label }}</span>
                            <span class="badge {{ $adminCounts[$key] ? 'text-bg-danger' : 'text-bg-light' }} rounded-pill">{{ $adminCounts[$key] }}</span>
                        </a>
                    @endforeach
                </div>
            </div>

            <div class="dropdown">
                <button class="btn btn-light d-flex align-items-center gap-2 py-1 ps-1 pe-2 rounded-pill" data-bs-toggle="dropdown" aria-expanded="false">
                    <span class="avatar">{{ auth()->user()->initials() }}</span>
                    <span class="d-none d-xl-inline small fw-semibold">{{ auth()->user()->name }}</span>
                    <i class="bi bi-chevron-down small text-muted"></i>
                </button>
                <ul class="dropdown-menu dropdown-menu-end">
                    <li class="px-3 py-2 small text-muted border-bottom mb-1">{{ auth()->user()->email }}</li>
                    <li><a class="dropdown-item" href="{{ route('admin.account') }}"><i class="bi bi-gear me-2"></i>Account settings</a></li>
                    <li><a class="dropdown-item" href="{{ route('home') }}" target="_blank" rel="noopener"><i class="bi bi-box-arrow-up-right me-2"></i>View website</a></li>
                    <li><hr class="dropdown-divider"></li>
                    <li>
                        <form method="POST" action="{{ route('logout') }}">@csrf
                            <button class="dropdown-item text-danger"><i class="bi bi-box-arrow-right me-2"></i>Log out</button>
                        </form>
                    </li>
                </ul>
            </div>
        </header>

        <main id="main" class="admin-content">
            @yield('content')
        </main>
    </div>

    @include('partials.toasts')
    @include('partials.confirm-modal')

    <script src="{{ asset('assets/js/bootstrap.bundle.min.js') }}"></script>
    <script src="{{ asset('assets/js/app.js') }}?v=1"></script>
    @stack('scripts')
</body>
</html>
