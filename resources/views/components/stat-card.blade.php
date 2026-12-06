@props(['icon', 'label', 'value', 'hint' => null, 'tone' => 'primary', 'href' => null])
@php $tag = $href ? 'a' : 'div'; @endphp
<{{ $tag }} @if ($href) href="{{ $href }}" @endif {{ $attributes->merge(['class' => 'stat-card']) }}>
    <span class="sc-icon tone-{{ $tone }}"><i class="bi bi-{{ $icon }}"></i></span>
    <span class="d-block min-w-0">
        <span class="sc-label d-block">{{ $label }}</span>
        <span class="sc-value d-block">{{ $value }}</span>
        @if ($hint)<span class="sc-hint d-block">{{ $hint }}</span>@endif
    </span>
</{{ $tag }}>
