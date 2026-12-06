@props(['subtitle' => null])
{{-- The page title lives in the admin top bar; this row holds the description and page actions. --}}
<div class="page-header align-items-center">
    <p class="mb-0">{{ $subtitle }}</p>
    @if (trim($slot) !== '')
        <div class="d-flex flex-wrap gap-2">{{ $slot }}</div>
    @endif
</div>
