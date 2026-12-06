@php
    $e = $errors->getBag($bag);
    $useOld = $e->any();
    $val = fn ($field, $default) => $useOld ? old($field, $default) : $default;
@endphp
<div class="modal fade" id="{{ $id }}" tabindex="-1" aria-labelledby="{{ $id }}Title" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" action="{{ $airline ? route('admin.airlines.update', $airline) : route('admin.airlines.store') }}" class="modal-content needs-validation" novalidate data-loading="Saving…">
            @csrf
            @if ($airline) @method('PUT') @endif
            <div class="modal-header">
                <h2 class="modal-title fs-5" id="{{ $id }}Title">{{ $airline ? 'Edit ' . $airline->name : 'Add airline' }}</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body row g-3">
                <div class="col-8">
                    <label class="form-label required" for="{{ $id }}name">Name</label>
                    <input type="text" class="form-control {{ $e->has('name') ? 'is-invalid' : '' }}" id="{{ $id }}name" name="name" value="{{ $val('name', $airline?->name) }}" required maxlength="255">
                    <div class="invalid-feedback">{{ $e->first('name') ?: 'Enter the airline name.' }}</div>
                </div>
                <div class="col-4">
                    <label class="form-label required" for="{{ $id }}code">Code</label>
                    <input type="text" class="form-control text-uppercase {{ $e->has('code') ? 'is-invalid' : '' }}" id="{{ $id }}code" name="code" value="{{ $val('code', $airline?->code) }}" required minlength="2" maxlength="3" pattern="[A-Za-z0-9]{2,3}">
                    <div class="invalid-feedback">{{ $e->first('code') ?: '2–3 characters.' }}</div>
                </div>
                <div class="col-6">
                    <label class="form-label required" for="{{ $id }}seats">Default seat capacity</label>
                    <input type="number" class="form-control {{ $e->has('seats') ? 'is-invalid' : '' }}" id="{{ $id }}seats" name="seats" value="{{ $val('seats', $airline?->seats ?? 180) }}" required min="1" max="1000">
                    <div class="invalid-feedback">{{ $e->first('seats') ?: 'Between 1 and 1000.' }}</div>
                </div>
                <div class="col-6 d-flex align-items-end">
                    <div class="form-check form-switch mb-2">
                        <input type="hidden" name="is_active" value="0">
                        <input class="form-check-input" type="checkbox" role="switch" id="{{ $id }}active" name="is_active" value="1" @checked($val('is_active', $airline?->is_active ?? true))>
                        <label class="form-check-label" for="{{ $id }}active">Active</label>
                    </div>
                </div>
                <div class="col-12"><p class="small text-muted mb-0">Flights of inactive airlines are hidden from customer search.</p></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                <button class="btn btn-primary">{{ $airline ? 'Save changes' : 'Add airline' }}</button>
            </div>
        </form>
    </div>
</div>
