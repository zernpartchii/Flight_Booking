@extends('layouts.admin')

@section('title', $customer->name)
@section('breadcrumbs')
    <li class="breadcrumb-item"><a href="{{ route('admin.customers.index') }}">Customers</a></li>
    <li class="breadcrumb-item active" aria-current="page">{{ $customer->name }}</li>
@endsection

@section('content')
    <x-page-header subtitle="Customer since {{ $customer->created_at->format('F j, Y') }}">
        <form method="POST" action="{{ route('admin.customers.toggle', $customer) }}">@csrf @method('PATCH')
            @if ($customer->is_active)
                <button class="btn btn-outline-danger" data-confirm="Deactivate {{ $customer->name }}'s account? They will be signed out and unable to log in. Their bookings are kept." data-confirm-title="Deactivate account?" data-confirm-button="Deactivate"><i class="bi bi-person-slash me-1"></i>Deactivate account</button>
            @else
                <button class="btn btn-success"><i class="bi bi-person-check me-1"></i>Reactivate account</button>
            @endif
        </form>
    </x-page-header>

    @unless ($customer->is_active)
        <div class="alert alert-warning"><i class="bi bi-person-slash"></i><div>This account is deactivated. The customer cannot log in.</div></div>
    @endunless

    <div class="row g-3 mb-4">
        <div class="col-6 col-lg-3"><x-stat-card icon="ticket-perforated" label="Bookings" :value="$stats['bookings']" /></div>
        <div class="col-6 col-lg-3"><x-stat-card icon="airplane" label="Active bookings" :value="$stats['active']" tone="info" /></div>
        <div class="col-6 col-lg-3"><x-stat-card icon="x-circle" label="Cancelled" :value="$stats['cancelled']" tone="danger" /></div>
        <div class="col-6 col-lg-3"><x-stat-card icon="cash-stack" label="Paid total" :value="\App\Support\Money::format($stats['spent'], false)" tone="success" /></div>
    </div>

    <div class="row g-4">
        <div class="col-xl-4">
            <form method="POST" action="{{ route('admin.customers.update', $customer) }}" class="card needs-validation" novalidate data-loading="Saving…">
                @csrf @method('PUT')
                <div class="card-header"><h2 class="card-title">Profile</h2></div>
                <div class="card-body d-grid gap-3">
                    <div>
                        <label class="form-label required" for="cName">Name</label>
                        <input type="text" class="form-control @error('name') is-invalid @enderror" id="cName" name="name" value="{{ old('name', $customer->name) }}" required maxlength="255">
                        <div class="invalid-feedback">{{ $errors->first('name') ?: 'Required.' }}</div>
                    </div>
                    <div>
                        <label class="form-label required" for="cEmail">Email</label>
                        <input type="email" class="form-control @error('email') is-invalid @enderror" id="cEmail" name="email" value="{{ old('email', $customer->email) }}" required>
                        <div class="invalid-feedback">{{ $errors->first('email') ?: 'Enter a valid email.' }}</div>
                    </div>
                    <div>
                        <label class="form-label" for="cPhone">Phone</label>
                        <input type="tel" class="form-control @error('phone') is-invalid @enderror" id="cPhone" name="phone" value="{{ old('phone', $customer->phone) }}" pattern="^\+?[0-9\s\-()]{7,20}$">
                        <div class="invalid-feedback">{{ $errors->first('phone') ?: 'Enter a valid number.' }}</div>
                    </div>
                    <p class="small text-muted mb-0">Only correct details at the customer's request. Customers can't see who changed their profile.</p>
                    <button class="btn btn-primary">Save profile</button>
                </div>
            </form>
        </div>
        <div class="col-xl-8 d-grid gap-4 align-content-start">
            <div class="card card-table">
                <div class="card-header"><h2 class="card-title">Booking history</h2><a href="{{ route('admin.bookings.index', ['customer' => $customer->id]) }}" class="small fw-semibold">Open in bookings</a></div>
                @if ($bookings->isEmpty())
                    <x-empty-state icon="ticket-perforated" title="No bookings yet" />
                @else
                    <div class="table-responsive">
                        <table class="table table-modern table-stack">
                            <thead><tr><th>Reference</th><th>Flight</th><th>Departure</th><th>Total</th><th>Status</th><th>Payment</th></tr></thead>
                            <tbody>
                                @foreach ($bookings as $b)
                                    <tr>
                                        <td data-label="Reference"><a href="{{ route('admin.bookings.show', $b) }}" class="ref-code">{{ $b->reference }}</a></td>
                                        <td data-label="Flight">{{ $b->outbound->flight->flight_number }} · {{ $b->outbound->flight->routeLabel() }}</td>
                                        <td data-label="Departure">{{ $b->outbound->departs_at->format('M j, Y') }}</td>
                                        <td data-label="Total" class="tabular">@money($b->total_amount)</td>
                                        <td data-label="Status"><x-badge :status="$b->status" /></td>
                                        <td data-label="Payment"><x-badge :status="$b->payment_status" /></td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    @if ($bookings->hasPages())<div class="card-footer">{{ $bookings->links() }}</div>@endif
                @endif
            </div>

            <div class="card card-table">
                <div class="card-header"><h2 class="card-title">Appointments</h2></div>
                @if ($appointments->isEmpty())
                    <div class="card-body small text-muted">No appointments booked from this account.</div>
                @else
                    <ul class="list-group list-group-flush">
                        @foreach ($appointments as $a)
                            <li class="list-group-item d-flex flex-wrap justify-content-between gap-2">
                                <span><a href="{{ route('admin.appointments.show', $a) }}" class="ref-code">{{ $a->reference }}</a> · {{ $a->slot->date->format('M j, Y') }} {{ $a->slot->timeLabel() }}</span>
                                <x-badge :status="$a->status" />
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>
        </div>
    </div>
@endsection
