@extends('layouts.admin')

@section('title', 'Airport Management')
@section('breadcrumbs')<li class="breadcrumb-item active" aria-current="page">Airports</li>@endsection

@section('content')
    <x-page-header subtitle="Airports customers can fly from and to. Featured airports appear as destinations on the homepage.">
        <a href="{{ route('admin.airports.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i>Add airport</a>
    </x-page-header>

    <div class="card card-table">
        <div class="card-header">
            <form class="filter-bar w-100" method="GET" role="search">
                <div class="input-icon"><i class="bi bi-search"></i><input type="search" name="q" class="form-control" placeholder="Code, name or city" value="{{ request('q') }}" aria-label="Search airports"></div>
                <div class="fb-actions"><button class="btn btn-primary btn-sm">Search</button></div>
            </form>
        </div>
        @if ($airports->isEmpty())
            <x-empty-state icon="geo-alt" title="No airports found">
                <a href="{{ route('admin.airports.create') }}" class="btn btn-primary btn-sm">Add airport</a>
            </x-empty-state>
        @else
            <div class="table-responsive">
                <table class="table table-modern table-stack">
                    <thead><tr><th>Code</th><th>Airport</th><th>City</th><th>Flights</th><th>Homepage</th><th>Status</th><th class="text-end">Actions</th></tr></thead>
                    <tbody>
                        @foreach ($airports as $a)
                            <tr>
                                <td data-label="Code" class="ref-code">{{ $a->code }}</td>
                                <td data-label="Airport"><div class="d-flex align-items-center gap-2">@if ($a->imageUrl())<img src="{{ $a->imageUrl() }}" alt="" width="40" height="30" class="rounded object-fit-cover">@endif<span class="cell-title">{{ $a->name }}</span></div></td>
                                <td data-label="City">{{ $a->city }}<div class="cell-sub">{{ $a->country }}</div></td>
                                <td data-label="Flights">{{ $a->departures_count }} out · {{ $a->arrivals_count }} in</td>
                                <td data-label="Homepage">@if ($a->is_featured)<span class="badge-soft badge-soft-primary">Featured</span>@else<span class="text-muted">—</span>@endif</td>
                                <td data-label="Status"><span class="badge-soft badge-soft-{{ $a->is_active ? 'success' : 'secondary' }}">{{ $a->is_active ? 'Active' : 'Inactive' }}</span></td>
                                <td class="td-actions text-end">
                                    <a href="{{ route('admin.airports.edit', $a) }}" class="btn btn-light btn-sm"><i class="bi bi-pencil"></i> Edit</a>
                                    <form method="POST" action="{{ route('admin.airports.destroy', $a) }}" class="d-inline">@csrf @method('DELETE')
                                        <button class="btn btn-light btn-sm text-danger" data-confirm="Delete {{ $a->label() }}? Airports used by flights can't be deleted." data-confirm-title="Delete airport?" data-confirm-button="Delete" aria-label="Delete {{ $a->code }}"><i class="bi bi-trash"></i></button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if ($airports->hasPages())<div class="card-footer">{{ $airports->links() }}</div>@endif
        @endif
    </div>
@endsection
