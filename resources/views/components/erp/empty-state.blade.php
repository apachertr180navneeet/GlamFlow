@props([
    'icon' => 'bi-inbox',
    'title' => 'No records found',
    'message' => 'Try adjusting your filters or create a new record.',
])

<div class="text-center py-5 px-3">
    <div class="mb-3 text-muted">
        <i class="bi {{ $icon }}" style="font-size: 2.5rem;"></i>
    </div>
    <h6 class="fw-semibold mb-1">{{ $title }}</h6>
    <p class="text-muted small mb-3">{{ $message }}</p>
    {{ $slot }}
</div>
