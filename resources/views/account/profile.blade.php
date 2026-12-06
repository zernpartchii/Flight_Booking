@extends('layouts.site')

@section('title', 'Profile')

@section('content')
    <section class="page-hero">
        <div class="container">
            <nav aria-label="breadcrumb"><ol class="breadcrumb"><li class="breadcrumb-item"><a href="{{ route('account') }}">My account</a></li><li class="breadcrumb-item active" aria-current="page">Profile</li></ol></nav>
            <h1>Profile &amp; password</h1>
            <p>Keep your contact details up to date so we can reach you about your bookings.</p>
        </div>
    </section>

    <div class="container py-4">
        <div class="row g-4">
            <div class="col-lg-3">@include('account._nav')</div>
            <div class="col-lg-9 d-grid gap-4 align-content-start">
                @include('partials.profile-forms', ['user' => $user, 'profileRoute' => route('account.profile.update'), 'passwordRoute' => route('account.password'), 'minPassword' => 8])
            </div>
        </div>
    </div>
@endsection
