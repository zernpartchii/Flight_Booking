{{--
    Month grid. Expects:
      $month   Carbon (first day of month)
      $route   name of the calendar route (for prev/next)
      $dayUrl  closure(string $date): string, link for a day
      $cell    closure(string $date): string, HTML for a day's content (already escaped)
--}}
@php
    $start = $month->copy()->startOfMonth()->startOfWeek(\Carbon\Carbon::MONDAY);
    $end = $month->copy()->endOfMonth()->endOfWeek(\Carbon\Carbon::SUNDAY);
@endphp
<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
    <h2 class="h5 mb-0">{{ $month->format('F Y') }}</h2>
    <div class="btn-group">
        <a class="btn btn-light btn-sm" href="{{ route($route, ['month' => $month->copy()->subMonth()->format('Y-m')]) }}" aria-label="Previous month"><i class="bi bi-chevron-left"></i></a>
        <a class="btn btn-light btn-sm" href="{{ route($route) }}">Today</a>
        <a class="btn btn-light btn-sm" href="{{ route($route, ['month' => $month->copy()->addMonth()->format('Y-m')]) }}" aria-label="Next month"><i class="bi bi-chevron-right"></i></a>
    </div>
</div>
<div class="cal-grid" role="grid" aria-label="{{ $month->format('F Y') }}">
    @foreach (['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'] as $dow)
        <div class="cal-dow" role="columnheader">{{ $dow }}</div>
    @endforeach
    @for ($d = $start->copy(); $d->lte($end); $d->addDay())
        @php $date = $d->toDateString(); $inMonth = $d->month === $month->month; @endphp
        @if ($inMonth)
            <a href="{{ $dayUrl($date) }}" class="cal-day {{ $d->isToday() ? 'today' : '' }}" role="gridcell" aria-label="{{ $d->format('F j') }}">
                <span class="cal-num">{{ $d->day }}</span>
                {!! $cell($date) !!}
            </a>
        @else
            <div class="cal-day muted" role="gridcell"><span class="cal-num">{{ $d->day }}</span></div>
        @endif
    @endfor
</div>
