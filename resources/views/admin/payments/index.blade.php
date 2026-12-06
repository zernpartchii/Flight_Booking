@extends('layouts.admin')

@section('title', 'Payment Management')
@section('breadcrumbs')<li class="breadcrumb-item active" aria-current="page">Payments</li>@endsection

@section('content')
    <x-page-header subtitle="Customers pay offline (GCash, bank transfer, over the counter) and submit a reference. Verify each payment against your records before confirming." />

    <div class="row g-3 mb-4">
        <div class="col-md-4"><x-stat-card icon="hourglass-split" label="Awaiting verification" :value="\App\Support\Money::format($totals['submitted'], false)" tone="info" :href="route('admin.payments.index')" /></div>
        <div class="col-md-4"><x-stat-card icon="check2-circle" label="Verified this month" :value="\App\Support\Money::format($totals['verified_month'], false)" tone="success" :href="route('admin.payments.index', ['status' => 'verified'])" /></div>
        <div class="col-md-4"><x-stat-card icon="arrow-counterclockwise" label="Refunded (all time)" :value="\App\Support\Money::format($totals['refunded'], false)" tone="secondary" :href="route('admin.payments.index', ['status' => 'refunded'])" /></div>
    </div>

    <div class="card card-table">
        <div class="card-header">
            <ul class="nav nav-tabs-modern border-0">
                @foreach (['submitted' => 'To verify', 'verified' => 'Verified', 'rejected' => 'Rejected', 'refunded' => 'Refunded', 'all' => 'All'] as $k => $l)
                    <li class="nav-item"><a class="nav-link {{ $status === $k ? 'active' : '' }}" href="{{ route('admin.payments.index', ['status' => $k]) }}">{{ $l }}</a></li>
                @endforeach
            </ul>
            <form class="filter-bar" method="GET" role="search" aria-label="Filter payments">
                <input type="hidden" name="status" value="{{ $status }}">
                <div class="input-icon"><i class="bi bi-search"></i><input type="search" name="q" class="form-control" placeholder="Payment or booking ref" value="{{ request('q') }}" aria-label="Search"></div>
                <select name="method" class="form-select" aria-label="Method">
                    <option value="">Any method</option>
                    @foreach ($methods as $v => $l)<option value="{{ $v }}" @selected(request('method') === $v)>{{ $l }}</option>@endforeach
                </select>
                <div class="fb-actions"><button class="btn btn-primary btn-sm">Filter</button></div>
            </form>
        </div>

        @if ($payments->isEmpty())
            <x-empty-state icon="cash-coin" title="{{ $status === 'submitted' ? 'No payments waiting' : 'No payments found' }}">
                <p>{{ $status === 'submitted' ? 'All submitted payments have been reviewed.' : 'Try another filter.' }}</p>
            </x-empty-state>
        @else
            <div class="table-responsive">
                <table class="table table-modern table-stack">
                    <thead><tr><th>Submitted</th><th>Booking</th><th>Customer</th><th>Method</th><th>Reference</th><th>Amount</th><th>Status</th><th class="text-end">Actions</th></tr></thead>
                    <tbody>
                        @foreach ($payments as $p)
                            <tr>
                                <td data-label="Submitted">{{ $p->created_at->format('M j, Y') }}<div class="cell-sub">{{ $p->created_at->format('H:i') }}</div></td>
                                <td data-label="Booking"><a href="{{ route('admin.bookings.show', $p->booking) }}" class="ref-code">{{ $p->booking->reference }}</a><div class="cell-sub">Total @money($p->booking->total_amount)</div></td>
                                <td data-label="Customer"><span class="cell-title">{{ $p->booking->user->name }}</span></td>
                                <td data-label="Method"><i class="bi {{ $p->method->icon() }} text-primary me-1"></i>{{ $p->method->label() }}</td>
                                <td data-label="Reference" class="ref-code small">{{ $p->reference }}</td>
                                <td data-label="Amount" class="tabular fw-semibold">@money($p->amount)</td>
                                <td data-label="Status"><x-badge :status="$p->status" />@if ($p->reviewer)<div class="cell-sub">by {{ $p->reviewer->name }}</div>@endif @if ($p->notes)<div class="cell-sub">{{ $p->notes }}</div>@endif</td>
                                <td class="td-actions text-end">
                                    @if ($p->status === \App\Enums\PaymentRecordStatus::Submitted)
                                        <div class="d-inline-flex gap-1">
                                            <form method="POST" action="{{ route('admin.payments.verify', $p) }}">@csrf
                                                <button class="btn btn-success btn-sm" data-confirm="Confirm you received @money($p->amount) via {{ $p->method->label() }} (ref {{ $p->reference }}). Booking {{ $p->booking->reference }} will be confirmed." data-confirm-title="Verify payment?" data-confirm-button="Verify & confirm" data-confirm-variant="success">Verify</button>
                                            </form>
                                            <form method="POST" action="{{ route('admin.payments.reject', $p) }}">@csrf
                                                <button class="btn btn-outline-danger btn-sm" data-confirm="Reject this payment? The customer can submit new payment details." data-confirm-title="Reject payment?" data-confirm-button="Reject" data-confirm-reason="note" data-confirm-reason-required data-confirm-reason-label="Reason (shown to customer)">Reject</button>
                                            </form>
                                        </div>
                                    @else
                                        <a href="{{ route('admin.bookings.show', $p->booking) }}" class="btn btn-light btn-sm">Booking</a>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if ($payments->hasPages())<div class="card-footer">{{ $payments->links() }}</div>@endif
        @endif
    </div>
@endsection
