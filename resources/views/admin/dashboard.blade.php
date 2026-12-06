@extends('layouts.admin')

@section('title', 'Dashboard')

@section('content')
    <x-page-header subtitle="Overview of flights, bookings and appointments as of {{ now()->format('l, F j, g:i A') }}.">
        <a href="{{ route('admin.reports.index') }}" class="btn btn-light"><i class="bi bi-bar-chart-line me-1"></i>Reports</a>
        <a href="{{ route('admin.schedules.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i>Add schedule</a>
    </x-page-header>

    @if ($metrics['payments_to_verify'] > 0)
        <div class="alert alert-info d-flex align-items-center">
            <i class="bi bi-cash-coin"></i>
            <div class="flex-grow-1"><strong>{{ $metrics['payments_to_verify'] }} {{ \Illuminate\Support\Str::plural('payment', $metrics['payments_to_verify']) }}</strong> waiting for verification. Bookings are confirmed once their payment is verified.</div>
            <a href="{{ route('admin.payments.index') }}" class="btn btn-sm btn-primary">Review</a>
        </div>
    @endif

    <div class="row g-3 mb-4">
        <div class="col-6 col-xl-3"><x-stat-card icon="airplane" label="Total flights" :value="number_format($metrics['flights'])" :hint="$metrics['active_flights'] . ' active'" :href="route('admin.flights.index')" /></div>
        <div class="col-6 col-xl-3"><x-stat-card icon="calendar3" label="Departures (next 7 days)" :value="number_format($metrics['upcoming'])" tone="info" :href="route('admin.schedules.index')" /></div>
        <div class="col-6 col-xl-3"><x-stat-card icon="ticket-perforated" label="Total bookings" :value="number_format($metrics['bookings'])" tone="violet" :href="route('admin.bookings.index')" /></div>
        <div class="col-6 col-xl-3"><x-stat-card icon="cash-stack" label="Revenue this month" :value="\App\Support\Money::format($metrics['revenue_month'], false)" hint="Verified payments" tone="success" :href="route('admin.payments.index', ['status' => 'verified'])" /></div>
        <div class="col-6 col-xl-3"><x-stat-card icon="hourglass-split" label="Pending bookings" :value="number_format($metrics['pending'])" tone="warning" :href="route('admin.bookings.index', ['status' => 'pending'])" /></div>
        <div class="col-6 col-xl-3"><x-stat-card icon="check2-circle" label="Confirmed bookings" :value="number_format($metrics['confirmed'])" tone="success" :href="route('admin.bookings.index', ['status' => 'confirmed'])" /></div>
        <div class="col-6 col-xl-3"><x-stat-card icon="people" label="Customers" :value="number_format($metrics['customers'])" tone="secondary" :href="route('admin.customers.index')" /></div>
        <div class="col-6 col-xl-3"><x-stat-card icon="calendar-event" label="Upcoming appointments" :value="number_format($metrics['appointments'])" tone="violet" :href="route('admin.appointments.index')" /></div>
    </div>

    <div class="row g-4 mb-4">
        <div class="col-xl-8">
            <div class="card h-100">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h2 class="card-title">Bookings, last 30 days</h2>
                    <span class="small text-muted">{{ number_format($trend->sum()) }} total</span>
                </div>
                <div class="card-body">
                    @if ($trend->sum() > 0)
                        <div class="chart-box"><canvas id="trendChart" aria-label="Bookings per day for the last 30 days" role="img"></canvas></div>
                    @else
                        <x-empty-state icon="graph-up" title="No bookings in the last 30 days"><p>The trend appears here as customers book.</p></x-empty-state>
                    @endif
                </div>
            </div>
        </div>
        <div class="col-xl-4">
            <div class="card h-100">
                <div class="card-header"><h2 class="card-title">Booking status</h2></div>
                <div class="card-body">
                    @if ($statusDistribution->sum() > 0)
                        <div class="chart-box sm"><canvas id="statusChart" aria-label="Bookings by status" role="img"></canvas></div>
                    @else
                        <x-empty-state icon="pie-chart" title="No bookings yet" />
                    @endif
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4 mb-4">
        <div class="col-xl-8">
            <div class="card card-table h-100">
                <div class="card-header">
                    <h2 class="card-title">Recent bookings</h2>
                    <a href="{{ route('admin.bookings.index') }}" class="small fw-semibold">View all</a>
                </div>
                @if ($recent->isEmpty())
                    <x-empty-state icon="ticket-perforated" title="No bookings yet"><p>New booking requests will appear here.</p></x-empty-state>
                @else
                    <div class="table-responsive">
                        <table class="table table-modern table-stack">
                            <thead><tr><th>Reference</th><th>Customer</th><th>Route</th><th>Departure</th><th>Total</th><th>Status</th></tr></thead>
                            <tbody>
                                @foreach ($recent as $b)
                                    <tr>
                                        <td data-label="Reference"><a href="{{ route('admin.bookings.show', $b) }}" class="ref-code">{{ $b->reference }}</a><div class="cell-sub">{{ $b->created_at->diffForHumans() }}</div></td>
                                        <td data-label="Customer"><span class="cell-title">{{ $b->user->name }}</span></td>
                                        <td data-label="Route">{{ $b->outbound->flight->routeLabel() }}@if ($b->return_schedule_id) <span class="cell-sub">(RT)</span>@endif</td>
                                        <td data-label="Departure">{{ $b->outbound->departs_at->format('M j, H:i') }}</td>
                                        <td data-label="Total" class="tabular">@money($b->total_amount)</td>
                                        <td data-label="Status"><x-badge :status="$b->status" /></td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </div>
        <div class="col-xl-4">
            <div class="card h-100">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h2 class="card-title">Appointment requests</h2>
                    <a href="{{ route('admin.appointments.index', ['status' => 'pending']) }}" class="small fw-semibold">View all</a>
                </div>
                @forelse ($pendingAppointments as $a)
                    <a href="{{ route('admin.appointments.show', $a) }}" class="d-flex gap-3 align-items-center px-3 py-2 border-bottom text-decoration-none text-body">
                        <span class="trip-date tone-violet" style="flex-basis:3.2rem;padding:.3rem 0"><span class="m d-block">{{ $a->slot->date->format('M') }}</span><span class="d d-block" style="font-size:1.1rem">{{ $a->slot->date->format('j') }}</span></span>
                        <span class="min-w-0"><span class="cell-title d-block text-truncate text-dark fw-semibold">{{ $a->name }}</span><span class="small text-muted">{{ $a->slot->timeLabel() }} · {{ $a->origin }} → {{ $a->destination }}</span></span>
                    </a>
                @empty
                    <x-empty-state icon="calendar-check" title="All caught up"><p>No appointment requests waiting for approval.</p></x-empty-state>
                @endforelse
            </div>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-xl-7">
            <div class="card card-table h-100">
                <div class="card-header">
                    <h2 class="card-title">Next departures</h2>
                    <a href="{{ route('admin.schedules.index') }}" class="small fw-semibold">All schedules</a>
                </div>
                @if ($departures->isEmpty())
                    <x-empty-state icon="airplane" title="No departures in the next 48 hours">
                        <a href="{{ route('admin.schedules.create') }}" class="btn btn-primary btn-sm">Add schedules</a>
                    </x-empty-state>
                @else
                    <div class="table-responsive">
                        <table class="table table-modern table-stack">
                            <thead><tr><th>Flight</th><th>Route</th><th>Departs</th><th>Seats booked</th></tr></thead>
                            <tbody>
                                @foreach ($departures as $s)
                                    @php $o = app(\App\Services\SeatInventory::class)->occupancy($s); @endphp
                                    <tr>
                                        <td data-label="Flight"><div class="d-flex align-items-center gap-2"><x-airline-mark :airline="$s->flight->airline" size="sm" /><span class="cell-title">{{ $s->flight->flight_number }}</span></div></td>
                                        <td data-label="Route">{{ $s->flight->routeLabel() }}</td>
                                        <td data-label="Departs">{{ $s->departs_at->format('D H:i') }} <x-badge :status="$s->status" class="ms-1" /></td>
                                        <td data-label="Seats booked" class="occupancy">
                                            <div class="small tabular mb-1">{{ $o['booked'] }} / {{ $o['capacity'] }}</div>
                                            <div class="progress" role="progressbar" aria-label="Occupancy" aria-valuenow="{{ $o['rate'] }}" aria-valuemin="0" aria-valuemax="100"><div class="progress-bar" style="width: {{ $o['rate'] }}%"></div></div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </div>
        <div class="col-xl-5">
            <div class="card h-100">
                <div class="card-header"><h2 class="card-title">Popular destinations</h2></div>
                <div class="card-body">
                    @if ($popular->isEmpty())
                        <x-empty-state icon="geo-alt" title="No booking data yet" />
                    @else
                        <div class="chart-box sm"><canvas id="destChart" aria-label="Most booked destinations" role="img"></canvas></div>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script src="{{ asset('assets/js/chart.js') }}"></script>
    <script>
        (function () {
            if (!window.Chart) return;
            Chart.defaults.font.family = getComputedStyle(document.body).fontFamily;
            Chart.defaults.color = '#64748b';
            const grid = { color: '#eef2f6' };

            const trend = document.getElementById('trendChart');
            if (trend) new Chart(trend, {
                type: 'line',
                data: { labels: @json($trend->keys()), datasets: [{ label: 'Bookings', data: @json($trend->values()), borderColor: '#1d4ed8', backgroundColor: 'rgba(29,78,216,.08)', fill: true, tension: .35, pointRadius: 2 }] },
                options: { maintainAspectRatio: false, plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true, ticks: { precision: 0 }, grid }, x: { grid: { display: false }, ticks: { maxTicksLimit: 10 } } } }
            });

            const status = document.getElementById('statusChart');
            if (status) new Chart(status, {
                type: 'doughnut',
                data: { labels: @json($statusDistribution->keys()), datasets: [{ data: @json($statusDistribution->values()), backgroundColor: ['#f59e0b', '#16a34a', '#dc2626', '#94a3b8'], borderWidth: 0 }] },
                options: { maintainAspectRatio: false, cutout: '68%', plugins: { legend: { position: 'bottom', labels: { boxWidth: 10, usePointStyle: true } } } }
            });

            const dest = document.getElementById('destChart');
            if (dest) new Chart(dest, {
                type: 'bar',
                data: { labels: @json($popular->map(fn ($p) => "{$p->city} ({$p->code})")), datasets: [{ label: 'Bookings', data: @json($popular->pluck('total')), backgroundColor: '#1d4ed8', borderRadius: 6, maxBarThickness: 22 }] },
                options: { indexAxis: 'y', maintainAspectRatio: false, plugins: { legend: { display: false } }, scales: { x: { beginAtZero: true, ticks: { precision: 0 }, grid }, y: { grid: { display: false } } } }
            });
        })();
    </script>
@endpush
