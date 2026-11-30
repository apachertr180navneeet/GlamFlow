<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ config('app.name', 'GlamFlow') }} - Salon & Spa Management System</title>

    <link rel="icon" type="image/x-icon" href="{{ asset('assets/admin/img/favicon/favicon.ico') }}" />
    <link rel="shortcut icon" type="image/png" href="{{ asset('assets/admin/img/favicon/favicon-32x32.png') }}" />

    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Outfit:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- Boxicons -->
    <link rel="stylesheet" href="{{ asset('assets/admin/vendor/fonts/boxicons.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/admin/css/welcome.css') }}">
</head>
<body>

    <!-- Ambient Glowing Orbs -->
    <div class="ambient-glow-1"></div>
    <div class="ambient-glow-2"></div>
    <div class="ambient-glow-3"></div>

    <!-- Header Navigation -->
    <header>
        <div class="nav-container">
            <a href="{{ url('/') }}" class="brand-logo">
                <div class="brand-icon">
                    <i class="bx bx-spa"></i>
                </div>
                <div class="brand-text">
                    GlamFlow <span class="brand-tag">ERP</span>
                </div>
            </a>

            <div>
                @auth
                    <a href="{{ route('admin.dashboard') }}" class="btn-launch">
                        <i class="bx bx-layout"></i> Open Dashboard
                    </a>
                @else
                    <a href="{{ route('admin.login') }}" class="btn-launch">
                        <i class="bx bx-lock-open-alt"></i> Sign In
                    </a>
                @endauth
            </div>
        </div>
    </header>

    <!-- Hero Section -->
    <main>
        <section class="hero">
            <div class="badge-pill">
                <i class="bx bxs-badge-check"></i> Enterprise Salon & Spa Management Platform
            </div>

            <h1 class="hero-title">
                Effortless Operations for Modern Salons & Spas
            </h1>

            <p class="hero-subtitle">
                Welcome to {{ config('app.name', 'GlamFlow') }}. Simplify appointments, manage staff and payroll, process billing, track inventory, and grow customer relationships with complete ease.
            </p>

            <div class="hero-actions">
                @auth
                    <a href="{{ route('admin.dashboard') }}" class="btn-primary-action">
                        <i class="bx bx-tachometer"></i> Go to Dashboard
                    </a>
                @else
                    <a href="{{ route('admin.login') }}" class="btn-primary-action">
                        <i class="bx bx-user-check"></i> Operator Portal Login
                    </a>
                @endauth
            </div>
        </section>

        <!-- Features Showcase -->
        <section class="features">
            <div class="section-header">
                <h2 class="section-title">Core Management Capabilities</h2>
                <p class="section-desc">Everything needed to run high-performing multi-branch salons and luxury spas</p>
            </div>

            <div class="features-grid">
                <!-- Feature 1 -->
                <div class="feature-card">
                    <div class="feature-icon-wrapper">
                        <i class="bx bx-calendar-check"></i>
                    </div>
                    <h3 class="feature-title">Smart Appointment Scheduling</h3>
                    <p class="feature-text">Real-time slot allocation, stylist assignment, check-in tracking, and automated service reminders for maximum chair utilization.</p>
                </div>

                <!-- Feature 2 -->
                <div class="feature-card">
                    <div class="feature-icon-wrapper icon-sky">
                        <i class="bx bx-id-card"></i>
                    </div>
                    <h3 class="feature-title">Staff & Payroll Operations</h3>
                    <p class="feature-text">Track daily attendance, working shifts, automated commission calculations, salary advances, and monthly payrolls.</p>
                </div>

                <!-- Feature 3 -->
                <div class="feature-card">
                    <div class="feature-icon-wrapper icon-emerald">
                        <i class="bx bx-credit-card"></i>
                    </div>
                    <h3 class="feature-title">POS & Split Billing</h3>
                    <p class="feature-text">Fast billing with tax support, split payment modes (Cash, Card, UPI), discount vouchers, and integrated package redemptions.</p>
                </div>

                <!-- Feature 4 -->
                <div class="feature-card">
                    <div class="feature-icon-wrapper icon-amber">
                        <i class="bx bx-gift"></i>
                    </div>
                    <h3 class="feature-title">Packages & Client CRM</h3>
                    <p class="feature-text">Curated service bundles, prepaid customer balances, comprehensive client histories, and birthday greeting automations.</p>
                </div>

                <!-- Feature 5 -->
                <div class="feature-card">
                    <div class="feature-icon-wrapper icon-pink">
                        <i class="bx bx-closet"></i>
                    </div>
                    <h3 class="feature-title">Laundry & Inventory Cycle</h3>
                    <p class="feature-text">Track salon laundry orders, send items for processing, monitor receive statuses, and record vendor payouts with full accountability.</p>
                </div>

                <!-- Feature 6 -->
                <div class="feature-card">
                    <div class="feature-icon-wrapper icon-violet">
                        <i class="bx bx-buildings"></i>
                    </div>
                    <h3 class="feature-title">Multi-Branch Architecture</h3>
                    <p class="feature-text">Manage multiple stores and branches with granular role permissions, central expense ledgers, and exportable financial reports.</p>
                </div>
            </div>
        </section>

        <!-- System Status Bar -->
        <section class="system-status">
            <div class="status-box">
                <div class="status-items">
                    <div class="status-indicator">
                        <span class="status-dot"></span> System Operational
                    </div>
                    <span class="system-pill"><i class="bx bx-server"></i> Laravel v{{ Illuminate\Foundation\Application::VERSION }}</span>
                    <span class="system-pill"><i class="bx bx-code-curly"></i> PHP v{{ PHP_VERSION }}</span>
                </div>
                <div>
                    <a href="{{ route('admin.login') }}" class="staff-access-link">
                        Staff Access &rarr;
                    </a>
                </div>
            </div>
        </section>
    </main>

    <!-- Footer -->
    <footer>
        <p>&copy; {{ date('Y') }} {{ config('app.name', 'GlamFlow') }}. All rights reserved. &bull; <a href="{{ route('admin.login') }}">Admin Login</a></p>
    </footer>

</body>
</html>

