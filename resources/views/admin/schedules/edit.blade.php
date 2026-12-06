@extends('layouts.admin')

@section('title', "{$schedule->flight->flight_number} · {$schedule->departs_at->format('M j, Y')}")
@section('breadcrumbs')
    <li class="breadcrumb-item"><a href="{{ route('admin.schedules.index') }}">Schedules</a></li>
    <li class="breadcrumb-item active" aria-current="page">Edit</li>
@endsection

@section('content')
    <div class="row g-4">
        <div class="col-xl-8">
            @if ($schedule->status === \App\Enums\ScheduleStatus::Cancelled)
                <div class="alert alert-danger"><i class="bi bi-x-octagon"></i><div>This departure was cancelled{{ $schedule->notes ? ': ' . $schedule->notes : '' }}. It can no longer be changed.</div></div>
            @else
                <form method="POST" action="{{ route('admin.schedules.update', $schedule) }}" class="card needs-validation" novalidate data-loading="Saving…">
                    @csrf @method('PUT')
                    <div class="card-header"><h2 class="card-title">Departure details</h2></div>
                    <div class="card-body row g-3">
                        @if ($bookings)
                            <div class="col-12"><div class="alert alert-warning small mb-0"><i class="bi bi-people"></i><div>{{ $bookings }} {{ \Illuminate\Support\Str::plural('booking', $bookings) }} on this departure. Customers will see the updated time in their booking.</div></div></div>
                        @endif
                        <div class="col-md-6">
                            <label class="form-label required" for="departs_at">Departure date &amp; time</label>
                            <input type="datetime-local" class="form-control @error('departs_at') is-invalid @enderror" id="departs_at" name="departs_at" value="{{ old('departs_at', $schedule->departs_at->format('Y-m-d\TH:i')) }}" required>
                            <div class="form-text">Arrival is recalculated ({{ $schedule->flight->durationLabel() }} flight).</div>
                            <div class="invalid-feedback">{{ $errors->first('departs_at') ?: 'Enter the departure date and time.' }}</div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label required" for="status">Status</label>
                            <select class="form-select @error('status') is-invalid @enderror" id="status" name="status">
                                @foreach ([\App\Enums\ScheduleStatus::Scheduled, \App\Enums\ScheduleStatus::Delayed, \App\Enums\ScheduleStatus::Completed] as $st)
                                    <option value="{{ $st->value }}" @selected(old('status', $schedule->status->value) === $st->value)>{{ $st->label() }}</option>
                                @endforeach
                            </select>
                            <div class="invalid-feedback">{{ $errors->first('status') }}</div>
                        </div>
                        <div class="col-12">
                            <label class="form-label" for="notes">Note for customers</label>
                            <input type="text" class="form-control" id="notes" name="notes" value="{{ old('notes', $schedule->notes) }}" maxlength="255" placeholder="e.g. Delayed due to weather">
                        </div>
                    </div>
                    <div class="card-footer bg-white d-flex flex-wrap justify-content-between gap-2 py-3">
                        <button type="submit" form="cancelForm" class="btn btn-outline-danger" data-confirm="Cancel this departure? All {{ $bookings }} pending and confirmed bookings on it will be cancelled." data-confirm-title="Cancel departure?" data-confirm-button="Cancel departure" data-confirm-reason="reason" data-confirm-reason-required data-confirm-reason-label="Reason shown to customers">Cancel departure</button>
                        <div class="d-flex gap-2">
                            <a href="{{ route('admin.schedules.index', ['flight' => $schedule->flight_id]) }}" class="btn btn-light">Back</a>
                            <button class="btn btn-primary">Save changes</button>
                        </div>
                    </div>
                </form>
                <form method="POST" action="{{ route('admin.schedules.cancel', $schedule) }}" id="cancelForm">@csrf</form>
            @endif
        </div>
        <div class="col-xl-4">
            <div class="card">
                <div class="card-body">
                    <div class="d-flex align-items-center gap-2 mb-3"><x-airline-mark :airline="$schedule->flight->airline" /><div><strong>{{ $schedule->flight->flight_number }}</strong><div class="small text-muted">{{ $schedule->flight->airline->name }}</div></div><x-badge :status="$schedule->status" class="ms-auto" /></div>
                    <x-flight-leg :schedule="$schedule" />
                    <a href="{{ route('admin.flights.show', $schedule->flight) }}" class="btn btn-light btn-sm w-100 mt-3">View flight</a>
                </div>
            </div>
        </div>
    </div>
@endsection
