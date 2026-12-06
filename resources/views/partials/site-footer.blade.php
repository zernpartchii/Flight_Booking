<footer class="site-footer">
    <div class="container">
        <div class="row g-4">
            <div class="col-lg-4">
                <a href="{{ route('home') }}" class="d-inline-flex align-items-center gap-2 text-white fw-bold fs-5 mb-3">
                    <span class="brand-logo"><img src="{{ asset('assets/images/airtic.png') }}" alt=""></span>
                    {{ config('booking.company.name') }}
                </a>
                <p class="mb-0">Search flights, compare fares and request bookings online, or book an appointment and let our travel team arrange your trip.</p>
            </div>
            <div class="col-6 col-lg-2">
                <h4>Travel</h4>
                <ul>
                    <li><a href="{{ route('flights.search') }}">Book a flight</a></li>
                    <li><a href="{{ route('bookings.index') }}">My bookings</a></li>
                    <li><a href="{{ route('appointments.create') }}">Book an appointment</a></li>
                    <li><a href="{{ route('appointments.lookup') }}">Manage an appointment</a></li>
                </ul>
            </div>
            <div class="col-6 col-lg-2">
                <h4>Company</h4>
                <ul>
                    <li><a href="{{ route('about') }}">About us</a></li>
                    <li><a href="{{ route('contact') }}">Contact &amp; feedback</a></li>
                    <li><a href="{{ route('home') }}#faq">FAQ</a></li>
                    <li><a href="{{ route('admin.login') }}">Staff login</a></li>
                </ul>
            </div>
            <div class="col-lg-4">
                <h4>Get in touch</h4>
                <ul>
                    <li><i class="bi bi-envelope me-2"></i><a href="mailto:{{ config('booking.company.email') }}">{{ config('booking.company.email') }}</a></li>
                    <li><i class="bi bi-telephone me-2"></i>{{ config('booking.company.phone') }}</li>
                    <li><i class="bi bi-geo-alt me-2"></i>{{ config('booking.company.address') }}</li>
                    <li><i class="bi bi-clock me-2"></i>{{ config('booking.company.hours') }}</li>
                </ul>
            </div>
        </div>
        <div class="footer-bottom d-flex flex-wrap justify-content-between gap-2">
            <span>&copy; {{ date('Y') }} {{ config('booking.company.name') }}. All rights reserved.</span>
            <span>Prices in {{ config('booking.currency') }}. Bookings are confirmed only after payment is verified.</span>
        </div>
    </div>
</footer>
