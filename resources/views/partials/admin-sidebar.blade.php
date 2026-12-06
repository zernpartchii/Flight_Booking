@php
    $groups = [
        'Overview' => [
            ['admin.dashboard', 'Dashboard', 'speedometer2', 'admin.dashboard', null],
        ],
        'Operations' => [
            ['admin.flights.index', 'Flights', 'airplane', 'admin.flights.*', null],
            ['admin.schedules.index', 'Flight Schedules', 'calendar3', 'admin.schedules.*', null],
            ['admin.bookings.index', 'Bookings', 'ticket-perforated', 'admin.bookings.*', 'bookings'],
            ['admin.payments.index', 'Payments', 'cash-coin', 'admin.payments.*', 'payments'],
            ['admin.appointments.index', 'Appointments', 'calendar-event', 'admin.appointments.*', 'appointments'],
            ['admin.slots.index', 'Appointment Slots', 'clock', 'admin.slots.*', null],
        ],
        'Records' => [
            ['admin.customers.index', 'Customers', 'people', 'admin.customers.*', null],
            ['admin.airlines.index', 'Airlines', 'building', 'admin.airlines.*', null],
            ['admin.airports.index', 'Airports', 'geo-alt', 'admin.airports.*', null],
            ['admin.messages.index', 'Messages', 'envelope', 'admin.messages.*', 'messages'],
        ],
        'Insights' => [
            ['admin.reports.index', 'Reports & Analytics', 'bar-chart-line', 'admin.reports.*', null],
            ['admin.account', 'Settings', 'gear', 'admin.account*', null],
        ],
    ];
@endphp
<aside class="admin-sidebar offcanvas-lg offcanvas-start" tabindex="-1" id="adminSidebar" aria-label="Admin navigation">
    <div class="d-flex align-items-center justify-content-between">
        <a href="{{ route('admin.dashboard') }}" class="sb-brand flex-grow-1">
            <span class="brand-logo"><img src="{{ asset('assets/images/airtic.png') }}" alt=""></span>
            <span>{{ config('booking.company.name') }}<small>Admin console</small></span>
        </a>
        <button type="button" class="btn-close btn-close-white me-3 d-lg-none" data-bs-dismiss="offcanvas" data-bs-target="#adminSidebar" aria-label="Close menu"></button>
    </div>
    <nav class="sb-nav">
        @foreach ($groups as $group => $links)
            <div class="sb-label">{{ $group }}</div>
            @foreach ($links as [$route, $label, $icon, $pattern, $count])
                <a href="{{ route($route) }}" class="sb-link {{ request()->routeIs($pattern) ? 'active' : '' }}" @if (request()->routeIs($pattern)) aria-current="page" @endif>
                    <i class="bi bi-{{ $icon }}"></i>
                    <span>{{ $label }}</span>
                    @if ($count && ($adminCounts[$count] ?? 0) > 0)
                        <span class="sb-count">{{ $adminCounts[$count] }}</span>
                    @endif
                </a>
            @endforeach
        @endforeach
    </nav>
    <div class="sb-footer">
        <a href="{{ route('home') }}" class="text-white-50 text-decoration-none" target="_blank" rel="noopener"><i class="bi bi-box-arrow-up-right me-1"></i> Open customer website</a>
    </div>
</aside>
