@props([
    'title',
    'value',
    'icon' => 'bi-bar-chart-line',
    'trend' => null,
    'color' => 'primary',
])

@php
    $accentMap = [
        'primary' => '#1E40AF',
        'accent' => '#0EA5E9',
        'success' => '#16A34A',
        'warning' => '#F59E0B',
        'danger' => '#DC2626',
    ];
    $borderColor = $accentMap[$color] ?? '#1E40AF';
@endphp

<div class="card erp-card erp-stat-card h-100" style="border-left-color: {{ $borderColor }};">
    <div class="card-body d-flex align-items-center justify-content-between">
        <div>
            <p class="text-muted small mb-1 fw-semibold text-uppercase">{{ $title }}</p>
            <h3 class="mb-0 fw-bold">{{ $value }}</h3>
            @if($trend)
                <small class="text-muted">{{ $trend }}</small>
            @endif
        </div>
        <div class="rounded-circle d-flex align-items-center justify-content-center"
             style="width: 48px; height: 48px; background-color: {{ $borderColor }}1A; color: {{ $borderColor }};">
            <i class="bi {{ $icon }} fs-4"></i>
        </div>
    </div>
</div>
