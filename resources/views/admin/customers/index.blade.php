@extends('layouts.admin')

@section('title', 'Customer Management')
@section('breadcrumbs')<li class="breadcrumb-item active" aria-current="page">Customers</li>@endsection

@section('content')
    <x-page-header subtitle="Registered customer accounts. Deactivated accounts can't log in; their bookings are kept." />

    <div class="card card-table">
        <div class="card-header">
            <form class="filter-bar w-100" method="GET" role="search" aria-label="Filter customers">
                <div class="input-icon" style="flex-basis: 16rem"><i class="bi bi-search"></i><input type="search" name="q" class="form-control" placeholder="Name, email or phone" value="{{ request('q') }}" aria-label="Search"></div>
                <select name="status" class="form-select" aria-label="Account status">
                    <option value="">Any status</option>
                    <option value="active" @selected(request('status') === 'active')>Active</option>
                    <option value="inactive" @selected(request('status') === 'inactive')>Deactivated</option>
                </select>
                <div class="fb-actions">
                    <button class="btn btn-primary btn-sm">Filter</button>
                    @if (request()->hasAny(['q', 'status']))<a href="{{ route('admin.customers.index') }}" class="btn btn-light btn-sm">Reset</a>@endif
                </div>
            </form>
        </div>
        @if ($customers->isEmpty())
            <x-empty-state icon="people" title="No customers found"><p>Customers appear here when they register on the website.</p></x-empty-state>
        @else
            <div class="table-responsive">
                <table class="table table-modern table-stack">
                    <thead><tr><th>Customer</th><th>Phone</th><th>Joined</th><th>Bookings</th><th>Paid total</th><th>Status</th><th></th></tr></thead>
                    <tbody>
                        @foreach ($customers as $c)
                            <tr>
                                <td data-label="Customer">
                                    <div class="d-flex align-items-center gap-2">
                                        <span class="avatar">{{ $c->initials() }}</span>
                                        <div class="min-w-0"><a href="{{ route('admin.customers.show', $c) }}" class="cell-title">{{ $c->name }}</a><div class="cell-sub text-truncate">{{ $c->email }}</div></div>
                                    </div>
                                </td>
                                <td data-label="Phone">{{ $c->phone ?: '—' }}</td>
                                <td data-label="Joined">{{ $c->created_at->format('M j, Y') }}</td>
                                <td data-label="Bookings">{{ $c->bookings_count }}</td>
                                <td data-label="Paid total" class="tabular">@money($c->spent ?? 0)</td>
                                <td data-label="Status"><span class="badge-soft badge-soft-{{ $c->is_active ? 'success' : 'secondary' }}">{{ $c->is_active ? 'Active' : 'Deactivated' }}</span></td>
                                <td class="td-actions text-end"><a href="{{ route('admin.customers.show', $c) }}" class="btn btn-light btn-sm">View</a></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if ($customers->hasPages())<div class="card-footer">{{ $customers->links() }}</div>@endif
        @endif
    </div>
@endsection
