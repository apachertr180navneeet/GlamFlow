<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Staff Portal') - {{ config('app.name', 'Glamora') }}</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css" rel="stylesheet">
    <style>
        :root {
            --sf-dark: #141218;
            --sf-gold: #c9a25e;
            --sf-gold-soft: #f5efe3;
            --sf-bg: #f6f5f2;
            --sf-card: #ffffff;
            --sf-border: #ece8e1;
        }
        body {
            background: var(--sf-bg);
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            color: #222;
            min-height: 100vh;
        }
        .sf-sidebar {
            width: 250px;
            background: var(--sf-dark);
            color: #e5e2dc;
            min-height: 100vh;
            position: fixed;
            top: 0;
            left: 0;
            z-index: 1040;
            transition: transform 0.25s ease;
        }
        .sf-brand {
            padding: 1.25rem 1.25rem;
            border-bottom: 1px solid rgba(255,255,255,0.08);
            display: flex;
            align-items: center;
            gap: 0.65rem;
            color: #fff;
            text-decoration: none;
            font-weight: 700;
            font-size: 1.2rem;
        }
        .sf-brand span span { color: var(--sf-gold); }
        .sf-nav { padding: 1rem 0.75rem; }
        .sf-nav .nav-link {
            color: #b8b3aa;
            border-radius: 10px;
            padding: 0.65rem 0.9rem;
            margin-bottom: 0.25rem;
            display: flex;
            align-items: center;
            gap: 0.65rem;
            font-size: 0.92rem;
            font-weight: 500;
            transition: all 0.15s ease;
        }
        .sf-nav .nav-link:hover { color: #fff; background: rgba(255,255,255,0.06); }
        .sf-nav .nav-link.active { color: var(--sf-dark); background: var(--sf-gold); font-weight: 600; }
        .sf-nav .nav-link i { font-size: 1.2rem; }
        .sf-main { margin-left: 250px; min-height: 100vh; display: flex; flex-direction: column; }
        .sf-topbar {
            background: var(--sf-card);
            border-bottom: 1px solid var(--sf-border);
            padding: 0.85rem 1.5rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
            position: sticky;
            top: 0;
            z-index: 1020;
        }
        .sf-content { padding: 1.5rem; flex: 1; }
        .sf-card {
            background: var(--sf-card);
            border: 1px solid var(--sf-border);
            border-radius: 14px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.03);
        }
        .sf-kpi-icon {
            width: 44px; height: 44px; border-radius: 12px;
            display: flex; align-items: center; justify-content: center;
            font-size: 1.35rem; background: var(--sf-gold-soft); color: #8c6a2b;
        }
        .btn-gold {
            background: var(--sf-gold); border-color: var(--sf-gold); color: var(--sf-dark); font-weight: 600;
        }
        .btn-gold:hover { background: #b8914e; border-color: #b8914e; color: var(--sf-dark); }
        @media (max-width: 991.98px) {
            .sf-sidebar { transform: translateX(-100%); }
            .sf-sidebar.show { transform: translateX(0); }
            .sf-main { margin-left: 0; }
        }
    </style>
</head>
<body>
    <aside class="sf-sidebar" id="sfSidebar">
        <a href="{{ route('staff.dashboard') }}" class="sf-brand">
            <img src="{{ asset('assets/admin/img/glamora-logo.svg') }}" alt="Logo" style="height:30px;">
            <span>Glam<span>ora</span> <small class="text-white-50 fw-normal fs-6">Staff</small></span>
        </a>
        <nav class="sf-nav nav flex-column">
            <a class="nav-link {{ request()->routeIs('staff.dashboard') ? 'active' : '' }}" href="{{ route('staff.dashboard') }}">
                <i class="bx bx-home-circle"></i> Dashboard
            </a>
            <a class="nav-link {{ request()->routeIs('staff.appointments') ? 'active' : '' }}" href="{{ route('staff.appointments') }}">
                <i class="bx bx-calendar-check"></i> My Appointments
            </a>
            <a class="nav-link {{ request()->routeIs('staff.attendance') ? 'active' : '' }}" href="{{ route('staff.attendance') }}">
                <i class="bx bx-time-five"></i> Attendance
            </a>
            <a class="nav-link {{ request()->routeIs('staff.leaves') ? 'active' : '' }}" href="{{ route('staff.leaves') }}">
                <i class="bx bx-calendar-minus"></i> Leave Requests
            </a>
            <a class="nav-link {{ request()->routeIs('staff.commissions') ? 'active' : '' }}" href="{{ route('staff.commissions') }}">
                <i class="bx bx-coin-stack"></i> Commissions
            </a>
            <a class="nav-link {{ request()->routeIs('staff.payrolls') ? 'active' : '' }}" href="{{ route('staff.payrolls') }}">
                <i class="bx bx-receipt"></i> Payroll
            </a>
            <a class="nav-link {{ request()->routeIs('staff.profile') ? 'active' : '' }}" href="{{ route('staff.profile') }}">
                <i class="bx bx-user-circle"></i> Profile &amp; Password
            </a>
            <hr class="border-secondary my-3 opacity-25">
            <form action="{{ route('staff.logout') }}" method="POST">
                @csrf
                <button type="submit" class="nav-link w-100 border-0 bg-transparent text-start text-danger">
                    <i class="bx bx-log-out"></i> Sign Out
                </button>
            </form>
        </nav>
    </aside>

    <div class="sf-main">
        <header class="sf-topbar">
            <div class="d-flex align-items-center gap-2">
                <button class="btn btn-sm btn-outline-secondary d-lg-none" type="button" onclick="document.getElementById('sfSidebar').classList.toggle('show')">
                    <i class="bx bx-menu fs-5"></i>
                </button>
                <h5 class="mb-0 fw-semibold">@yield('page_title', 'Dashboard')</h5>
            </div>
            <div class="d-flex align-items-center gap-3">
                <div class="text-end d-none d-sm-block">
                    <div class="fw-semibold small">{{ $staff->full_name ?? auth()->user()->full_name }}</div>
                    <div class="text-muted" style="font-size: 0.75rem;">{{ $staff->position ?? 'Staff' }}@if(isset($staff->branch) && $staff->branch) &bull; {{ $staff->branch->name }}@endif</div>
                </div>
                <span class="rounded-circle d-inline-flex align-items-center justify-content-center fw-bold" style="width:36px;height:36px;background:var(--sf-gold-soft);color:#8c6a2b;">
                    {{ strtoupper(substr($staff->first_name ?? 'S', 0, 1)) }}
                </span>
            </div>
        </header>

        <main class="sf-content">
            @foreach(['success' => 'success', 'error' => 'danger', 'info' => 'info'] as $key => $type)
                @if(session($key))
                    <div class="alert alert-{{ $type }} alert-dismissible fade show border-0 shadow-sm" role="alert">
                        {{ session($key) }}
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                @endif
            @endforeach

            @yield('content')
        </main>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
