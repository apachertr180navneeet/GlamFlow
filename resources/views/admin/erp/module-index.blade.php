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
            <div class="d-flex flex-wrap align-items-center gap-2">
                <span class="badge px-3 py-2 text-white" style="background: rgba(255, 255, 255, 0.14); border: 1px solid rgba(232, 199, 184, 0.4); font-size: 0.82rem; font-weight: 600;">
                    <i class="bx bx-list-ul me-1"></i> {{ $paginator->total() }} Records
                </span>
            </div>
        </div>
    </div>

    <!-- Summary KPI Cards (Consistent 3-Column Layout) -->
    @if(!empty($stats))
    <div class="row g-3 mb-4">
        @foreach($stats as $idx => $stat)
        @php
            $accents = ['rose', 'success', 'warning'];
            $accent = $accents[$idx % 3];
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
        <div class="col-12 col-sm-4">
            <div class="card gf-kpi-card gf-kpi-accent-{{ $accent }} h-100">
                <div class="card-body p-3 d-flex justify-content-between align-items-center">
                    <div>
                        <span class="gf-kpi-label">{{ $stat['label'] }}</span>
                        <h4 class="gf-kpi-value">{{ $stat['value'] }}</h4>
                        <span class="gf-kpi-sub">{{ $stat['sub'] ?? 'Live database metric' }}</span>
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

    <!-- Filter + Data Table Card -->
    <div class="card">
        <div class="card-header border-bottom">
            <form method="GET" action="{{ url()->current() }}" class="row g-2 align-items-center">
                <div class="col-md-6">
                    <input type="text" name="search" value="{{ request('search') }}" class="form-control" placeholder="Search {{ strtolower($title) }}...">
                </div>
                <div class="col-md-6 d-flex gap-2">
                    <button type="submit" class="btn btn-primary">
                        <i class="bx bx-search me-1"></i> Filter
                    </button>
                    <a href="{{ url()->current() }}" class="btn btn-outline-secondary">Reset</a>
                </div>
            </form>
        </div>

        <div class="card-body p-0">
            @if($records->isEmpty())
                <div class="text-center py-5 px-3">
                    <div class="mb-3 text-muted">
                        <i class="bx bx-folder-open" style="font-size: 3rem;"></i>
                    </div>
                    <h6 class="fw-semibold mb-1">No {{ $title }} records found</h6>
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
