@extends('layouts.admin')

@php
    use App\Enums\BookingStatus;
    use App\Enums\PaymentStatus;
    use App\Enums\PaymentRecordStatus;
    $pendingPayment = $booking->payments->firstWhere('status', PaymentRecordStatus::Submitted);
@endphp

@section('title', "Booking {$booking->reference}")
@section('breadcrumbs')
    <li class="breadcrumb-item"><a href="{{ route('admin.bookings.index') }}">Bookings</a></li>
    <li class="breadcrumb-item active" aria-current="page">{{ $booking->reference }}</li>
@endsection

@section('content')
    <x-page-header subtitle="Requested {{ $booking->created_at->format('F j, Y g:i A') }} by {{ $booking->user->name }}">
        <a href="{{ route('admin.customers.show', $booking->user) }}" class="btn btn-light"><i class="bi bi-person me-1"></i>Customer profile</a>
        <button type="button" class="btn btn-light" onclick="window.print()"><i class="bi bi-printer me-1"></i>Print</button>
    </x-page-header>

    @if ($pendingPayment)
        <div class="alert alert-info d-flex flex-wrap align-items-center gap-2">
            <i class="bi bi-cash-coin"></i>
            <div class="flex-grow-1"><strong>Payment awaiting verification:</strong> {{ $pendingPayment->method->label() }} · ref <span class="ref-code">{{ $pendingPayment->reference }}</span> · @money($pendingPayment->amount). Check it was received before verifying.</div>
            <form method="POST" action="{{ route('admin.payments.verify', $pendingPayment) }}">@csrf
                <button class="btn btn-success btn-sm" data-confirm="Mark @money($pendingPayment->amount) via {{ $pendingPayment->method->label() }} (ref {{ $pendingPayment->reference }}) as received? The booking will be confirmed." data-confirm-title="Verify payment?" data-confirm-button="Verify & confirm" data-confirm-variant="success"><i class="bi bi-check2 me-1"></i>Verify</button>
            </form>
            <form method="POST" action="{{ route('admin.payments.reject', $pendingPayment) }}">@csrf
                <button class="btn btn-outline-danger btn-sm" data-confirm="Reject this payment? The customer will be asked to submit their payment again." data-confirm-title="Reject payment?" data-confirm-button="Reject payment" data-confirm-reason="note" data-confirm-reason-required data-confirm-reason-label="Reason (shown to customer)">Reject</button>
            </form>
        </div>
    @endif

    <div class="row g-4">
        <div class="col-xl-8 d-grid gap-4 align-content-start">
            <div class="card">
                <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <h2 class="card-title">Flights · {{ $booking->trip_type->label() }} · {{ $booking->travel_class->label() }}</h2>
                    <div class="d-flex gap-2"><x-badge :status="$booking->status" /><x-badge :status="$booking->payment_status" /></div>
                </div>
                <div class="card-body d-grid gap-4">
                    @foreach ($booking->legs() as $i => $leg)
                        <div>
                            <div class="d-flex flex-wrap justify-content-between gap-2 mb-2">
                                <span class="small-caps">{{ $i ? 'Return' : 'Departure' }} · {{ $leg->departs_at->format('D, M j, Y') }}</span>
                                <span class="small"><a href="{{ route('admin.flights.show', $leg->flight) }}">{{ $leg->flight->flight_number }}</a> · {{ $leg->flight->airline->name }} · <x-badge :status="$leg->status" /></span>
                            </div>
                            <x-flight-leg :schedule="$leg" />
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="card card-table">
                <div class="card-header"><h2 class="card-title">Passengers ({{ $booking->passengerCount() }})</h2></div>
                <div class="table-responsive">
                    <table class="table table-modern table-stack">
                        <thead><tr><th>Name</th><th>Type</th><th>Date of birth</th><th>Gender</th><th>Nationality</th></tr></thead>
                        <tbody>
                            @foreach ($booking->passengers as $p)
                                <tr>
                                    <td data-label="Name" class="cell-title">{{ $p->fullName() }}</td>
                                    <td data-label="Type">{{ $p->type->label() }}</td>
                                    <td data-label="Date of birth">{{ $p->date_of_birth->format('M j, Y') }} <span class="cell-sub">({{ $p->date_of_birth->age }} y)</span></td>
                                    <td data-label="Gender">{{ $p->gender ? ucfirst($p->gender) : '—' }}</td>
                                    <td data-label="Nationality">{{ $p->nationality ?: '—' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="card card-table">
                <div class="card-header"><h2 class="card-title">Payment records</h2></div>
                @if ($booking->payments->isEmpty())
                    <div class="card-body text-muted small">The customer has not submitted a payment yet.</div>
                @else
                    <div class="table-responsive">
                        <table class="table table-modern table-stack">
                            <thead><tr><th>Submitted</th><th>Method</th><th>Reference</th><th>Amount</th><th>Status</th><th>Reviewed</th></tr></thead>
                            <tbody>
                                @foreach ($booking->payments as $p)
                                    <tr>
                                        <td data-label="Submitted">{{ $p->created_at->format('M j, Y H:i') }}</td>
                                        <td data-label="Method">{{ $p->method->label() }}</td>
                                        <td data-label="Reference" class="ref-code small">{{ $p->reference }}</td>
                                        <td data-label="Amount" class="tabular">@money($p->amount)</td>
                                        <td data-label="Status"><x-badge :status="$p->status" />@if ($p->notes)<div class="cell-sub">{{ $p->notes }}</div>@endif</td>
                                        <td data-label="Reviewed">{{ $p->reviewer?->name ?? '—' }}@if ($p->reviewed_at)<div class="cell-sub">{{ $p->reviewed_at->format('M j, H:i') }}</div>@endif</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </div>

        <div class="col-xl-4 d-grid gap-4 align-content-start">
            <div class="card">
                <div class="card-header"><h2 class="card-title">Update status</h2></div>
                <div class="card-body">
                    @php $transitions = $booking->status->allowedTransitions(); @endphp
                    @if (empty($transitions) && ! ($booking->status === BookingStatus::Cancelled && $booking->payment_status === PaymentStatus::Paid))
                        <p class="text-muted small mb-0">This booking is {{ strtolower($booking->status->label()) }}; no further status changes are possible.</p>
                    @endif
                    <div class="d-grid gap-2">
                        @foreach ($transitions as $to)
                            @php
                                $blocked = $to === BookingStatus::Confirmed && $booking->payment_status !== PaymentStatus::Paid
                                    || $to === BookingStatus::Completed && $booking->outbound->departs_at->isFuture();
                                $variant = match ($to) { BookingStatus::Cancelled => 'outline-danger', BookingStatus::Confirmed => 'success', default => 'outline-primary' };
                            @endphp
                            <form method="POST" action="{{ route('admin.bookings.status', $booking) }}">@csrf @method('PATCH')
                                <input type="hidden" name="status" value="{{ $to->value }}">
                                <button class="btn btn-{{ $variant }} w-100" @disabled($blocked)
                                        data-confirm="Change booking {{ $booking->reference }} to {{ $to->label() }}?{{ $to === BookingStatus::Cancelled ? ' Seats will be released.' : '' }}"
                                        data-confirm-title="{{ $to->label() }} booking?" data-confirm-button="Mark {{ strtolower($to->label()) }}"
                                        data-confirm-variant="{{ $to === BookingStatus::Cancelled ? 'danger' : 'primary' }}"
                                        data-confirm-reason="note" @if ($to === BookingStatus::Cancelled) data-confirm-reason-required data-confirm-reason-label="Reason for cancelling" @else data-confirm-reason-label="Note (optional)" @endif>
                                    Mark as {{ $to->label() }}
                                </button>
                            </form>
                            @if ($blocked)
                                <p class="small text-muted mb-1">{{ $to === BookingStatus::Confirmed ? 'Verify the payment first to confirm.' : 'Available after the flight departs.' }}</p>
                            @endif
                        @endforeach
                        @if ($booking->status === BookingStatus::Cancelled && $booking->payment_status === PaymentStatus::Paid)
                            <form method="POST" action="{{ route('admin.bookings.refund', $booking) }}">@csrf
                                <button class="btn btn-outline-primary w-100" data-confirm="Mark @money($booking->total_amount) as refunded to the customer?" data-confirm-title="Record refund?" data-confirm-button="Mark refunded" data-confirm-variant="primary" data-confirm-reason="note" data-confirm-reason-label="Refund reference (optional)"><i class="bi bi-arrow-counterclockwise me-1"></i>Mark as refunded</button>
                            </form>
                        @endif
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-header"><h2 class="card-title">Customer &amp; contact</h2></div>
                <div class="card-body">
                    <dl class="kv">
                        <dt>Account</dt><dd><a href="{{ route('admin.customers.show', $booking->user) }}">{{ $booking->user->name }}</a></dd>
                        <dt>Email</dt><dd class="text-break"><a href="mailto:{{ $booking->contact_email }}">{{ $booking->contact_email }}</a></dd>
                        <dt>Phone</dt><dd>{{ $booking->contact_phone }}</dd>
                    </dl>
                </div>
            </div>

            <div class="card">
                <div class="card-header"><h2 class="card-title">Fare</h2></div>
                <div class="card-body">
                    <table class="table fare-table small mb-0">
                        <tbody>
                            <tr><td class="text-muted">Departure fare / adult</td><td class="text-end tabular">@money($booking->outbound_fare)</td></tr>
                            @if ($booking->return_fare)<tr><td class="text-muted">Return fare / adult</td><td class="text-end tabular">@money($booking->return_fare)</td></tr>@endif
                            <tr><td class="text-muted">Base ({{ $booking->adults }}A {{ $booking->children }}C {{ $booking->infants }}I)</td><td class="text-end tabular">@money($booking->base_amount)</td></tr>
                            <tr><td class="text-muted">Taxes</td><td class="text-end tabular">@money($booking->taxes_amount)</td></tr>
                            <tr><td class="text-muted">Service fees</td><td class="text-end tabular">@money($booking->fees_amount)</td></tr>
                            <tr class="total"><td>Total</td><td class="text-end tabular">@money($booking->total_amount)</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="card">
                <div class="card-header"><h2 class="card-title">History</h2></div>
                <div class="card-body">
                    <ol class="timeline mb-0">
                        @foreach ($booking->histories as $h)
                            <li>
                                <div class="small fw-semibold text-dark">{{ $h->field === 'payment_status' ? 'Payment' : 'Status' }}: {{ $h->fromLabel() ? $h->fromLabel() . ' → ' : '' }}{{ $h->toLabel() }}</div>
                                <div class="small text-muted">{{ $h->created_at->format('M j, Y H:i') }} · {{ $h->user?->name ?? 'System' }}@if ($h->note)<br>{{ $h->note }}@endif</div>
                            </li>
                        @endforeach
                    </ol>
                </div>
            </div>
        </div>
    </div>
@endsection
