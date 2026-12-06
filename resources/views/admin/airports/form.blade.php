@extends('layouts.admin')

@php $editing = $airport->exists; @endphp

@section('title', $editing ? "Edit {$airport->label()}" : 'Add Airport')
@section('breadcrumbs')
    <li class="breadcrumb-item"><a href="{{ route('admin.airports.index') }}">Airports</a></li>
    <li class="breadcrumb-item active" aria-current="page">{{ $editing ? 'Edit' : 'Add' }}</li>
@endsection

@section('content')
    <div class="row justify-content-center">
        <div class="col-xl-8">
            <form method="POST" action="{{ $editing ? route('admin.airports.update', $airport) : route('admin.airports.store') }}" enctype="multipart/form-data" class="card needs-validation" novalidate data-loading="Saving…">
                @csrf
                @if ($editing) @method('PUT') @endif
                <div class="card-header"><h2 class="card-title">Airport details</h2></div>
                <div class="card-body row g-3">
                    <div class="col-md-3">
                        <label class="form-label required" for="code">IATA code</label>
                        <input type="text" class="form-control text-uppercase ref-code @error('code') is-invalid @enderror" id="code" name="code" value="{{ old('code', $airport->code) }}" required minlength="3" maxlength="3" pattern="[A-Za-z]{3}" placeholder="MNL">
                        <div class="invalid-feedback">{{ $errors->first('code') ?: '3 letters.' }}</div>
                    </div>
                    <div class="col-md-9">
                        <label class="form-label required" for="name">Airport name</label>
                        <input type="text" class="form-control @error('name') is-invalid @enderror" id="name" name="name" value="{{ old('name', $airport->name) }}" required maxlength="255">
                        <div class="invalid-feedback">{{ $errors->first('name') ?: 'Required.' }}</div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label required" for="city">City</label>
                        <input type="text" class="form-control @error('city') is-invalid @enderror" id="city" name="city" value="{{ old('city', $airport->city) }}" required maxlength="255">
                        <div class="form-text">Shown to customers in search.</div>
                        <div class="invalid-feedback">{{ $errors->first('city') ?: 'Required.' }}</div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label required" for="country">Country</label>
                        <input type="text" class="form-control @error('country') is-invalid @enderror" id="country" name="country" value="{{ old('country', $airport->country) }}" required maxlength="100">
                        <div class="invalid-feedback">{{ $errors->first('country') ?: 'Required.' }}</div>
                    </div>
                    <div class="col-12">
                        <label class="form-label" for="image">Destination photo</label>
                        @if ($airport->imageUrl())
                            <div class="d-flex align-items-center gap-3 mb-2">
                                <img src="{{ $airport->imageUrl() }}" alt="Current photo of {{ $airport->city }}" class="rounded" width="120" height="80" style="object-fit:cover">
                                <div class="form-check"><input class="form-check-input" type="checkbox" name="remove_image" value="1" id="remove_image"><label class="form-check-label" for="remove_image">Remove photo</label></div>
                            </div>
                        @endif
                        <input type="file" class="form-control @error('image') is-invalid @enderror" id="image" name="image" accept="image/jpeg,image/png,image/webp">
                        <div class="invalid-feedback">{{ $errors->first('image') }}</div>

                        <div class="text-muted small text-center my-2">— or —</div>

                        <label class="form-label" for="image_url">Paste an image link</label>
                        <input type="url" class="form-control @error('image_url') is-invalid @enderror" id="image_url" name="image_url" value="{{ old('image_url') }}" maxlength="2048" placeholder="https://…/photo.jpg" data-image-preview="#imageUrlPreview">
                        <div class="invalid-feedback">{{ $errors->first('image_url') }}</div>
                        <img id="imageUrlPreview" alt="Preview of the linked image" class="rounded mt-2 d-none" style="max-width: 240px; max-height: 160px; object-fit: cover">
                        <div class="form-text">
                            JPG, PNG or WebP up to 3 MB, used on the homepage destination card. A copy is saved on this site.
                            From an image search, open the picture, right-click it and choose <strong>Copy image address</strong>. Use photos you have the rights to.
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" role="switch" id="is_featured" name="is_featured" value="1" @checked(old('is_featured', $airport->is_featured))>
                            <label class="form-check-label" for="is_featured">Feature on homepage</label>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" role="switch" id="is_active" name="is_active" value="1" @checked(old('is_active', $airport->is_active))>
                            <label class="form-check-label" for="is_active">Active (available in search)</label>
                        </div>
                    </div>
                </div>
                <div class="card-footer bg-white d-flex justify-content-end gap-2 py-3">
                    <a href="{{ route('admin.airports.index') }}" class="btn btn-light">Cancel</a>
                    <button class="btn btn-primary">{{ $editing ? 'Save changes' : 'Add airport' }}</button>
                </div>
            </form>
        </div>
    </div>
@endsection
