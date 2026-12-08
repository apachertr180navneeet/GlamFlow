@extends('admin.layouts.app')

@section('content')
<div class="container-xxl flex-grow-1 container-p-y">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
        <div>
            <h4 class="fw-bold mb-1 text-erp-primary">{{ $title }}</h4>
            <p class="text-muted mb-0 small">{{ $subtitle }}</p>
        </div>
    </div>

    @if(!empty($stats))
    <div class="row g-3 mb-4">
        @foreach($stats as $stat)
        <div class="col-12 col-sm-6 col-md-4 col-lg-3">
            <x-erp.stat-card :title="$stat['label']" :value="$stat['value']" :icon="$stat['icon'] ?? 'bi-bar-chart'" />
        </div>
        @endforeach
    </div>
    @endif

    <div class="card erp-card">
        <div class="card-body">
            @if($records->isEmpty())
                <x-erp.empty-state title="No {{ $title }} records yet" message="Records created via POS, API, or operations will appear here automatically." />
            @else
                <div class="table-responsive">
                    <table class="table table-hover align-middle">
                        <thead>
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
                <div class="mt-3">
                    {{ $paginator->links() }}
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
