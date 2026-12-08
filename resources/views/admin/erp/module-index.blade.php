@extends('admin.layouts.app')

@section('content')
<div class="container-fluid flex-grow-1 container-p-y">
    <!-- Hero Header -->
    <div class="card gf-dash-hero mb-4">
        <div class="card-body p-4 d-flex flex-wrap justify-content-between align-items-center gap-3">
            <div>
                <span class="gf-dash-hero-eyebrow">
                    <i class="bx bx-layer"></i> Enterprise ERP Module
                </span>
                <h3 class="gf-dash-hero-title">{{ $title }}</h3>
                <p class="gf-dash-hero-sub">{{ $subtitle }}</p>
            </div>
        </div>
    </div>

    <!-- Summary KPI Cards -->
    @if(!empty($stats))
    <div class="row g-3 mb-4">
        @foreach($stats as $idx => $stat)
        @php
            $accent = $idx % 2 === 0 ? 'rose' : 'success';
            $bxMap = [
                'bi-building' => 'bx-buildings',
                'bi-check-circle' => 'bx-check-circle',
                'bi-receipt' => 'bx-receipt',
                'bi-currency-rupee' => 'bx-rupee',
                'bi-box-seam' => 'bx-box',
                'bi-layers' => 'bx-layer',
                'bi-truck' => 'bx-package',
                'bi-file-earmark-text' => 'bx-file',
                'bi-percent' => 'bx-pie-chart-alt',
                'bi-cash-stack' => 'bx-money',
                'bi-award' => 'bx-award',
                'bi-patch-check' => 'bx-badge-check',
                'bi-ticket-perforated' => 'bx-purchase-tag',
                'bi-wallet2' => 'bx-wallet',
                'bi-safe' => 'bx-credit-card',
                'bi-gift' => 'bx-gift',
                'bi-journal-bookmark' => 'bx-book-bookmark',
                'bi-journal-check' => 'bx-book-content',
                'bi-file-earmark-ruled' => 'bx-spreadsheet',
                'bi-megaphone' => 'bx-broadcast',
                'bi-globe' => 'bx-globe',
                'bi-door-open' => 'bx-door-open',
                'bi-flower1' => 'bx-spa',
                'bi-tools' => 'bx-wrench',
                'bi-exclamation-triangle' => 'bx-error',
                'bi-hourglass-split' => 'bx-time-five',
            ];
            $bxIcon = $bxMap[$stat['icon'] ?? ''] ?? 'bx-bar-chart-alt-2';
        @endphp
        <div class="col-12 col-sm-6 col-md-4 col-lg-3">
            <div class="card gf-kpi-card gf-kpi-accent-{{ $accent }} h-100">
                <div class="card-body p-3 d-flex justify-content-between align-items-center">
                    <div>
                        <span class="gf-kpi-label">{{ $stat['label'] }}</span>
                        <h4 class="gf-kpi-value">{{ $stat['value'] }}</h4>
                    </div>
                    <div class="gf-kpi-icon gf-kpi-icon-{{ $accent }}">
                        <i class="bx {{ $bxIcon }}"></i>
                    </div>
                </div>
            </div>
        </div>
        @endforeach
    </div>
    @endif

    <!-- Data Table Card -->
    <div class="card">
        <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2 border-bottom">
            <h5 class="mb-0 fw-semibold">{{ $title }} List</h5>
            <span class="badge bg-label-primary">{{ $paginator->total() }} Records</span>
        </div>
        <div class="card-body p-0">
            @if($records->isEmpty())
                <div class="text-center py-5 px-3">
                    <div class="mb-3 text-muted">
                        <i class="bx bx-folder-open" style="font-size: 3rem;"></i>
                    </div>
                    <h6 class="fw-semibold mb-1">No {{ $title }} records yet</h6>
                    <p class="text-muted small mb-0">Records created via POS, API, or operations will appear here automatically.</p>
                </div>
            @else
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                @foreach($columns as $col)
                                    <th>{{ $col }}</th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($records as $row)
                                <tr>
                                    @foreach($row as $cell)
                                        <td>{{ $cell }}</td>
                                    @endforeach
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @if($paginator->hasPages())
                <div class="p-3 border-top">
                    {{ $paginator->links() }}
                </div>
                @endif
            @endif
        </div>
    </div>
</div>
@endsection
