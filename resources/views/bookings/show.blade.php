@extends('layouts.site')

@section('title', "Booking {$booking->reference}")

@php
    use App\Enums\BookingStatus;
    use App\Enums\PaymentStatus;
    $status = $booking->status;
    $pay = $booking->payment_status;
    [$bannerTone, $bannerIcon, $bannerTitle, $bannerText] = match (true) {
        $status === BookingStatus::Cancelled => ['danger', 'x-octagon', 'This booking is cancelled', $booking->cancellation_reason ?: 'The seats have been released.'],
        $status === BookingStatus::Completed => ['info', 'flag', 'Trip completed', 'Thank you for flying with us.'],
        $status === BookingStatus::Confirmed => ['success', 'check-circle', 'Your booking is confirmed', 'Your payment has been verified and your seats are booked. Please arrive at the airport at least 2 hours before departure.'],
        $pay === PaymentStatus::ForVerification => ['info', 'hourglass-split', 'We are verifying your payment', 'Your booking will be confirmed as soon as our team verifies your payment. Your seats are held in the meantime.'],
        default => ['warning', 'exclamation-circle', 'Booking request received: payment needed', 'Your seats are held but the booking is not yet confirmed. Pay using one of the options below, then submit your payment reference.'],
    };
    $latestPayment = $booking->payments->first();
@endphp

