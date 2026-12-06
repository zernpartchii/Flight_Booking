@extends('layouts.admin')

@section('title', 'Booking Management')
@section('breadcrumbs')<li class="breadcrumb-item active" aria-current="page">Bookings</li>@endsection

@php $filtered = request()->hasAny(['q', 'status', 'payment', 'airline', 'from', 'to', 'customer']); @endphp

@section('content')
    <x-page-header subtitle="Search, review and update customer bookings. Bookings are confirmed by verifying their payment.">
        <a href="{{ route('admin.payments.index') }}" class="btn btn-light"><i class="bi bi-cash-coin me-1"></i>Payments to verify</a>
    </x-page-header>

    <div class="d-flex flex-wrap gap-2 mb-3" role="group" aria-label="Quick filters">
        <a href="{{ route('admin.bookings.index') }}" class="btn btn-sm {{ ! $filtered ? 'btn-primary' : 'btn-light' }}">All</a>
        @foreach (\App\Enums\BookingStatus::cases() as $s)
            <a href="{{ route('admin.bookings.index', ['status' => $s->value]) }}" class="btn btn-sm {{ request('status') === $s->value && ! request('payment') ? 'btn-primary' : 'btn-light' }}">{{ $s->label() }}</a>
        @endforeach
        <a href="{{ route('admin.bookings.index', ['status' => 'pending', 'payment' => 'unpaid']) }}" class="btn btn-sm {{ request('payment') === 'unpaid' ? 'btn-primary' : 'btn-light' }}">Payment Pending</a>
    </div>

    <div class="card card-table">
        <div class="card-header">
            <form class="filter-bar w-100" method="GET" role="search" aria-label="Filter bookings">
                <div class="input-icon" style="flex-basis: 14rem"><i class="bi bi-search"></i><input type="search" name="q" class="form-control" placeholder="Reference, email or customer" value="{{ request('q') }}" aria-label="Search"></div>
                <select name="status" class="form-select" aria-label="Booking status">
                    <option value="">Any status</option>
                    @foreach (\App\Enums\BookingStatus::options() as $v => $l)<option value="{{ $v }}" @selected(request('status') === $v)>{{ $l }}</option>@endforeach
                </select>
                <select name="payment" class="form-select" aria-label="Payment status">
                    <option value="">Any payment</option>
                    @foreach (\App\Enums\PaymentStatus::options() as $v => $l)<option value="{{ $v }}" @selected(request('payment') === $v)>{{ $l }}</option>@endforeach
                </select>
                <select name="airline" class="form-select" aria-label="Airline">
                    <option value="">Any airline</option>
                    @foreach ($airlines as $a)<option value="{{ $a->airline_id }}" @selected(request('airline') == $a->airline_id)>{{ $a->name }}</option>@endforeach
                </select>
                <div><label class="small text-muted d-block" for="bFrom">Departs from</label><input type="date" id="bFrom" name="from" class="form-control" value="{{ request('from') }}"></div>
                <div><label class="small text-muted d-block" for="bTo">to</label><input type="date" id="bTo" name="to" class="form-control" value="{{ request('to') }}"></div>
                @if (request('customer'))<input type="hidden" name="customer" value="{{ request('customer') }}">@endif
                <div class="fb-actions">
                    <button class="btn btn-primary btn-sm">Filter</button>
                    @if ($filtered)<a href="{{ route('admin.bookings.index') }}" class="btn btn-light btn-sm">Reset</a>@endif
                </div>
            </form>
        </div>

        @if ($bookings->isEmpty())
            <x-empty-state icon="ticket-perforated" title="{{ $filtered ? 'No bookings match your filters' : 'No bookings yet' }}">
                <p>{{ $filtered ? 'Try a different search or reset the filters.' : 'Customer booking requests will appear here.' }}</p>
            </x-empty-state>
        @else
            <div class="table-responsive">
                <table class="table table-modern table-stack">
                    <thead><tr><th>Reference</th><th>Customer</th><th>Flight</th><th>Departure</th><th>Pax</th><th>Total</th><th>Status</th><th>Payment</th><th></th></tr></thead>
                    <tbody>
                        @foreach ($bookings as $b)
                            <tr>
                                <td data-label="Reference"><a href="{{ route('admin.bookings.show', $b) }}" class="ref-code">{{ $b->reference }}</a><div class="cell-sub">{{ $b->created_at->format('M j, Y') }}</div></td>
                                <td data-label="Customer"><span class="cell-title">{{ $b->user->name }}</span><div class="cell-sub">{{ $b->contact_email }}</div></td>
                                <td data-label="Flight">{{ $b->outbound->flight->flight_number }} · {{ $b->outbound->flight->routeLabel() }}<div class="cell-sub">{{ $b->trip_type->label() }} · {{ $b->travel_class->label() }}</div></td>
                                <td data-label="Departure" class="tabular">{{ $b->outbound->departs_at->format('M j, Y H:i') }}</td>
                                <td data-label="Passengers">{{ $b->passengerCount() }}</td>
                                <td data-label="Total" class="tabular">@money($b->total_amount)</td>
                                <td data-label="Status"><x-badge :status="$b->status" /></td>
                                <td data-label="Payment"><x-badge :status="$b->payment_status" /></td>
                                <td class="td-actions text-end"><a href="{{ route('admin.bookings.show', $b) }}" class="btn btn-light btn-sm">Open</a></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if ($bookings->hasPages())<div class="card-footer">{{ $bookings->links() }}</div>@endif
        @endif
    </div>
@endsection
