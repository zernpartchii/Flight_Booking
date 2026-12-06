@php
    $toasts = collect(['success' => ['check-circle-fill', 'text-success'], 'error' => ['exclamation-octagon-fill', 'text-danger'], 'info' => ['info-circle-fill', 'text-primary']])
        ->filter(fn ($v, $key) => session()->has($key));
@endphp
@if ($toasts->isNotEmpty())
    <div class="toast-container position-fixed top-0 end-0 p-3" style="z-index: 1090; margin-top: 4rem;">
        @foreach ($toasts as $key => [$icon, $color])
            <div class="toast show align-items-center border-0 shadow" role="{{ $key === 'error' ? 'alert' : 'status' }}" aria-live="{{ $key === 'error' ? 'assertive' : 'polite' }}" aria-atomic="true"
                 data-bs-autohide="{{ $key === 'error' ? 'false' : 'true' }}" data-bs-delay="6000" data-toast>
                <div class="d-flex">
                    <div class="toast-body d-flex gap-2 align-items-start">
                        <i class="bi bi-{{ $icon }} {{ $color }} fs-5 lh-1"></i>
                        <span>{{ session($key) }}</span>
                    </div>
                    <button type="button" class="btn-close me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button>
                </div>
            </div>
        @endforeach
    </div>
@endif
