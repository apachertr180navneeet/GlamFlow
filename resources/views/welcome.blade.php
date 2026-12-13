<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ config('app.name', 'Glamora') }} — Luxury Beauty & Salon Management</title>

    <link rel="icon" type="image/x-icon" href="{{ asset('assets/admin/img/favicon/favicon.ico') }}" />
    <link rel="shortcut icon" type="image/png" href="{{ asset('assets/admin/img/favicon/favicon-32x32.png') }}" />

    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Outfit:wght@400;500;600;700;800&family=Playfair+Display:ital,wght@0,500;0,600;1,400;1,500;1,600&display=swap" rel="stylesheet">

    <!-- Boxicons -->
    <link rel="stylesheet" href="{{ asset('assets/admin/vendor/fonts/boxicons.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/admin/css/welcome.css') }}?v={{ filemtime(public_path('assets/admin/css/welcome.css')) }}">
</head>
<body>

    <!-- Subtle Ambient Mesh Background -->
    <div class="ambient-layer" aria-hidden="true">
        <div class="ambient-orb orb-1"></div>
        <div class="ambient-orb orb-2"></div>
        <div class="ambient-orb orb-3"></div>
        <div class="ambient-grid"></div>
    </div>

    <!-- Header Navigation -->
    <header class="site-header">
        <div class="container nav-container">
            <a href="{{ url('/') }}" class="brand-logo">
                <img src="{{ asset('assets/admin/img/glamora-logo.svg') }}" alt="{{ config('app.name', 'Glamora') }} Logo" class="glam-welcome-logo">
                <div class="brand-text">
                    {{ config('app.name', 'Glamora') }} <span class="brand-tag">Luxury</span>
                </div>
            </a>

            <nav class="nav-links" aria-label="Primary navigation">
                <a href="#capabilities" class="nav-link">Capabilities</a>
                <a href="#operations" class="nav-link">Workflow</a>
                <a href="#platform" class="nav-link">Platform</a>
                <a href="{{ route('book.catalog') }}" class="nav-link">Online Booking</a>
            </nav>

            <div class="nav-actions">
                @auth
                    <a href="{{ route('admin.dashboard') }}" class="btn-launch">
                        <i class="bx bx-layout"></i>
                        <span>Open Dashboard</span>
                    </a>
                @else
                    <a href="{{ route('admin.login') }}" class="btn-launch">
                        <i class="bx bx-lock-open-alt"></i>
                        <span>Sign In</span>
                    </a>
                @endauth
            </div>
        </div>
    </header>

    <main>
        <!-- Split Editorial Hero Section -->
        <section class="hero">
            <div class="container hero-grid">
                <div class="hero-content">
                    <div class="badge-pill">
                        <span class="badge-spark"></span>
                        <span>Luxury Salon &amp; Spa ERP</span>
                    </div>

                    <h1 class="hero-title">
                        Manage Beauty <br>
                        <span class="hero-title-accent">Effortlessly.</span>
                    </h1>

                    <p class="hero-subtitle">
                        The refined command center for modern salons and luxury spas. Orchestrate appointments, staff commissions, GST split billing, prepaid packages, and multi-branch growth in one calm workspace.
                    </p>

                    <div class="hero-actions">
                        @auth
                            <a href="{{ route('admin.dashboard') }}" class="btn-primary-action">
                                <i class="bx bx-tachometer"></i>
                                <span>Go to Dashboard</span>
                            </a>
                        @else
                            <a href="{{ route('admin.login') }}" class="btn-primary-action">
                                <i class="bx bx-user-check"></i>
                                <span>Operator Portal Login</span>
                            </a>
                        @endauth

                        <a href="{{ route('book.catalog') }}" class="btn-secondary-action">
                            <i class="bx bx-calendar-heart"></i>
                            <span>Browse Services</span>
                        </a>
                    </div>

                    <div class="hero-trust">
                        <div class="trust-item">
                            <i class="bx bx-check-shield"></i>
                            <span>Role-Based Access</span>
                        </div>
                        <div class="trust-divider"></div>
                        <div class="trust-item">
                            <i class="bx bx-buildings"></i>
                            <span>Multi-Branch Ready</span>
                        </div>
                        <div class="trust-divider"></div>
                        <div class="trust-item">
                            <i class="bx bx-receipt"></i>
                            <span>GST &amp; Split POS</span>
                        </div>
                    </div>
                </div>

                <!-- Live Studio Preview Mockup (Pure HTML/CSS) -->
                <div class="hero-visual" aria-hidden="true">
                    <div class="preview-card preview-main">
                        <div class="preview-header">
                            <div class="preview-dots">
                                <span></span><span></span><span></span>
                            </div>
                            <span class="preview-title">Studio Command Center</span>
                            <span class="preview-live"><span class="live-dot"></span> Live</span>
                        </div>

                        <div class="preview-kpis">
                            <div class="kpi-tile">
                                <span class="kpi-label">Today's Bookings</span>
                                <span class="kpi-value">48</span>
                                <span class="kpi-trend positive"><i class="bx bx-trending-up"></i> +14%</span>
                            </div>
                            <div class="kpi-tile">
                                <span class="kpi-label">Active Stylists</span>
                                <span class="kpi-value">12 / 14</span>
                                <span class="kpi-trend neutral">86% Utilized</span>
                            </div>
                        </div>

                        <div class="preview-chart-card">
                            <div class="chart-head">
                                <span>Weekly Revenue Pulse</span>
                                <span class="chart-pill">All Branches</span>
                            </div>
                            <div class="chart-bars">
                                <div class="bar-col"><span style="height: 44%"></span><small>M</small></div>
                                <div class="bar-col"><span style="height: 62%"></span><small>T</small></div>
                                <div class="bar-col"><span style="height: 55%"></span><small>W</small></div>
                                <div class="bar-col"><span style="height: 78%"></span><small>T</small></div>
                                <div class="bar-col"><span style="height: 92%" class="active"></span><small>F</small></div>
                                <div class="bar-col"><span style="height: 85%"></span><small>S</small></div>
                                <div class="bar-col"><span style="height: 68%"></span><small>S</small></div>
                            </div>
                        </div>

                        <div class="preview-schedule">
                            <div class="schedule-row">
                                <div class="schedule-time">11:30</div>
                                <div class="schedule-info">
                                    <strong>Bridal Glow Facial</strong>
                                    <span>Suite 02 &bull; Stylist Meera</span>
                                </div>
                                <span class="schedule-badge done">In Room</span>
                            </div>
                            <div class="schedule-row">
                                <div class="schedule-time">12:15</div>
                                <div class="schedule-info">
                                    <strong>Keratin Signature Spa</strong>
                                    <span>Chair 04 &bull; Stylist Rohan</span>
                                </div>
                                <span class="schedule-badge next">Checked In</span>
                            </div>
                        </div>
                    </div>

                    <!-- Floating Split-Payment Accent Card -->
                    <div class="floating-card float-bottom">
                        <div class="float-icon">
                            <i class="bx bx-credit-card-alt"></i>
                        </div>
                        <div class="float-body">
                            <strong>Split POS Settled</strong>
                            <span>UPI + Card &bull; Invoice #INV-2048</span>
                        </div>
                        <span class="float-check"><i class="bx bx-check"></i></span>
                    </div>

                    <!-- Floating Branch Sync Pill -->
                    <div class="floating-card float-top">
                        <span class="status-dot-sm"></span>
                        <span>3 Branches Synced</span>
                    </div>
                </div>
            </div>
        </section>

        <!-- Key Highlights Strip -->
        <section class="highlights-strip">
            <div class="container">
                <div class="highlights-grid">
                    <div class="highlight-item">
                        <span class="highlight-num">6+</span>
                        <span class="highlight-label">Integrated ERP Modules</span>
                    </div>
                    <div class="highlight-item">
                        <span class="highlight-num">100%</span>
                        <span class="highlight-label">Branch &amp; Company Isolation</span>
                    </div>
                    <div class="highlight-item">
                        <span class="highlight-num">GST</span>
                        <span class="highlight-label">Ready Split-Payment POS</span>
                    </div>
                    <div class="highlight-item">
                        <span class="highlight-num">360&deg;</span>
                        <span class="highlight-label">Client CRM &amp; Retention</span>
                    </div>
                </div>
            </div>
        </section>

        <!-- Bento Capabilities Showcase -->
        <section id="capabilities" class="features">
            <div class="container">
                <div class="section-header">
                    <span class="section-eyebrow">Core Capabilities</span>
                    <h2 class="section-title">Everything needed to run a flagship salon</h2>
                    <p class="section-desc">Purpose-built operations uniting front desk hospitality, stylist performance, inventory, and financial clarity.</p>
                </div>

                <div class="bento-grid">
                    <!-- Feature 1 (Wide) -->
                    <article class="feature-card feature-wide">
                        <div class="feature-card-top">
                            <div class="feature-icon-wrapper">
                                <i class="bx bx-calendar-check"></i>
                            </div>
                            <span class="feature-tag">Front Desk</span>
                        </div>
                        <h3 class="feature-title">Smart Appointment Scheduling</h3>
                        <p class="feature-text">Real-time slot allocation, stylist assignment, check-in tracking, and automated service reminders built for maximum chair utilization across busy days.</p>
                        <div class="mini-chips">
                            <span><i class="bx bx-time-five"></i> Live Slots</span>
                            <span><i class="bx bx-bell"></i> Auto Reminders</span>
                            <span><i class="bx bx-user"></i> Stylist Sync</span>
                        </div>
                    </article>

                    <!-- Feature 2 -->
                    <article class="feature-card">
                        <div class="feature-card-top">
                            <div class="feature-icon-wrapper icon-gold">
                                <i class="bx bx-id-card"></i>
                            </div>
                            <span class="feature-tag">HR &amp; Payroll</span>
                        </div>
                        <h3 class="feature-title">Staff &amp; Payroll Operations</h3>
                        <p class="feature-text">Track daily attendance, shifts, automated commission calculations, salary advances, and monthly payroll cycles.</p>
                    </article>

                    <!-- Feature 3 -->
                    <article class="feature-card">
                        <div class="feature-card-top">
                            <div class="feature-icon-wrapper icon-emerald">
                                <i class="bx bx-credit-card"></i>
                            </div>
                            <span class="feature-tag">Checkout</span>
                        </div>
                        <h3 class="feature-title">POS &amp; Split Billing</h3>
                        <p class="feature-text">Fast tax-ready invoicing with split payments (Cash, Card, UPI), discount vouchers, and package redemptions.</p>
                    </article>

                    <!-- Feature 4 -->
                    <article class="feature-card">
                        <div class="feature-card-top">
                            <div class="feature-icon-wrapper icon-amber">
                                <i class="bx bx-gift"></i>
                            </div>
                            <span class="feature-tag">Loyalty</span>
                        </div>
                        <h3 class="feature-title">Packages &amp; Client CRM</h3>
                        <p class="feature-text">Curated service bundles, prepaid wallets, rich client histories, and birthday greeting automations.</p>
                    </article>

                    <!-- Feature 5 -->
                    <article class="feature-card">
                        <div class="feature-card-top">
                            <div class="feature-icon-wrapper icon-rose">
                                <i class="bx bx-closet"></i>
                            </div>
                            <span class="feature-tag">Back Office</span>
                        </div>
                        <h3 class="feature-title">Laundry &amp; Inventory Cycle</h3>
                        <p class="feature-text">Track salon laundry orders, vendor processing, receive statuses, and stock movements with full accountability.</p>
                    </article>

                    <!-- Feature 6 -->
                    <article class="feature-card">
                        <div class="feature-card-top">
                            <div class="feature-icon-wrapper icon-gold">
                                <i class="bx bx-bar-chart-alt-2"></i>
                            </div>
                            <span class="feature-tag">Analytics</span>
                        </div>
                        <h3 class="feature-title">GST &amp; Financial Reports</h3>
                        <p class="feature-text">Monitor daily sales summaries, GSTR-3B tax reports, FIFO stock valuation, and client lifetime value in real time.</p>
                    </article>

                    <!-- Feature 7 (Wide) -->
                    <article class="feature-card feature-wide">
                        <div class="feature-card-top">
                            <div class="feature-icon-wrapper icon-plum">
                                <i class="bx bx-buildings"></i>
                            </div>
                            <span class="feature-tag">Enterprise</span>
                        </div>
                        <h3 class="feature-title">Multi-Branch Architecture</h3>
                        <p class="feature-text">Oversee multiple stores and branches with granular Spatie role permissions, central expense ledgers, isolated company data, and exportable Excel &amp; PDF reports.</p>
                        <div class="mini-chips">
                            <span><i class="bx bx-shield-quarter"></i> RBAC Permissions</span>
                            <span><i class="bx bx-file"></i> PDF &amp; Excel Exports</span>
                            <span><i class="bx bx-line-chart"></i> Branch Analytics</span>
                        </div>
                    </article>
                </div>
            </div>
        </section>

        <!-- Seamless Workflow Section -->
        <section id="operations" class="workflow">
            <div class="container">
                <div class="section-header">
                    <span class="section-eyebrow">Operational Rhythm</span>
                    <h2 class="section-title">From arrival to checkout in three seamless steps</h2>
                </div>

                <div class="workflow-grid">
                    <div class="workflow-step">
                        <span class="step-index">01</span>
                        <h3 class="step-title">Book &amp; Check-In</h3>
                        <p class="step-text">Reserve appointments online or at reception with instant stylist, room, and package balance visibility.</p>
                    </div>
                    <div class="workflow-connector" aria-hidden="true">
                        <i class="bx bx-right-arrow-alt"></i>
                    </div>
                    <div class="workflow-step">
                        <span class="step-index">02</span>
                        <h3 class="step-title">Deliver &amp; Track</h3>
                        <p class="step-text">Update service progress, manage spa room turnaround, log laundry cycles, and credit staff commissions automatically.</p>
                    </div>
                    <div class="workflow-connector" aria-hidden="true">
                        <i class="bx bx-right-arrow-alt"></i>
                    </div>
                    <div class="workflow-step">
                        <span class="step-index">03</span>
                        <h3 class="step-title">Bill &amp; Retain</h3>
                        <p class="step-text">Close with split POS payments, send digital receipts, collect feedback, and bring clients back with targeted offers.</p>
                    </div>
                </div>
            </div>
        </section>

        <!-- CTA Banner -->
        <section class="cta-section">
            <div class="container">
                <div class="cta-card">
                    <div class="cta-content">
                        <span class="section-eyebrow">Ready to Elevate</span>
                        <h2 class="cta-title">Step into your salon command center.</h2>
                        <p class="cta-desc">Sign in to manage bookings, staff, POS invoices, and branch analytics — or explore the public service catalog.</p>
                    </div>
                    <div class="cta-actions">
                        @auth
                            <a href="{{ route('admin.dashboard') }}" class="btn-primary-action">
                                <i class="bx bx-layout"></i>
                                <span>Open Dashboard</span>
                            </a>
                        @else
                            <a href="{{ route('admin.login') }}" class="btn-primary-action">
                                <i class="bx bx-lock-open-alt"></i>
                                <span>Operator Login</span>
                            </a>
                        @endauth
                        <a href="{{ route('book.catalog') }}" class="btn-secondary-action">
                            <span>View Catalog</span>
                            <i class="bx bx-right-arrow-alt"></i>
                        </a>
                    </div>
                </div>
            </div>
        </section>

        <!-- System Status Bar -->
        <section id="platform" class="system-status">
            <div class="container">
                <div class="status-box">
                    <div class="status-items">
                        <div class="status-indicator">
                            <span class="status-dot"></span>
                            <span>System Operational</span>
                        </div>
                        <span class="system-pill">
                            <i class="bx bx-server"></i> Laravel v{{ Illuminate\Foundation\Application::VERSION }}
                        </span>
                        <span class="system-pill">
                            <i class="bx bx-code-curly"></i> PHP v{{ PHP_VERSION }}
                        </span>
                    </div>
                    <div>
                        <a href="{{ route('admin.login') }}" class="staff-access-link">
                            Staff Access <i class="bx bx-right-arrow-alt"></i>
                        </a>
                    </div>
                </div>
            </div>
        </section>
    </main>

    <!-- Full-Width Footer -->
    <footer class="site-footer">
        <div class="container footer-container">
            <div class="footer-brand">
                <img src="{{ asset('assets/admin/img/glamora-logo.svg') }}" alt="{{ config('app.name', 'Glamora') }}" class="footer-logo">
                <span>{{ config('app.name', 'Glamora') }}</span>
            </div>

            <p class="footer-copy">&copy; {{ date('Y') }} {{ config('app.name', 'Glamora') }}. All rights reserved.</p>

            <div class="footer-links">
                <a href="{{ route('book.catalog') }}">Online Booking</a>
                <a href="{{ route('admin.login') }}">Admin Login</a>
            </div>
        </div>
    </footer>

</body>
</html>
