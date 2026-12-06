@extends('layouts.admin')

@section('title', 'Schedule Calendar')
@section('breadcrumbs')
    <li class="breadcrumb-item"><a href="{{ route('admin.schedules.index') }}">Schedules</a></li>
    <li class="breadcrumb-item active" aria-current="page">Calendar</li>
@endsection

@section('content')
    <x-page-header subtitle="Departures per day. Select a day to see its schedules.">
        <div class="btn-group" role="group" aria-label="View">
            <a href="{{ route('admin.schedules.index') }}" class="btn btn-light"><i class="bi bi-table me-1"></i>Table</a>
            <a href="{{ route('admin.schedules.calendar') }}" class="btn btn-primary"><i class="bi bi-calendar3 me-1"></i>Calendar</a>
        </div>
        <a href="{{ route('admin.schedules.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i>Add schedules</a>
    </x-page-header>

    <div class="card">
        <div class="card-body">
            @include('admin.partials.month-calendar', [
                'month' => $month,
                'route' => 'admin.schedules.calendar',
                'dayUrl' => fn ($date) => route('admin.schedules.index', ['date' => $date]),
                'cell' => function ($date) use ($perDay) {
                    $d = $perDay[$date] ?? null;
                    if (! $d) return '';
                    $active = $d['total'] - $d['cancelled'];
                    $html = $active ? '<span class="cal-pill tone-primary">' . $active . ' flight' . ($active > 1 ? 's' : '') . '</span>' : '';
                    if ($d['cancelled']) $html .= '<span class="cal-pill tone-danger">' . $d['cancelled'] . ' cancelled</span>';
                    return $html;
                },
            ])
        </div>
    </div>
@endsection
