<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Customer Portal') - {{ config('app.name', 'Glamora') }}</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css" rel="stylesheet">
    <style>
        :root {
            --cf-dark: #44343A;
            --cf-rose: #B76E79;
            --cf-rose-dark: #9F5964;
            --cf-bg: #F8F3EF;
            --cf-border: rgba(183, 110, 121, 0.2);
        }
        body { background: var(--cf-bg); font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; color: #332A2D; min-height: 100vh; }
        .cf-sidebar { width: 248px; background: var(--cf-dark); color: #EFE5E2; min-height: 100vh; position: fixed; top: 0; left: 0; z-index: 1040; transition: transform 0.25s ease; }
        .cf-brand { padding: 1.25rem; border-bottom: 1px solid rgba(255,255,255,0.08); display: flex; align-items: center; gap: 0.65rem; color: #fff; text-decoration: none; font-weight: 700; font-size: 1.15rem; }
        .cf-brand span span { color: #E8C7B8; }
        .cf-nav { padding: 1rem 0.75rem; }
        .cf-nav .nav-link { color: #E8D9D4; border-radius: 10px; padding: 0.65rem 0.9rem; margin-bottom: 0.25rem; display: flex; align-items: center; gap: 0.65rem; font-size: 0.92rem; font-weight: 500; }
        .cf-nav .nav-link:hover { color: #fff; background: rgba(232, 199, 184, 0.14); }
        .cf-nav .nav-link.active { color: #fff; background: linear-gradient(135deg, #B76E79 0%, #9F5964 100%); font-weight: 600; }
        .cf-nav .nav-link i { font-size: 1.2rem; }
        .cf-main { margin-left: 248px; min-height: 100vh; display: flex; flex-direction: column; }
        .cf-topbar { background: #fff; border-bottom: 1px solid var(--cf-border); padding: 0.85rem 1.5rem; display: flex; align-items: center; justify-content: space-between; position: sticky; top: 0; z-index: 1020; }
        .cf-content { padding: 1.5rem; flex: 1; }
        .cf-card { background: #fff; border: 1px solid var(--cf-border); border-radius: 14px; box-shadow: 0 3px 14px rgba(68, 52, 58, 0.04); }
        .cf-kpi-icon { width: 44px; height: 44px; border-radius: 12px; display: flex; align-items: center; justify-content: center; font-size: 1.35rem; background: rgba(183, 110, 121, 0.14); color: var(--cf-rose-dark); }
        .btn-rose { background: linear-gradient(135deg, #B76E79 0%, #9F5964 100%); border: none; color: #fff; font-weight: 600; }
        .btn-rose:hover { color: #fff; filter: brightness(1.05); }
        @media (max-width: 991.98px) {
            .cf-sidebar { transform: translateX(-100%); }
            .cf-sidebar.show { transform: translateX(0); }
            .cf-main { margin-left: 0; }
        }
    </style>
</head>
<body>
    <aside class="cf-sidebar" id="cfSidebar">
        <a href="{{ route('customer.dashboard') }}" class="cf-brand">
            <img src="{{ asset('assets/admin/img/glamora-logo.svg') }}" alt="Logo" style="height:28px;">
            <span>Glam<span>ora</span> <small class="text-white-50 fw-normal fs-6">Client</small></span>
        </a>
        <nav class="cf-nav nav flex-column">
            <a class="nav-link {{ request()->routeIs('customer.dashboard') ? 'active' : '' }}" href="{{ route('customer.dashboard') }}"><i class="bx bx-home-circle"></i> Dashboard</a>
            <a class="nav-link {{ request()->routeIs('customer.appointments') ? 'active' : '' }}" href="{{ route('customer.appointments') }}"><i class="bx bx-calendar-heart"></i> My Appointments</a>
            <a class="nav-link {{ request()->routeIs('customer.invoices') ? 'active' : '' }}" href="{{ route('customer.invoices') }}"><i class="bx bx-receipt"></i> My Invoices</a>
            <a class="nav-link {{ request()->routeIs('customer.memberships') ? 'active' : '' }}" href="{{ route('customer.memberships') }}"><i class="bx bx-id-card"></i> Memberships &amp; Packs</a>
            <a class="nav-link {{ request()->routeIs('customer.wallet') ? 'active' : '' }}" href="{{ route('customer.wallet') }}"><i class="bx bx-wallet"></i> Wallet &amp; Loyalty</a>
            <a class="nav-link {{ request()->routeIs('customer.profile') ? 'active' : '' }}" href="{{ route('customer.profile') }}"><i class="bx bx-user-circle"></i> Profile &amp; Password</a>
            <hr class="border-light my-3 opacity-25">
            <a class="nav-link" href="{{ route('book.catalog') }}"><i class="bx bx-calendar-plus"></i> Book New Visit</a>
            <form action="{{ route('customer.logout') }}" method="POST">
                @csrf
                <button type="submit" class="nav-link w-100 border-0 bg-transparent text-start text-danger"><i class="bx bx-log-out"></i> Sign Out</button>
            </form>
        </nav>
    </aside>

    <div class="cf-main">
        <header class="cf-topbar">
            <div class="d-flex align-items-center gap-2">
                <button class="btn btn-sm btn-outline-secondary d-lg-none" type="button" onclick="document.getElementById('cfSidebar').classList.toggle('show')"><i class="bx bx-menu fs-5"></i></button>
                <h5 class="mb-0 fw-semibold">@yield('page_title', 'My Account')</h5>
            </div>
            <div class="d-flex align-items-center gap-2">
                <div class="text-end d-none d-sm-block">
                    <div class="fw-semibold small">{{ $customer->name ?? auth()->user()->full_name }}</div>
                    <div class="text-muted" style="font-size:0.75rem;">{{ $customer->mobile ?? '' }}@if(!empty($customer->vip_tier)) &bull; {{ $customer->vip_tier }}@endif</div>
                </div>
                <span class="rounded-circle d-inline-flex align-items-center justify-content-center fw-bold" style="width:36px;height:36px;background:rgba(183,110,121,0.16);color:#9F5964;">
                    {{ strtoupper(substr($customer->name ?? 'C', 0, 1)) }}
                </span>
            </div>
        </header>

        <main class="cf-content">
            @foreach(['success' => 'success', 'error' => 'danger', 'info' => 'info'] as $key => $type)
                @if(session($key))
                    <div class="alert alert-{{ $type }} alert-dismissible fade show border-0 shadow-sm">{{ session($key) }}<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
                @endif
            @endforeach
            @yield('content')
        </main>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
