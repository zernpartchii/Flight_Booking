@props(['schedule'])
@php $flight = $schedule->flight; $offset = $schedule->dayOffset(); @endphp
<div {{ $attributes->merge(['class' => 'leg']) }}>
    <div>
        <div class="time">{{ $schedule->departs_at->format('H:i') }}</div>
        <div class="code">{{ $flight->origin->code }}</div>
        <div class="city">{{ $flight->origin->city }}</div>
    </div>
    <div class="leg-line">
        <div>{{ \App\Models\Flight::formatDuration($schedule->durationMinutes()) }}</div>
        <div class="track"><i class="bi bi-airplane-fill"></i></div>
        <div class="{{ $flight->stops ? 'text-warning-emphasis' : 'text-success' }} fw-semibold">{{ $flight->stopsLabel() }}</div>
    </div>
    <div class="end">
        <div class="time">{{ $schedule->arrives_at->format('H:i') }}@if ($offset)<span class="day-offset" title="Arrives {{ $offset }} day(s) later">+{{ $offset }}</span>@endif</div>
        <div class="code">{{ $flight->destination->code }}</div>
        <div class="city">{{ $flight->destination->city }}</div>
    </div>
</div>
