@extends('layouts.admin')

@section('title', 'Airline Management')
@section('breadcrumbs')<li class="breadcrumb-item active" aria-current="page">Airlines</li>@endsection

@php
    // Reopen the right modal after a validation error.
    $openModal = collect(session('errors')?->getBags() ?? [])->keys()->first(fn ($k) => str_starts_with($k, 'airline'));
@endphp

@section('content')
    <x-page-header subtitle="Airlines operating your flights. The default seat capacity pre-fills economy seats on new flights.">
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#airlineModal"><i class="bi bi-plus-lg me-1"></i>Add airline</button>
    </x-page-header>

    <div class="card card-table">
        <div class="card-header">
            <form class="filter-bar w-100" method="GET" role="search">
                <div class="input-icon"><i class="bi bi-search"></i><input type="search" name="q" class="form-control" placeholder="Search name or code" value="{{ request('q') }}" aria-label="Search airlines"></div>
                <div class="fb-actions"><button class="btn btn-primary btn-sm">Search</button></div>
            </form>
        </div>
        @if ($airlines->isEmpty())
            <x-empty-state icon="building" title="No airlines yet">
                <p>Add the airlines whose flights you sell.</p>
                <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#airlineModal">Add airline</button>
            </x-empty-state>
        @else
            <div class="table-responsive">
                <table class="table table-modern table-stack">
                    <thead><tr><th>Airline</th><th>Code</th><th>Default seats</th><th>Flights</th><th>Status</th><th class="text-end">Actions</th></tr></thead>
                    <tbody>
                        @foreach ($airlines as $a)
                            <tr>
                                <td data-label="Airline"><div class="d-flex align-items-center gap-2"><x-airline-mark :airline="$a" size="sm" /><span class="cell-title">{{ $a->name }}</span></div></td>
                                <td data-label="Code" class="ref-code">{{ $a->code ?? '—' }}</td>
                                <td data-label="Default seats">{{ $a->seats }}</td>
                                <td data-label="Flights"><a href="{{ route('admin.flights.index', ['airline' => $a->airline_id]) }}">{{ $a->flights_count }}</a></td>
                                <td data-label="Status"><span class="badge-soft badge-soft-{{ $a->is_active ? 'success' : 'secondary' }}">{{ $a->is_active ? 'Active' : 'Inactive' }}</span></td>
                                <td class="td-actions text-end">
                                    <button class="btn btn-light btn-sm" data-bs-toggle="modal" data-bs-target="#airlineModal{{ $a->airline_id }}"><i class="bi bi-pencil"></i> Edit</button>
                                    <form method="POST" action="{{ route('admin.airlines.destroy', $a) }}" class="d-inline">@csrf @method('DELETE')
                                        <button class="btn btn-light btn-sm text-danger" data-confirm="Delete {{ $a->name }}? Airlines with flights can't be deleted." data-confirm-title="Delete airline?" data-confirm-button="Delete" aria-label="Delete {{ $a->name }}"><i class="bi bi-trash"></i></button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    @include('admin.airlines._modal', ['airline' => null, 'id' => 'airlineModal', 'bag' => 'airline'])
    @foreach ($airlines as $a)
        @include('admin.airlines._modal', ['airline' => $a, 'id' => 'airlineModal' . $a->airline_id, 'bag' => 'airline' . $a->airline_id])
    @endforeach
@endsection

@if ($openModal)
    @push('scripts')
        <script>document.addEventListener('DOMContentLoaded', () => bootstrap.Modal.getOrCreateInstance(document.getElementById(@json($openModal === 'airline' ? 'airlineModal' : 'airlineModal' . substr($openModal, 7)))).show());</script>
    @endpush
@endif
