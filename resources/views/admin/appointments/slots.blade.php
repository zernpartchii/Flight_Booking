@extends('layouts.admin')

@section('title', 'Appointment Slots')
@section('breadcrumbs')
    <li class="breadcrumb-item"><a href="{{ route('admin.appointments.index') }}">Appointments</a></li>
    <li class="breadcrumb-item active" aria-current="page">Slots</li>
@endsection

@section('content')
    <x-page-header subtitle="Open the times customers can choose for appointments. A slot can't be booked beyond its capacity." />

    <div class="row g-4">
        <div class="col-xl-4">
            <form method="POST" action="{{ route('admin.slots.store') }}" class="card needs-validation summary-sticky" novalidate data-loading="Creating slots…">
                @csrf
                <div class="card-header"><h2 class="card-title">Create slots</h2></div>
                <div class="card-body row g-3">
                    <div class="col-6">
                        <label class="form-label required" for="sStart">From</label>
                        <input type="date" class="form-control @error('start_date') is-invalid @enderror" id="sStart" name="start_date" value="{{ old('start_date', today()->addDay()->toDateString()) }}" min="{{ today()->toDateString() }}" required>
                        <div class="invalid-feedback">{{ $errors->first('start_date') ?: 'Required.' }}</div>
                    </div>
                    <div class="col-6">
                        <label class="form-label required" for="sEnd">To</label>
                        <input type="date" class="form-control @error('end_date') is-invalid @enderror" id="sEnd" name="end_date" value="{{ old('end_date', today()->addDays(14)->toDateString()) }}" min="{{ today()->toDateString() }}" required>
                        <div class="invalid-feedback">{{ $errors->first('end_date') ?: 'Required.' }}</div>
                    </div>
                    <div class="col-12">
                        <span class="form-label d-block required">Days</span>
                        <div class="d-flex flex-wrap gap-1">
                            @foreach ([1 => 'Mon', 2 => 'Tue', 3 => 'Wed', 4 => 'Thu', 5 => 'Fri', 6 => 'Sat', 7 => 'Sun'] as $n => $l)
                                <input type="checkbox" class="btn-check" name="weekdays[]" id="sw{{ $n }}" value="{{ $n }}" autocomplete="off" @checked(in_array($n, old('weekdays', [1, 2, 3, 4, 5])))>
                                <label class="btn btn-outline-primary btn-sm" for="sw{{ $n }}">{{ $l }}</label>
                            @endforeach
                        </div>
                        @error('weekdays')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-6">
                        <label class="form-label required" for="sOpen">Opening</label>
                        <input type="time" class="form-control @error('day_start') is-invalid @enderror" id="sOpen" name="day_start" value="{{ old('day_start', '09:00') }}" required>
                    </div>
                    <div class="col-6">
                        <label class="form-label required" for="sClose">Closing</label>
                        <input type="time" class="form-control @error('day_end') is-invalid @enderror" id="sClose" name="day_end" value="{{ old('day_end', '17:00') }}" required>
                        @error('day_end')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-6">
                        <label class="form-label required" for="sLen">Slot length</label>
                        <select class="form-select" id="sLen" name="length">
                            @foreach ([15, 30, 45, 60, 90, 120] as $m)<option value="{{ $m }}" @selected((int) old('length', 60) === $m)>{{ $m }} min</option>@endforeach
                        </select>
                    </div>
                    <div class="col-6">
                        <label class="form-label required" for="sCap">Capacity</label>
                        <input type="number" class="form-control" id="sCap" name="capacity" value="{{ old('capacity', 1) }}" min="1" max="20" required>
                        <div class="form-text">Customers per slot</div>
                    </div>
                    <div class="col-12"><button class="btn btn-primary w-100">Create slots</button><p class="small text-muted mt-2 mb-0">Existing slots at the same time are kept and skipped.</p></div>
                </div>
            </form>
        </div>

        <div class="col-xl-8">
            <div class="card card-table">
                <div class="card-header">
                    <h2 class="card-title">Slots from {{ $from->format('M j, Y') }}</h2>
                    <form method="GET" class="d-flex gap-2 align-items-center">
                        <label for="slotFrom" class="small text-muted text-nowrap">Show from</label>
                        <input type="date" id="slotFrom" name="from" class="form-control form-control-sm" value="{{ $from->toDateString() }}" onchange="this.form.submit()">
                    </form>
                </div>
                @if ($days->isEmpty())
                    <x-empty-state icon="clock" title="No slots from this date"><p>Create slots with the form so customers can book appointments.</p></x-empty-state>
                @else
                    <div class="card-body d-grid gap-4">
                        @foreach ($days as $date => $daySlots)
                            <div>
                                <h3 class="h6 mb-2">{{ \Illuminate\Support\Carbon::parse($date)->format('l, F j') }}</h3>
                                <div class="d-flex flex-wrap gap-2">
                                    @foreach ($daySlots as $slot)
                                        @php $booked = $slot->active_appointments_count; @endphp
                                        <div class="border rounded-3 px-2 py-1 d-flex align-items-center gap-2 {{ $slot->is_active ? 'bg-white' : 'bg-light text-muted' }}">
                                            <span class="small fw-semibold">{{ \Illuminate\Support\Carbon::parse($slot->start_time)->format('H:i') }}–{{ \Illuminate\Support\Carbon::parse($slot->end_time)->format('H:i') }}</span>
                                            <span class="badge-soft no-dot {{ $booked >= $slot->capacity ? 'badge-soft-danger' : ($booked ? 'badge-soft-warning' : 'badge-soft-success') }}">{{ $booked }}/{{ $slot->capacity }}</span>
                                            @unless ($slot->is_active)<span class="small">closed</span>@endunless
                                            <div class="dropdown">
                                                <button class="btn btn-link btn-sm p-0 text-muted" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Slot actions"><i class="bi bi-three-dots-vertical"></i></button>
                                                <ul class="dropdown-menu dropdown-menu-end">
                                                    @if ($booked)<li><a class="dropdown-item" href="{{ route('admin.appointments.index', ['date' => $date]) }}"><i class="bi bi-calendar-event me-2"></i>View appointments</a></li>@endif
                                                    <li>
                                                        <form method="POST" action="{{ route('admin.slots.toggle', $slot) }}">@csrf @method('PATCH')
                                                            <button class="dropdown-item"><i class="bi bi-{{ $slot->is_active ? 'lock' : 'unlock' }} me-2"></i>{{ $slot->is_active ? 'Close slot' : 'Reopen slot' }}</button>
                                                        </form>
                                                    </li>
                                                    <li>
                                                        <form method="POST" action="{{ route('admin.slots.destroy', $slot) }}">@csrf @method('DELETE')
                                                            <button class="dropdown-item text-danger" data-confirm="Delete this slot? Slots with appointments can only be closed." data-confirm-title="Delete slot?" data-confirm-button="Delete"><i class="bi bi-trash me-2"></i>Delete</button>
                                                        </form>
                                                    </li>
                                                </ul>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @endforeach
                    </div>
                    @if ($slots->hasPages())<div class="card-footer">{{ $slots->links() }}</div>@endif
                @endif
            </div>
        </div>
    </div>
@endsection
