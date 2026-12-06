@props(['icon' => 'inbox', 'title'])
<div {{ $attributes->merge(['class' => 'empty-state']) }}>
    <span class="empty-icon"><i class="bi bi-{{ $icon }}"></i></span>
    <h3>{{ $title }}</h3>
    @if (trim($slot) !== '')
        <div>{{ $slot }}</div>
    @endif
</div>
