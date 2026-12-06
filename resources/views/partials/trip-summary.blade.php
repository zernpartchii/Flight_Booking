{{-- Trip + fare summary. Expects $legs (array of schedules), $class (TravelClass), $quote (FareCalculator::quote) and $paxLabel. --}}
<div class="card summary-sticky">
    <div class="card-header"><h2 class="card-title">Trip summary</h2></div>
    <div class="card-body">
        @foreach ($legs as $i => $leg)
            <div class="{{ $i ? 'pt-3 mt-3 border-top' : '' }}">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="small-caps">{{ $i ? 'Return' : 'Departure' }} · {{ $leg->departs_at->format('D, M j') }}</span>
                    <span class="small text-muted">{{ $leg->flight->flight_number }}</span>
                </div>
                <div class="d-flex align-items-center gap-2 mb-2">
                    <x-airline-mark :airline="$leg->flight->airline" size="sm" />
                    <span class="small fw-semibold text-dark">{{ $leg->flight->airline->name }}</span>
                </div>
                <x-flight-leg :schedule="$leg" />
                <div class="small text-muted mt-2">
                    <i class="bi bi-star me-1"></i>{{ $class->label() }}
                    @if ($leg->flight->baggage_allowance)<span class="ms-2"><i class="bi bi-suitcase2 me-1"></i>{{ $leg->flight->baggage_allowance }}</span>@endif
                </div>
            </div>
        @endforeach
    </div>
    <div class="card-body border-top">
        <h3 class="h6 mb-2">Fare breakdown <span class="text-muted fw-normal small">· {{ $paxLabel }}</span></h3>
        <table class="table fare-table small mb-0">
            <tbody>
                @foreach ($quote['legs'] as $legQuote)
                    @foreach ($legQuote['lines'] as $line)
                        <tr>
                            <td class="text-muted">{{ $legQuote['label'] }} · {{ $line['type'] }} × {{ $line['count'] }}</td>
                            <td class="text-end tabular">@money($line['amount'])</td>
                        </tr>
                    @endforeach
                @endforeach
                <tr><td class="text-muted">Taxes ({{ $quote['tax_rate'] * 100 }}%)</td><td class="text-end tabular">@money($quote['taxes'])</td></tr>
                <tr><td class="text-muted">Service fees</td><td class="text-end tabular">@money($quote['fees'])</td></tr>
                <tr class="total"><td>Total</td><td class="text-end tabular">@money($quote['total'])</td></tr>
            </tbody>
        </table>
        <p class="small text-muted mt-2 mb-0">Children pay {{ config('booking.child_fare_rate') * 100 }}% and infants {{ config('booking.infant_fare_rate') * 100 }}% of the adult fare. Service fee: @money(config('booking.service_fee'), false) per seated passenger per flight.</p>
    </div>
</div>
