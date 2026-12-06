@props(['status'])
<span {{ $attributes->merge(['class' => 'badge-soft badge-soft-' . $status->color()]) }}>{{ $status->label() }}</span>
