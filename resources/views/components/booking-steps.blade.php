@props(['current' => 1])
@php $steps = ['Choose flight', 'Passengers', 'Review', 'Confirmation']; @endphp
<ol class="booking-steps" aria-label="Booking progress">
    @foreach ($steps as $i => $label)
        @php $n = $i + 1; $state = $n < $current ? 'done' : ($n === $current ? 'current' : ''); @endphp
        <li class="{{ $state }}" @if ($state === 'current') aria-current="step" @endif>
            <span class="num">@if ($state === 'done')<i class="bi bi-check-lg"></i>@else{{ $n }}@endif</span>
            <span class="label">{{ $label }}</span>
        </li>
    @endforeach
</ol>
