<nav class="list-group account-nav surface p-2" aria-label="Account">
    <a href="{{ route('account') }}" class="list-group-item list-group-item-action {{ request()->routeIs('account') ? 'active' : '' }}"><i class="bi bi-grid"></i>Overview</a>
    <a href="{{ route('bookings.index') }}" class="list-group-item list-group-item-action {{ request()->routeIs('bookings.*') ? 'active' : '' }}"><i class="bi bi-ticket-perforated"></i>My bookings</a>
    <a href="{{ route('account') }}#appointments" class="list-group-item list-group-item-action"><i class="bi bi-calendar-event"></i>Appointments</a>
    <a href="{{ route('account.profile') }}" class="list-group-item list-group-item-action {{ request()->routeIs('account.profile') ? 'active' : '' }}"><i class="bi bi-person"></i>Profile &amp; password</a>
    <form method="POST" action="{{ route('logout') }}">@csrf
        <button class="list-group-item list-group-item-action text-danger"><i class="bi bi-box-arrow-right"></i>Log out</button>
    </form>
</nav>
