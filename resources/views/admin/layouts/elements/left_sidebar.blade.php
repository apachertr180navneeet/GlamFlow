<aside id="layout-menu" class="layout-menu menu-vertical menu bg-menu-theme">
	<div class="app-brand demo d-flex align-items-center justify-content-between px-3">
		<a href="{{route('admin.dashboard')}}" class="app-brand-link text-decoration-none flex-grow-1 me-2 overflow-hidden d-flex align-items-center gap-2">
			<img src="{{ asset('assets/admin/img/glamora-logo.svg') }}" alt="Glamora Logo" class="gf-sidebar-logo">
			<span class="app-brand-text demo menu-text fw-bold text-nowrap gf-s-955b13">Glam<span class="gf-s-7ddff8">ora</span></span>
		</a>
		<a href="javascript:void(0);" class="layout-menu-toggle menu-link text-large flex-shrink-0 d-flex align-items-center justify-content-center p-2 rounded-circle d-xl-none gf-s-439306" aria-label="Close Sidebar">
			<i class="bx bx-chevron-left bx-sm align-middle gf-s-eadaf6"></i>
		</a>
	</div>
	<div class="menu-inner-shadow"></div>
	@php
		$isAdmin = auth()->check() && auth()->user()->hasRole('Admin');
	@endphp
	<ul class="menu-inner py-1">
		<!-- 1. CORE & BILLING -->
		<li class="menu-header small text-uppercase"><span class="menu-header-text">CORE &amp; FRONT DESK</span></li>
		<li class="menu-item {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}">
			<a href="{{ route('admin.dashboard') }}" class="menu-link">
				<i class="menu-icon tf-icons bx bx-grid-alt"></i>
				<div>Dashboard</div>
			</a>
		</li>

		@if($isAdmin || auth()->user()->can('view appointments'))
		<li class="menu-item {{ request()->routeIs('admin.appointments.*') || request()->routeIs('admin.erp.online-bookings.*') ? 'active open' : '' }}">
			<a href="javascript:void(0);" class="menu-link menu-toggle">
				<i class="menu-icon tf-icons bx bx-calendar-event"></i>
				<div>Appointments</div>
			</a>
			<ul class="menu-sub">
				<li class="menu-item {{ request()->routeIs('admin.appointments.index') ? 'active' : '' }}">
					<a href="{{ route('admin.appointments.index') }}" class="menu-link"><div>All Appointments</div></a>
				</li>
				<li class="menu-item {{ request()->routeIs('admin.appointments.calendar') ? 'active' : '' }}">
					<a href="{{ route('admin.appointments.calendar') }}" class="menu-link"><div>Calendar View</div></a>
				</li>
				<li class="menu-item {{ request()->routeIs('admin.erp.online-bookings.*') ? 'active' : '' }}">
					<a href="{{ route('admin.erp.online-bookings.index') }}" class="menu-link"><div>Online Bookings</div></a>
				</li>
			</ul>
		</li>
		@endif

		@if($isAdmin || auth()->user()->can('view pos'))
		<li class="menu-item {{ request()->routeIs('admin.erp.pos.*') ? 'active' : '' }}">
			<a href="{{ route('admin.erp.pos.index') }}" class="menu-link">
				<i class="menu-icon tf-icons bx bx-receipt"></i>
				<div>POS &amp; Billing</div>
			</a>
		</li>
		@endif

		<!-- 2. COMPANY & BRANCHES -->
		@if($isAdmin || auth()->user()->can('view stores') || auth()->user()->can('view branches'))
		<li class="menu-header small text-uppercase"><span class="menu-header-text">COMPANY &amp; BRANCHES</span></li>
		<li class="menu-item {{ request()->routeIs('admin.erp.companies.*') || request()->routeIs('admin.stores.*') || request()->routeIs('admin.branches.*') ? 'active open' : '' }}">
			<a href="javascript:void(0);" class="menu-link menu-toggle">
				<i class="menu-icon tf-icons bx bx-buildings"></i>
				<div>Organization</div>
			</a>
			<ul class="menu-sub">
				@if($isAdmin)
				<li class="menu-item {{ request()->routeIs('admin.erp.companies.*') ? 'active' : '' }}">
					<a href="{{ route('admin.erp.companies.index') }}" class="menu-link"><div>Companies</div></a>
				</li>
				@endif
				@can('view stores')
				<li class="menu-item {{ request()->routeIs('admin.stores.*') ? 'active' : '' }}">
					<a href="{{ route('admin.stores.index') }}" class="menu-link"><div>Stores</div></a>
				</li>
				@endcan
				@can('view branches')
				<li class="menu-item {{ request()->routeIs('admin.branches.*') ? 'active' : '' }}">
					<a href="{{ route('admin.branches.index') }}" class="menu-link"><div>Branches</div></a>
				</li>
				@endcan
			</ul>
		</li>
		@endif

		<!-- 3. CUSTOMERS & RETENTION -->
		@if($isAdmin || auth()->user()->can('view customers') || auth()->user()->can('view packages') || auth()->user()->can('view feedbacks'))
		<li class="menu-header small text-uppercase"><span class="menu-header-text">CUSTOMERS &amp; RETENTION</span></li>
		<li class="menu-item {{ request()->routeIs('admin.customers.*') ? 'active open' : '' }}">
			<a href="javascript:void(0);" class="menu-link menu-toggle">
				<i class="menu-icon tf-icons bx bx-group"></i>
				<div>Customer CRM</div>
			</a>
			<ul class="menu-sub">
				@can('view customers')
				<li class="menu-item {{ request()->routeIs('admin.customers.index') ? 'active' : '' }}">
					<a href="{{ route('admin.customers.index') }}" class="menu-link"><div>All Customers</div></a>
				</li>
				@endcan
				@can('view birthday customers')
				<li class="menu-item {{ request()->routeIs('admin.customers.birthdays') ? 'active' : '' }}">
					<a href="{{ route('admin.customers.birthdays') }}" class="menu-link"><div>Birthday Customers</div></a>
				</li>
				@endcan
				@can('view birthday msg logs')
				<li class="menu-item {{ request()->routeIs('admin.customers.birthday-msg-logs') ? 'active' : '' }}">
					<a href="{{ route('admin.customers.birthday-msg-logs') }}" class="menu-link"><div>Birthday Msg Logs</div></a>
				</li>
				@endcan
			</ul>
		</li>

		<li class="menu-item {{ request()->routeIs('admin.erp.memberships.*') || request()->routeIs('admin.packages.*') || request()->routeIs('admin.erp.coupons.*') || request()->routeIs('admin.erp.loyalty-wallet.*') || request()->routeIs('admin.erp.gift-cards.*') ? 'active open' : '' }}">
			<a href="javascript:void(0);" class="menu-link menu-toggle">
				<i class="menu-icon tf-icons bx bx-award"></i>
				<div>Loyalty &amp; Plans</div>
			</a>
			<ul class="menu-sub">
				@if($isAdmin)
				<li class="menu-item {{ request()->routeIs('admin.erp.memberships.*') ? 'active' : '' }}">
					<a href="{{ route('admin.erp.memberships.index') }}" class="menu-link"><div>Memberships</div></a>
				</li>
				@endif
				@can('view packages')
				<li class="menu-item {{ request()->routeIs('admin.packages.*') ? 'active' : '' }}">
					<a href="{{ route('admin.packages.index') }}" class="menu-link"><div>Packages</div></a>
				</li>
				@endcan
				@if($isAdmin)
				<li class="menu-item {{ request()->routeIs('admin.erp.coupons.*') ? 'active' : '' }}">
					<a href="{{ route('admin.erp.coupons.index') }}" class="menu-link"><div>Coupons &amp; Offers</div></a>
				</li>
				<li class="menu-item {{ request()->routeIs('admin.erp.loyalty-wallet.*') ? 'active' : '' }}">
					<a href="{{ route('admin.erp.loyalty-wallet.index') }}" class="menu-link"><div>Loyalty &amp; Wallet</div></a>
				</li>
				<li class="menu-item {{ request()->routeIs('admin.erp.gift-cards.*') ? 'active' : '' }}">
					<a href="{{ route('admin.erp.gift-cards.index') }}" class="menu-link"><div>Gift Cards</div></a>
				</li>
				@endif
			</ul>
		</li>

		<li class="menu-item {{ request()->routeIs('admin.feedbacks.*') || request()->routeIs('admin.erp.complaints.*') ? 'active open' : '' }}">
			<a href="javascript:void(0);" class="menu-link menu-toggle">
				<i class="menu-icon tf-icons bx bx-star"></i>
				<div>Feedback &amp; Reviews</div>
			</a>
			<ul class="menu-sub">
				@can('view feedbacks')
				<li class="menu-item {{ request()->routeIs('admin.feedbacks.*') ? 'active' : '' }}">
					<a href="{{ route('admin.feedbacks.index') }}" class="menu-link"><div>Customer Feedback</div></a>
				</li>
				@endcan
				@if($isAdmin)
				<li class="menu-item {{ request()->routeIs('admin.erp.complaints.*') ? 'active' : '' }}">
					<a href="{{ route('admin.erp.complaints.index') }}" class="menu-link"><div>Complaints</div></a>
				</li>
				@endif
			</ul>
		</li>
		@endif

		<!-- 4. SERVICES & SPA -->
		@if($isAdmin || auth()->user()->can('view services') || auth()->user()->can('view service categories') || auth()->user()->can('view service durations'))
		<li class="menu-header small text-uppercase"><span class="menu-header-text">SERVICES &amp; SPA</span></li>
		<li class="menu-item {{ request()->routeIs('admin.services.*') || request()->routeIs('admin.service-categories.*') || request()->routeIs('admin.durations.*') ? 'active open' : '' }}">
			<a href="javascript:void(0);" class="menu-link menu-toggle">
				<i class="menu-icon tf-icons bx bx-cut"></i>
				<div>Service Catalog</div>
			</a>
			<ul class="menu-sub">
				@can('view services')
				<li class="menu-item {{ request()->routeIs('admin.services.*') ? 'active' : '' }}">
					<a href="{{ route('admin.services.index') }}" class="menu-link"><div>Services</div></a>
				</li>
				@endcan
				@can('view service categories')
				<li class="menu-item {{ request()->routeIs('admin.service-categories.*') ? 'active' : '' }}">
					<a href="{{ route('admin.service-categories.index') }}" class="menu-link"><div>Category Master</div></a>
				</li>
				@endcan
				@can('view service durations')
				<li class="menu-item {{ request()->routeIs('admin.durations.*') ? 'active' : '' }}">
					<a href="{{ route('admin.durations.index') }}" class="menu-link"><div>Duration Master</div></a>
				</li>
				@endcan
			</ul>
		</li>
		@if($isAdmin)
		<li class="menu-item {{ request()->routeIs('admin.erp.spa.*') ? 'active' : '' }}">
			<a href="{{ route('admin.erp.spa.index') }}" class="menu-link">
				<i class="menu-icon tf-icons bx bx-spa"></i>
				<div>Spa &amp; Wellness</div>
			</a>
		</li>
		@endif
		@endif

		<!-- 5. INVENTORY, PURCHASE & ASSETS -->
		@if($isAdmin || auth()->user()->can('view items') || auth()->user()->can('view laundry orders'))
		<li class="menu-header small text-uppercase"><span class="menu-header-text">INVENTORY &amp; ASSETS</span></li>
		<li class="menu-item {{ request()->routeIs('admin.erp.inventory.*') || request()->routeIs('admin.erp.purchase.*') || request()->routeIs('admin.items.*') || request()->routeIs('admin.laundry-orders.*') || request()->routeIs('admin.erp.equipments.*') ? 'active open' : '' }}">
			<a href="javascript:void(0);" class="menu-link menu-toggle">
				<i class="menu-icon tf-icons bx bx-box"></i>
				<div>Stock &amp; Purchase</div>
			</a>
			<ul class="menu-sub">
				@if($isAdmin)
				<li class="menu-item {{ request()->routeIs('admin.erp.inventory.*') ? 'active' : '' }}">
					<a href="{{ route('admin.erp.inventory.index') }}" class="menu-link"><div>Inventory (FIFO)</div></a>
				</li>
				<li class="menu-item {{ request()->routeIs('admin.erp.purchase.*') ? 'active' : '' }}">
					<a href="{{ route('admin.erp.purchase.index') }}" class="menu-link"><div>Purchase &amp; Suppliers</div></a>
				</li>
				<li class="menu-item {{ request()->routeIs('admin.erp.equipments.*') ? 'active' : '' }}">
					<a href="{{ route('admin.erp.equipments.index') }}" class="menu-link"><div>Equipment &amp; Assets</div></a>
				</li>
				@endif
				@can('view items')
				<li class="menu-item {{ request()->routeIs('admin.items.*') ? 'active' : '' }}">
					<a href="{{ route('admin.items.index') }}" class="menu-link"><div>Item Master</div></a>
				</li>
				@endcan
				@can('view laundry orders')
				<li class="menu-item {{ request()->routeIs('admin.laundry-orders.*') ? 'active' : '' }}">
					<a href="{{ route('admin.laundry-orders.index') }}" class="menu-link"><div>Laundry Orders</div></a>
				</li>
				@endcan
			</ul>
		</li>
		@endif

		<!-- 6. STAFF, HR & COMMISSIONS -->
		@if($isAdmin || auth()->user()->can('view staffs') || auth()->user()->can('view attendances') || auth()->user()->can('view payrols') || auth()->user()->can('view payrolls'))
		<li class="menu-header small text-uppercase"><span class="menu-header-text">STAFF, HR &amp; PAYROLL</span></li>
		<li class="menu-item {{ request()->routeIs('admin.staffs.*') || request()->routeIs('admin.attendances.*') || request()->routeIs('admin.leave-requests.*') || request()->routeIs('admin.holidays.*') || request()->routeIs('admin.payrolls.*') || request()->routeIs('admin.advances.*') || request()->routeIs('admin.erp.commissions.*') ? 'active open' : '' }}">
			<a href="javascript:void(0);" class="menu-link menu-toggle">
				<i class="menu-icon tf-icons bx bx-id-card"></i>
				<div>HR &amp; Commissions</div>
			</a>
			<ul class="menu-sub">
				@can('view staffs')
				<li class="menu-item {{ request()->routeIs('admin.staffs.*') ? 'active' : '' }}">
					<a href="{{ route('admin.staffs.index') }}" class="menu-link"><div>Staff Master</div></a>
				</li>
				@endcan
				@if($isAdmin)
				<li class="menu-item {{ request()->routeIs('admin.erp.commissions.*') ? 'active' : '' }}">
					<a href="{{ route('admin.erp.commissions.index') }}" class="menu-link"><div>Commissions</div></a>
				</li>
				@endif
				@can('view attendances')
				<li class="menu-item {{ request()->routeIs('admin.attendances.*') ? 'active' : '' }}">
					<a href="{{ route('admin.attendances.index') }}" class="menu-link"><div>Attendance</div></a>
				</li>
				@endcan
				@can('view leave requests')
				<li class="menu-item {{ request()->routeIs('admin.leave-requests.*') ? 'active' : '' }}">
					<a href="{{ route('admin.leave-requests.index') }}" class="menu-link"><div>Leave Requests</div></a>
				</li>
				@endcan
				@can('view holidays')
				<li class="menu-item {{ request()->routeIs('admin.holidays.*') ? 'active' : '' }}">
					<a href="{{ route('admin.holidays.index') }}" class="menu-link"><div>Holiday Master</div></a>
				</li>
				@endcan
				@can('view payrolls')
				<li class="menu-item {{ request()->routeIs('admin.payrolls.*') ? 'active' : '' }}">
					<a href="{{ route('admin.payrolls.index') }}" class="menu-link"><div>Payroll</div></a>
				</li>
				@endcan
				@can('view advances')
				<li class="menu-item {{ request()->routeIs('admin.advances.*') ? 'active' : '' }}">
					<a href="{{ route('admin.advances.index') }}" class="menu-link"><div>Employee Advances</div></a>
				</li>
				@endcan
			</ul>
		</li>
		@endif

		<!-- 7. ACCOUNTS, GST & EXPENSES -->
		@if($isAdmin || auth()->user()->can('view expenses'))
		<li class="menu-header small text-uppercase"><span class="menu-header-text">ACCOUNTS &amp; FINANCE</span></li>
		<li class="menu-item {{ request()->routeIs('admin.erp.accounts.*') || request()->routeIs('admin.erp.gst.*') || request()->routeIs('admin.expenses.*') || request()->routeIs('admin.expense-categories.*') ? 'active open' : '' }}">
			<a href="javascript:void(0);" class="menu-link menu-toggle">
				<i class="menu-icon tf-icons bx bx-wallet"></i>
				<div>Finance &amp; Tax</div>
			</a>
			<ul class="menu-sub">
				@if($isAdmin)
				<li class="menu-item {{ request()->routeIs('admin.erp.accounts.*') ? 'active' : '' }}">
					<a href="{{ route('admin.erp.accounts.index') }}" class="menu-link"><div>Accounts &amp; Vouchers</div></a>
				</li>
				<li class="menu-item {{ request()->routeIs('admin.erp.gst.*') ? 'active' : '' }}">
					<a href="{{ route('admin.erp.gst.index') }}" class="menu-link"><div>GST &amp; Tax</div></a>
				</li>
				@endif
				@can('view expenses')
				<li class="menu-item {{ request()->routeIs('admin.expenses.*') || request()->routeIs('admin.expense-categories.*') ? 'active' : '' }}">
					<a href="{{ route('admin.expenses.index') }}" class="menu-link"><div>Expenses</div></a>
				</li>
				@endcan
			</ul>
		</li>
		@endif

		<!-- 8. MARKETING & NOTIFICATIONS -->
		@if($isAdmin || auth()->user()->can('view crm') || auth()->user()->can('view sms logs') || auth()->user()->can('view whatsapp logs') || auth()->user()->can('view email logs'))
		<li class="menu-header small text-uppercase"><span class="menu-header-text">MARKETING &amp; LOGS</span></li>
		<li class="menu-item {{ request()->routeIs('admin.erp.marketing.*') || request()->routeIs('admin.crm.*') ? 'active open' : '' }}">
			<a href="javascript:void(0);" class="menu-link menu-toggle">
				<i class="menu-icon tf-icons bx bx-broadcast"></i>
				<div>Campaigns &amp; Logs</div>
			</a>
			<ul class="menu-sub">
				@if($isAdmin)
				<li class="menu-item {{ request()->routeIs('admin.erp.marketing.*') ? 'active' : '' }}">
					<a href="{{ route('admin.erp.marketing.index') }}" class="menu-link"><div>Marketing Campaigns</div></a>
				</li>
				@endif
				<li class="menu-item {{ request()->routeIs('admin.crm.sms.*') ? 'active' : '' }}">
					<a href="{{ route('admin.crm.sms.index') }}" class="menu-link"><div>SMS Logs</div></a>
				</li>
				<li class="menu-item {{ request()->routeIs('admin.crm.whatsapp.*') ? 'active' : '' }}">
					<a href="{{ route('admin.crm.whatsapp.index') }}" class="menu-link"><div>WhatsApp Logs</div></a>
				</li>
				<li class="menu-item {{ request()->routeIs('admin.crm.email.*') ? 'active' : '' }}">
					<a href="{{ route('admin.crm.email.index') }}" class="menu-link"><div>Email Logs</div></a>
				</li>
			</ul>
		</li>
		@endif

		<!-- 9. REPORTS & ANALYTICS -->
		@if($isAdmin || auth()->user()->can('view reports') || auth()->user()->can('view sales reports') || auth()->user()->can('view customer reports') || auth()->user()->can('view staff reports') || auth()->user()->can('view expense reports'))
		<li class="menu-header small text-uppercase"><span class="menu-header-text">REPORTS &amp; ANALYTICS</span></li>
		<li class="menu-item {{ request()->routeIs('admin.reports.*') || request()->routeIs('admin.attendances.report') || request()->routeIs('admin.erp-reports.*') ? 'active open' : '' }}">
			<a href="javascript:void(0);" class="menu-link menu-toggle">
				<i class="menu-icon tf-icons bx bx-line-chart"></i>
				<div>All Reports</div>
			</a>
			<ul class="menu-sub">
				<li class="menu-item {{ request()->routeIs('admin.reports.sales') ? 'active' : '' }}">
					<a href="{{ route('admin.reports.sales') }}" class="menu-link"><div>Sales Reports</div></a>
				</li>
				<li class="menu-item {{ request()->routeIs('admin.reports.customers') ? 'active' : '' }}">
					<a href="{{ route('admin.reports.customers') }}" class="menu-link"><div>Customer Reports</div></a>
				</li>
				<li class="menu-item {{ request()->routeIs('admin.reports.staff') ? 'active' : '' }}">
					<a href="{{ route('admin.reports.staff') }}" class="menu-link"><div>Staff Reports</div></a>
				</li>
				<li class="menu-item {{ request()->routeIs('admin.reports.expenses') ? 'active' : '' }}">
					<a href="{{ route('admin.reports.expenses') }}" class="menu-link"><div>Expense Reports</div></a>
				</li>
				<li class="menu-item {{ request()->routeIs('admin.reports.laundry') ? 'active' : '' }}">
					<a href="{{ route('admin.reports.laundry') }}" class="menu-link"><div>Laundry Report</div></a>
				</li>
				<li class="menu-item {{ request()->routeIs('admin.reports.store-ledger') ? 'active' : '' }}">
					<a href="{{ route('admin.reports.store-ledger') }}" class="menu-link"><div>Store Ledger</div></a>
				</li>
				<li class="menu-item {{ request()->routeIs('admin.reports.package-usage') ? 'active' : '' }}">
					<a href="{{ route('admin.reports.package-usage') }}" class="menu-link"><div>Package Usage</div></a>
				</li>
				<li class="menu-item {{ request()->routeIs('admin.attendances.report') ? 'active' : '' }}">
					<a href="{{ route('admin.attendances.report') }}" class="menu-link"><div>Attendance Report</div></a>
				</li>
				<li class="menu-item {{ request()->routeIs('admin.reports.outstanding') ? 'active' : '' }}">
					<a href="{{ route('admin.reports.outstanding') }}" class="menu-link"><div>Outstanding Report</div></a>
				</li>
				@if($isAdmin)
				<li class="menu-item">
					<a href="{{ route('admin.erp-reports.fifo-valuation.export') }}" class="menu-link"><div>FIFO Valuation (Excel)</div></a>
				</li>
				@endif
			</ul>
		</li>
		@endif

		<!-- 10. ADMINISTRATION & SETTINGS -->
		@if($isAdmin || auth()->user()->can('view users') || auth()->user()->can('view settings') || auth()->user()->can('view activity logs'))
		<li class="menu-header small text-uppercase"><span class="menu-header-text">ADMINISTRATION</span></li>
		<li class="menu-item {{ request()->routeIs('admin.users.*') || request()->routeIs('admin.roles.*') || request()->routeIs('admin.permissions.*') || request()->routeIs('admin.activity-logs.*') || request()->routeIs('admin.settings.*') ? 'active open' : '' }}">
			<a href="javascript:void(0);" class="menu-link menu-toggle">
				<i class="menu-icon tf-icons bx bx-cog"></i>
				<div>System &amp; Access</div>
			</a>
			<ul class="menu-sub">
				@can('view users')
				<li class="menu-item {{ request()->routeIs('admin.users.*') ? 'active' : '' }}">
					<a href="{{ route('admin.users.index') }}" class="menu-link"><div>Users</div></a>
				</li>
				@endcan
				@if($isAdmin)
				<li class="menu-item {{ request()->routeIs('admin.subscriptions.*') ? 'active' : '' }}">
					<a href="{{ route('admin.subscriptions.index') }}" class="menu-link"><div>Subscription Plans</div></a>
				</li>
				<li class="menu-item {{ request()->routeIs('admin.roles.*') ? 'active' : '' }}">
					<a href="{{ route('admin.roles.index') }}" class="menu-link"><div>Roles</div></a>
				</li>
				<li class="menu-item {{ request()->routeIs('admin.permissions.*') ? 'active' : '' }}">
					<a href="{{ route('admin.permissions.index') }}" class="menu-link"><div>Permissions</div></a>
				</li>
				@endif
				@can('view activity logs')
				<li class="menu-item {{ request()->routeIs('admin.activity-logs.*') ? 'active' : '' }}">
					<a href="{{ route('admin.activity-logs.index') }}" class="menu-link"><div>Activity Logs</div></a>
				</li>
				@endcan
				@can('view settings')
				<li class="menu-item {{ request()->routeIs('admin.settings.*') ? 'active' : '' }}">
					<a href="{{ route('admin.settings.index') }}" class="menu-link"><div>Company Settings</div></a>
				</li>
				@endcan
			</ul>
		</li>
		@endif
	</ul>
</aside>
