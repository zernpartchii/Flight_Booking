@extends('layouts.admin')

@section('title', 'Reports & Analytics')
@section('breadcrumbs')<li class="breadcrumb-item active" aria-current="page">Reports</li>@endsection

@section('content')
    <div class="card mb-4">
        <div class="card-body">
            <form class="filter-bar" method="GET" aria-label="Report period">
                <div><label class="form-label small" for="rFrom">From</label><input type="date" id="rFrom" name="from" class="form-control" value="{{ $from->toDateString() }}"></div>
                <div><label class="form-label small" for="rTo">To</label><input type="date" id="rTo" name="to" class="form-control" value="{{ $to->toDateString() }}"></div>
                <div class="fb-actions">
                    <button class="btn btn-primary btn-sm">Apply</button>
                    <a href="{{ route('admin.reports.index', ['from' => now()->startOfMonth()->toDateString(), 'to' => now()->toDateString()]) }}" class="btn btn-light btn-sm">This month</a>
                    <a href="{{ route('admin.reports.index', ['from' => now()->startOfYear()->toDateString(), 'to' => now()->toDateString()]) }}" class="btn btn-light btn-sm">This year</a>
                    <a href="{{ route('admin.reports.export', ['from' => $from->toDateString(), 'to' => $to->toDateString()]) }}" class="btn btn-outline-primary btn-sm"><i class="bi bi-download me-1"></i>Export CSV</a>
                </div>
            </form>
            <p class="small text-muted mt-2 mb-0">Bookings are counted by the date they were made; revenue by the date the payment was verified. {{ $from->format('M j, Y') }} – {{ $to->format('M j, Y') }}.</p>
        </div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-6 col-xl-2"><x-stat-card icon="ticket-perforated" label="Bookings" :value="number_format($summary['total'])" /></div>
        <div class="col-6 col-xl-2"><x-stat-card icon="check2-circle" label="Confirmed" :value="number_format($summary['confirmed'])" tone="success" /></div>
        <div class="col-6 col-xl-2"><x-stat-card icon="people" label="Passengers" :value="number_format($summary['passengers'])" tone="info" /></div>
        <div class="col-6 col-xl-2"><x-stat-card icon="x-circle" label="Cancellation rate" :value="$summary['cancellation_rate'] . '%'" :hint="$summary['cancelled'] . ' cancelled'" tone="danger" /></div>
        <div class="col-6 col-xl-2"><x-stat-card icon="cash-stack" label="Revenue" :value="\App\Support\Money::format($summary['revenue'], false)" hint="Verified payments" tone="success" /></div>
        <div class="col-6 col-xl-2"><x-stat-card icon="arrow-counterclockwise" label="Refunded" :value="\App\Support\Money::format($summary['refunded'], false)" tone="secondary" /></div>
    </div>

    <div class="row g-4 mb-4">
        <div class="col-xl-8">
            <div class="card h-100">
                <div class="card-header"><h2 class="card-title">Bookings and revenue by month</h2></div>
                <div class="card-body">
                    @if ($summary['total'] || $summary['revenue'])
                        <div class="chart-box"><canvas id="monthChart" role="img" aria-label="Bookings and revenue per month"></canvas></div>
                    @else
                        <x-empty-state icon="bar-chart" title="No bookings in this period" />
                    @endif
                </div>
            </div>
        </div>
        <div class="col-xl-4">
            <div class="card h-100">
                <div class="card-header"><h2 class="card-title">Bookings by status</h2></div>
                <div class="card-body">
                    @if ($summary['total'])
                        <div class="chart-box sm"><canvas id="statusChart" role="img" aria-label="Bookings by status"></canvas></div>
                    @else
                        <x-empty-state icon="pie-chart" title="No data" />
                    @endif
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-xl-5">
            <div class="card card-table h-100">
                <div class="card-header"><h2 class="card-title">Most popular destinations</h2></div>
                @if ($destinations->isEmpty())
                    <x-empty-state icon="geo-alt" title="No bookings in this period" />
                @else
                    <div class="table-responsive">
                        <table class="table table-modern">
                            <thead><tr><th>#</th><th>Destination</th><th class="text-end">Bookings</th><th class="text-end">Passengers</th></tr></thead>
                            <tbody>
                                @foreach ($destinations as $i => $d)
                                    <tr><td>{{ $i + 1 }}</td><td class="cell-title">{{ $d['city'] }}</td><td class="text-end tabular">{{ $d['bookings'] }}</td><td class="text-end tabular">{{ $d['passengers'] }}</td></tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </div>
        <div class="col-xl-7">
            <div class="card card-table h-100">
                <div class="card-header"><h2 class="card-title">Seat occupancy by route</h2><span class="small text-muted">Departures in period, excluding cancelled</span></div>
                @if ($occupancy->isEmpty())
                    <x-empty-state icon="airplane" title="No departures in this period" />
                @else
                    <div class="table-responsive" style="max-height: 26rem;">
                        <table class="table table-modern">
                            <thead class="sticky-top"><tr><th>Route</th><th class="text-end">Departures</th><th class="text-end">Seats sold</th><th style="width: 30%">Occupancy</th></tr></thead>
                            <tbody>
                                @foreach ($occupancy as $o)
                                    <tr>
                                        <td class="cell-title">{{ $o['route'] }}</td>
                                        <td class="text-end tabular">{{ $o['departures'] }}</td>
                                        <td class="text-end tabular">{{ number_format($o['booked']) }} / {{ number_format($o['capacity']) }}</td>
                                        <td><div class="d-flex align-items-center gap-2"><div class="progress flex-grow-1"><div class="progress-bar" style="width: {{ $o['rate'] }}%"></div></div><span class="small tabular" style="width:3rem">{{ $o['rate'] }}%</span></div></td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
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
            const months = @json($months->values());

            const mc = document.getElementById('monthChart');
            if (mc) new Chart(mc, {
                data: {
                    labels: months.map(m => m.label),
                    datasets: [
                        { type: 'bar', label: 'Bookings', data: months.map(m => m.bookings), backgroundColor: '#1d4ed8', borderRadius: 6, maxBarThickness: 36, yAxisID: 'y' },
                        { type: 'bar', label: 'Cancelled', data: months.map(m => m.cancelled), backgroundColor: '#fca5a5', borderRadius: 6, maxBarThickness: 36, yAxisID: 'y' },
                        { type: 'line', label: 'Revenue ({{ config('booking.currency_symbol') }})', data: months.map(m => m.revenue), borderColor: '#16a34a', backgroundColor: '#16a34a', tension: .3, yAxisID: 'y1' },
                    ]
                },
                options: {
                    maintainAspectRatio: false,
                    interaction: { mode: 'index', intersect: false },
                    plugins: { legend: { position: 'bottom', labels: { usePointStyle: true, boxWidth: 8 } } },
                    scales: {
                        y: { beginAtZero: true, ticks: { precision: 0 }, grid: { color: '#eef2f6' }, title: { display: true, text: 'Bookings' } },
                        y1: { beginAtZero: true, position: 'right', grid: { display: false }, title: { display: true, text: 'Revenue' } },
                        x: { grid: { display: false } }
                    }
                }
            });

            const sc = document.getElementById('statusChart');
            if (sc) new Chart(sc, {
                type: 'doughnut',
                data: { labels: @json($byStatus->keys()), datasets: [{ data: @json($byStatus->values()), backgroundColor: ['#f59e0b', '#16a34a', '#dc2626', '#94a3b8'], borderWidth: 0 }] },
                options: { maintainAspectRatio: false, cutout: '68%', plugins: { legend: { position: 'bottom', labels: { usePointStyle: true, boxWidth: 8 } } } }
            });
        })();
    </script>
@endpush
