@extends('layouts.admin')

@section('title', 'Account Settings')
@section('breadcrumbs')<li class="breadcrumb-item active" aria-current="page">Settings</li>@endsection

@section('content')
    <x-page-header subtitle="Your administrator profile and password." />
    <div class="row g-4">
        <div class="col-xl-8 d-grid gap-4">
            @include('partials.profile-forms', ['user' => $user, 'profileRoute' => route('admin.account.update'), 'passwordRoute' => route('admin.account.password'), 'minPassword' => 10])
        </div>
        <div class="col-xl-4">
            <div class="card">
                <div class="card-header"><h2 class="card-title">Business settings</h2></div>
                <div class="card-body">
                    <p class="small text-muted">Fees, cut-off times and payment instructions are set in the server's <code>.env</code> file (see <code>config/booking.php</code>).</p>
                    <dl class="kv small">
                        <dt>Tax rate</dt><dd>{{ config('booking.tax_rate') * 100 }}%</dd>
                        <dt>Service fee</dt><dd>@money(config('booking.service_fee')) / seat / flight</dd>
                        <dt>Child fare</dt><dd>{{ config('booking.child_fare_rate') * 100 }}% of adult</dd>
                        <dt>Infant fare</dt><dd>{{ config('booking.infant_fare_rate') * 100 }}% of adult</dd>
                        <dt>Booking cut-off</dt><dd>{{ config('booking.booking_cutoff_hours') }} h before departure</dd>
                        <dt>Cancellation cut-off</dt><dd>{{ config('booking.cancellation_cutoff_hours') }} h before departure</dd>
                        <dt>Timezone</dt><dd>{{ config('app.timezone') }}</dd>
                    </dl>
                </div>
            </div>
        </div>
    </div>
@endsection