@section('content')
    <section class="page-hero">
        <div class="container d-flex flex-wrap justify-content-between align-items-end gap-3">
            <div>
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item"><a href="{{ route('bookings.index') }}">My bookings</a></li>
                        <li class="breadcrumb-item active" aria-current="page">{{ $booking->reference }}</li>
                    </ol>
                </nav>
                <h1>Booking <span class="ref-code">{{ $booking->reference }}</span></h1>
                <p>Requested {{ $booking->created_at->format('F j, Y \a\t g:i A') }}</p>
            </div>
            @if ($status === BookingStatus::Pending)<x-booking-steps :current="4" />@endif
        </div>
    </section>

    <div class="container py-4">
        <div class="alert alert-{{ $bannerTone }} mb-4" role="status">
            <i class="bi bi-{{ $bannerIcon }}"></i>
            <div><strong class="d-block">{{ $bannerTitle }}</strong>{{ $bannerText }}</div>
        </div>

        <div class="row g-4">
            <div class="col-lg-8 d-grid gap-4 align-content-start">
                <div class="card overflow-hidden">
                    <div class="ticket-head d-flex flex-wrap justify-content-between gap-3">
                        <div>
                            <div class="small opacity-75">Booking reference</div>
                            <div class="ref-code fs-3">{{ $booking->reference }}</div>
                        </div>
                        <div class="d-flex flex-wrap gap-2 align-items-start">
                            <x-badge :status="$status" />
                            <x-badge :status="$pay" />
                        </div>
                    </div>
                    <div class="card-body d-grid gap-4">
                        @foreach ($booking->legs() as $i => $leg)
                            <div>
                                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                                    <span class="small-caps">{{ $i ? 'Return' : 'Departure' }} · {{ $leg->departs_at->format('l, F j, Y') }}</span>
                                    <span class="d-flex align-items-center gap-2 small text-muted">
                                        <x-airline-mark :airline="$leg->flight->airline" size="sm" />
                                        {{ $leg->flight->airline->name }} · {{ $leg->flight->flight_number }}
                                    </span>
                                </div>
                                <x-flight-leg :schedule="$leg" />
                                <div class="small text-muted mt-2 d-flex flex-wrap gap-3">
                                    <span><i class="bi bi-star me-1"></i>{{ $booking->travel_class->label() }}</span>
                                    @if ($leg->flight->baggage_allowance)<span><i class="bi bi-suitcase2 me-1"></i>{{ $leg->flight->baggage_allowance }}</span>@endif
                                    <span><i class="bi bi-building me-1"></i>{{ $leg->flight->origin->name }}</span>
                                    @if ($leg->status !== \App\Enums\ScheduleStatus::Scheduled)<x-badge :status="$leg->status" />@endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>

                <div class="card">
                    <div class="card-header"><h2 class="card-title">Passengers</h2></div>
                    <div class="table-responsive">
                        <table class="table table-modern table-stack">
                            <thead><tr><th>Name</th><th>Type</th><th>Date of birth</th><th>Nationality</th></tr></thead>
                            <tbody>
                                @foreach ($booking->passengers as $p)
                                    <tr>
                                        <td data-label="Name" class="cell-title">{{ $p->fullName() }}</td>
                                        <td data-label="Type">{{ $p->type->label() }}</td>
                                        <td data-label="Date of birth">{{ $p->date_of_birth->format('M j, Y') }}</td>
                                        <td data-label="Nationality">{{ $p->nationality ?: '—' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <div class="card-body border-top">
                        <dl class="kv">
                            <dt>Contact email</dt><dd>{{ $booking->contact_email }}</dd>
                            <dt>Contact number</dt><dd>{{ $booking->contact_phone }}</dd>
                            <dt>Trip type</dt><dd>{{ $booking->trip_type->label() }}</dd>
                        </dl>
                    </div>
                </div>

                <div class="card" id="payment">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h2 class="card-title">Payment</h2>
                        <x-badge :status="$pay" />
                    </div>
                    <div class="card-body">
                        @if ($booking->canSubmitPayment())
                            @if ($latestPayment && $latestPayment->status === \App\Enums\PaymentRecordStatus::Rejected)
                                <div class="alert alert-danger"><i class="bi bi-x-circle"></i><div><strong>Your last payment could not be verified.</strong> {{ $latestPayment->notes }}</div></div>
                            @endif
                            <p class="text-muted">We don't take card payments online. Pay <strong class="text-dark">@money($booking->total_amount)</strong> using one of these options, then enter the reference number from your receipt.</p>
                            <form method="POST" action="{{ route('bookings.payment', $booking) }}" class="needs-validation" novalidate data-pay-form data-loading="Submitting…">
                                @csrf
                                <div class="row g-2 mb-3" role="radiogroup" aria-label="Payment method">
                                    @foreach (\App\Enums\PaymentMethod::cases() as $m)
                                        <div class="col-md-4">
                                            <label class="pay-option">
                                                <input type="radio" name="method" value="{{ $m->value }}" @checked(old('method', 'gcash') === $m->value) required>
                                                <span class="po-body"><i class="bi {{ $m->icon() }} fs-5 text-primary"></i><span class="fw-semibold">{{ $m->label() }}</span></span>
                                            </label>
                                        </div>
                                    @endforeach
                                </div>
                                @foreach (\App\Enums\PaymentMethod::cases() as $m)
                                    <div class="alert alert-info small" data-pay-instructions="{{ $m->value }}"><i class="bi bi-info-circle"></i><div>{{ config('booking.payment_instructions.' . $m->value) }}. Use <strong>{{ $booking->reference }}</strong> as the payment note.</div></div>
                                @endforeach
                                <label class="form-label required" for="payRef">Payment reference number</label>
                                <div class="d-flex flex-column flex-sm-row gap-2">
                                    <input type="text" class="form-control @error('reference') is-invalid @enderror" id="payRef" name="reference" value="{{ old('reference') }}" required minlength="4" maxlength="100" placeholder="e.g. 1234 567 890123">
                                    <button type="submit" class="btn btn-primary flex-shrink-0">Submit payment</button>
                                </div>
                                <div class="invalid-feedback d-block">{{ $errors->first('reference') }}</div>
                            </form>
                        @elseif ($booking->payments->isEmpty())
                            <p class="text-muted mb-0">No payment was made for this booking.</p>
                        @endif

                        @if ($booking->payments->isNotEmpty())
                            <h3 class="h6 mt-4 mb-2">Payment records</h3>
                            <ul class="list-group list-group-flush">
                                @foreach ($booking->payments as $p)
                                    <li class="list-group-item px-0 d-flex flex-wrap justify-content-between gap-2">
                                        <span><strong class="text-dark">{{ $p->method->label() }}</strong> · ref {{ $p->reference }}<br><span class="small text-muted">{{ $p->created_at->format('M j, Y g:i A') }}@if ($p->notes) · {{ $p->notes }}@endif</span></span>
                                        <span class="text-end"><strong>@money($p->amount)</strong><br><x-badge :status="$p->status" /></span>
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                    </div>
                </div>
            </div>

            <div class="col-lg-4 d-grid gap-4 align-content-start">
                <div class="card">
                    <div class="card-header"><h2 class="card-title">Price</h2></div>
                    <div class="card-body">
                        <table class="table fare-table small mb-0">
                            <tbody>
                                <tr><td class="text-muted">Base fare</td><td class="text-end tabular">@money($booking->base_amount)</td></tr>
                                <tr><td class="text-muted">Taxes</td><td class="text-end tabular">@money($booking->taxes_amount)</td></tr>
                                <tr><td class="text-muted">Service fees</td><td class="text-end tabular">@money($booking->fees_amount)</td></tr>
                                <tr class="total"><td>Total</td><td class="text-end tabular">@money($booking->total_amount)</td></tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="card no-print">
                    <div class="card-body d-grid gap-2">
                        <button type="button" class="btn btn-light" onclick="window.print()"><i class="bi bi-printer me-2"></i>Print booking</button>
                        @if ($booking->customerCanCancel())
                            <form method="POST" action="{{ route('bookings.cancel', $booking) }}">
                                @csrf
                                <button type="submit" class="btn btn-outline-danger w-100"
                                        data-confirm="Cancel booking {{ $booking->reference }}? Your seats will be released.{{ $pay === PaymentStatus::Paid ? ' Our team will contact you about your refund.' : '' }}"
                                        data-confirm-title="Cancel this booking?" data-confirm-button="Yes, cancel booking"
                                        data-confirm-reason="reason" data-confirm-reason-label="Reason (optional)">
                                    <i class="bi bi-x-circle me-2"></i>Cancel booking
                                </button>
                            </form>
                        @elseif (in_array($status, [BookingStatus::Pending, BookingStatus::Confirmed], true))
                            <p class="small text-muted mb-0">Online cancellation closes {{ config('booking.cancellation_cutoff_hours') }} hours before departure. <a href="{{ route('contact') }}">Contact us</a> for changes.</p>
                        @endif
                    </div>
                </div>

                <div class="card">
                    <div class="card-header"><h2 class="card-title">Booking history</h2></div>
                    <div class="card-body">
                        <ol class="timeline mb-0">
                            @foreach ($booking->histories as $h)
                                <li>
                                    <div class="small fw-semibold text-dark">{{ $h->field === 'payment_status' ? 'Payment: ' : '' }}{{ $h->toLabel() }}</div>
                                    <div class="small text-muted">{{ $h->created_at->format('M j, Y g:i A') }}@if ($h->note) · {{ $h->note }}@endif</div>
                                </li>
                            @endforeach
                        </ol>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
