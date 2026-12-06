@php $out = $booking->outbound; @endphp
<a href="{{ route('bookings.show', $booking) }}" class="trip-card mb-3">
    <span class="trip-date">
        <span class="m d-block">{{ $out->departs_at->format('M') }}</span>
        <span class="d d-block">{{ $out->departs_at->format('j') }}</span>
        <span class="m d-block" style="font-size:.65rem">{{ $out->departs_at->format('D') }}</span>
    </span>
    <span class="flex-grow-1 min-w-0">
        <span class="d-flex flex-wrap align-items-center gap-2 mb-1">
            <strong class="text-dark">{{ $out->flight->origin->city }} <i class="bi bi-arrow-{{ $booking->return_schedule_id ? 'left-right' : 'right' }} small text-muted"></i> {{ $out->flight->destination->city }}</strong>
            <x-badge :status="$booking->status" />
            @if ($booking->status !== \App\Enums\BookingStatus::Cancelled)<x-badge :status="$booking->payment_status" />@endif
        </span>
        <span class="small text-muted d-block text-truncate">
            <span class="ref-code text-dark">{{ $booking->reference }}</span> ·
            {{ $out->flight->airline->name }} {{ $out->flight->flight_number }} · {{ $out->departs_at->format('H:i') }} ·
            {{ $booking->passengerCount() }} {{ \Illuminate\Support\Str::plural('passenger', $booking->passengerCount()) }}
        </span>
    </span>
    <span class="text-end d-none d-sm-block">
        <strong class="text-dark d-block">@money($booking->total_amount)</strong>
        <span class="small text-muted">{{ $booking->travel_class->label() }}</span>
    </span>
    <i class="bi bi-chevron-right text-muted"></i>
</a>
