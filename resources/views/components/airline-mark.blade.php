@props(['airline', 'size' => ''])
<span {{ $attributes->merge(['class' => "airline-mark {$size}"]) }} style="--hue: {{ $airline->hue() }}" title="{{ $airline->name }}" aria-hidden="true">{{ $airline->mark() }}</span>
