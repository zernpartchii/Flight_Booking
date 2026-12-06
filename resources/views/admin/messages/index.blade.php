@extends('layouts.admin')

@section('title', 'Messages & Feedback')
@section('breadcrumbs')<li class="breadcrumb-item active" aria-current="page">Messages</li>@endsection

@section('content')
    <x-page-header subtitle="Messages from the contact form. Publish positive, rated feedback to show it as a testimonial on the homepage." />

    <div class="card card-table">
        <div class="card-header">
            <ul class="nav nav-tabs-modern border-0">
                @foreach (['all' => 'All', 'unread' => 'Unread', 'published' => 'On homepage'] as $k => $l)
                    <li class="nav-item"><a class="nav-link {{ $filter === $k ? 'active' : '' }}" href="{{ route('admin.messages.index', ['filter' => $k]) }}">{{ $l }}</a></li>
                @endforeach
            </ul>
            <form class="filter-bar" method="GET" role="search">
                <input type="hidden" name="filter" value="{{ $filter }}">
                <div class="input-icon"><i class="bi bi-search"></i><input type="search" name="q" class="form-control" placeholder="Search messages" value="{{ request('q') }}" aria-label="Search messages"></div>
                <div class="fb-actions"><button class="btn btn-primary btn-sm">Search</button></div>
            </form>
        </div>
        @forelse ($messages as $m)
            <div class="p-3 p-md-4 border-bottom {{ $m->read_at ? '' : 'bg-primary-subtle bg-opacity-25' }}">
                <div class="d-flex flex-wrap justify-content-between gap-2 mb-2">
                    <div>
                        <strong class="text-dark">{{ $m->name }}</strong> <a href="mailto:{{ $m->email }}" class="small">{{ $m->email }}</a>
                        @unless ($m->read_at)<span class="badge-soft badge-soft-primary ms-1">New</span>@endunless
                        @if ($m->is_published)<span class="badge-soft badge-soft-success ms-1">On homepage</span>@endif
                        <div class="small text-muted">{{ $m->created_at->format('M j, Y g:i A') }}@if ($m->subject) · {{ $m->subject }}@endif</div>
                    </div>
                    @if ($m->rating)<div class="stars" aria-label="{{ $m->rating }} out of 5">{{ str_repeat('★', $m->rating) }}<span class="text-body-tertiary">{{ str_repeat('★', 5 - $m->rating) }}</span></div>@endif
                </div>
                <p class="mb-3" style="white-space: pre-line">{{ $m->message }}</p>
                <div class="d-flex flex-wrap gap-2">
                    <form method="POST" action="{{ route('admin.messages.update', $m) }}">@csrf @method('PATCH')
                        <input type="hidden" name="action" value="{{ $m->read_at ? 'unread' : 'read' }}">
                        <button class="btn btn-light btn-sm">{{ $m->read_at ? 'Mark unread' : 'Mark read' }}</button>
                    </form>
                    <form method="POST" action="{{ route('admin.messages.update', $m) }}">@csrf @method('PATCH')
                        <input type="hidden" name="action" value="{{ $m->is_published ? 'unpublish' : 'publish' }}">
                        <button class="btn btn-{{ $m->is_published ? 'light' : 'outline-primary' }} btn-sm">{{ $m->is_published ? 'Remove from homepage' : 'Publish as testimonial' }}</button>
                    </form>
                    <a href="mailto:{{ $m->email }}?subject={{ rawurlencode('Re: ' . ($m->subject ?: 'Your message')) }}" class="btn btn-light btn-sm"><i class="bi bi-reply me-1"></i>Reply</a>
                    <form method="POST" action="{{ route('admin.messages.destroy', $m) }}" class="ms-auto">@csrf @method('DELETE')
                        <button class="btn btn-light btn-sm text-danger" data-confirm="Delete this message permanently?" data-confirm-title="Delete message?" data-confirm-button="Delete"><i class="bi bi-trash"></i> Delete</button>
                    </form>
                </div>
            </div>
        @empty
            <x-empty-state icon="envelope-open" title="No messages"><p>Messages sent through the contact page appear here.</p></x-empty-state>
        @endforelse
        @if ($messages->hasPages())<div class="card-footer">{{ $messages->links() }}</div>@endif
    </div>
@endsection
