<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Company extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'name',
        'legal_name',
        'code',
        'business_type',
        'email',
        'phone',
        'website',
        'address',
        'city',
        'state',
        'country',
        'pincode',
        'gstin',
        'pan',
        'currency',
        'currency_symbol',
        'timezone',
        'date_format',
        'theme_mode',
        'enabled_modules',
        'subscription_plan_id',
        'subscription_starts_at',
        'subscription_ends_at',
        'subscription_status',
        'subscription_payment_status',
        'last_payment_amount',
        'last_payment_date',
        'logo',
        'is_active',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'enabled_modules' => 'array',
        'subscription_starts_at' => 'date',
        'subscription_ends_at' => 'date',
        'last_payment_date' => 'date',
        'last_payment_amount' => 'decimal:2',
    ];

    /**
     * Canonical SaaS modules that can be assigned per Company.
     * Maps module_key => ['label' => ..., 'keywords' => [permission substrings]].
     */
    public static function availableModules(): array
    {
        return [
            'appointments'       => ['label' => 'Appointments & Calendar', 'keywords' => ['appointments']],
            'online_bookings'    => ['label' => 'Online Bookings',         'keywords' => ['online bookings']],
            'pos'                => ['label' => 'POS & Billing',           'keywords' => ['pos']],
            'stores'             => ['label' => 'Stores',                  'keywords' => ['stores']],
            'branches'           => ['label' => 'Branches',                'keywords' => ['branches']],
            'customers'          => ['label' => 'Customers',               'keywords' => ['customers']],
            'birthday_crm'       => ['label' => 'Birthday Wishes & Logs',  'keywords' => ['birthday']],
            'memberships'        => ['label' => 'Memberships',             'keywords' => ['memberships']],
            'packages'           => ['label' => 'Packages',                'keywords' => ['packages']],
            'coupons'            => ['label' => 'Coupons & Offers',        'keywords' => ['coupons']],
            'loyalty_wallet'     => ['label' => 'Loyalty & Wallet',        'keywords' => ['loyalty wallet']],
            'gift_cards'         => ['label' => 'Gift Cards',              'keywords' => ['gift cards']],
            'feedbacks'          => ['label' => 'Feedback & Reviews',      'keywords' => ['feedbacks']],
            'service_categories' => ['label' => 'Service Categories',      'keywords' => ['service categories']],
            'service_durations'  => ['label' => 'Service Durations',       'keywords' => ['service durations']],
            'services'           => ['label' => 'Services',                'keywords' => ['view services', 'create services', 'edit services', 'delete services']],
            'spa'                => ['label' => 'Spa Management',          'keywords' => ['spa']],
            'items'              => ['label' => 'Item Master',             'keywords' => ['items']],
            'inventory'          => ['label' => 'Inventory & Stock',       'keywords' => ['inventory']],
            'purchase'           => ['label' => 'Purchase & Suppliers',    'keywords' => ['purchase']],
            'equipments'         => ['label' => 'Equipments & Assets',     'keywords' => ['equipments']],
            'complaints'         => ['label' => 'Complaints',              'keywords' => ['complaints']],
            'staffs'             => ['label' => 'Staff Master',            'keywords' => ['staffs']],
            'attendances'        => ['label' => 'Attendance',              'keywords' => ['attendances']],
            'leave_requests'     => ['label' => 'Leave Requests',          'keywords' => ['leave requests']],
            'holidays'           => ['label' => 'Holidays',                'keywords' => ['holidays']],
            'advances'           => ['label' => 'Employee Advances',       'keywords' => ['advances']],
            'payrolls'           => ['label' => 'Payroll',                 'keywords' => ['payrolls']],
            'commissions'        => ['label' => 'Commissions',             'keywords' => ['commissions']],
            'laundry'            => ['label' => 'Laundry Orders',          'keywords' => ['laundry']],
            'expense_categories' => ['label' => 'Expense Categories',      'keywords' => ['expense categories']],
            'expenses'           => ['label' => 'Expenses',                'keywords' => ['view expenses', 'create expenses', 'edit expenses', 'delete expenses']],
            'accounts'           => ['label' => 'Accounts & Finance',      'keywords' => ['accounts']],
            'gst'                => ['label' => 'GST & Taxation',          'keywords' => ['gst']],
            'marketing'          => ['label' => 'Marketing Campaigns',     'keywords' => ['marketing', 'crm']],
            'sms_logs'           => ['label' => 'SMS Logs',                'keywords' => ['sms logs']],
            'whatsapp_logs'      => ['label' => 'WhatsApp Logs',           'keywords' => ['whatsapp logs']],
            'email_logs'         => ['label' => 'Email Logs',              'keywords' => ['email logs']],
            'reports'            => ['label' => 'Reports & Analytics',     'keywords' => ['report', 'ledger', 'sales pdf', 'sales excel', 'package usage']],
            'users'              => ['label' => 'Users',                   'keywords' => ['users']],
            'activity_logs'      => ['label' => 'Activity Logs',           'keywords' => ['activity logs']],
            'settings'           => ['label' => 'Company Settings',        'keywords' => ['settings']],
        ];
    }

    /**
     * Check if this company allows the given Spatie permission name.
     * If enabled_modules is null (not restricted yet), all modules are allowed.
     */
    public function allowsPermission(string $permissionName): bool
    {
        if ($this->enabled_modules === null) {
            return true;
        }

        $enabled = is_array($this->enabled_modules) ? $this->enabled_modules : [];
        $perm = strtolower($permissionName);

        // Global Roles & Permissions management is reserved for global Admin only
        if (str_contains($perm, 'roles') || str_contains($perm, 'permissions')) {
            return false;
        }

        // Always allow basic dashboard & own self-service portal permissions
        if ($perm === 'view dashboard' || str_starts_with($perm, 'view own ') || str_starts_with($perm, 'mark own ') || str_starts_with($perm, 'apply own ') || str_starts_with($perm, 'download own ') || $perm === 'update own profile') {
            return true;
        }

        foreach (static::availableModules() as $key => $meta) {
            foreach ($meta['keywords'] as $kw) {
                if (str_contains($perm, $kw)) {
                    return in_array($key, $enabled, true);
                }
            }
        }

        return true;
    }

    public function stores()
    {
        return $this->hasMany(Store::class);
    }

    public function branches()
    {
        return $this->hasMany(Branch::class);
    }

    public function users()
    {
        return $this->hasMany(User::class);
    }

    public function invoiceSeries()
    {
        return $this->hasMany(InvoiceNumberSeries::class);
    }

    public function subscriptionPlan()
    {
        return $this->belongsTo(SubscriptionPlan::class);
    }

    public function isSubscriptionActive(): bool
    {
        if (!$this->is_active) {
            return false;
        }
        if (in_array($this->subscription_status, ['expired', 'suspended'], true)) {
            return false;
        }
        if ($this->subscription_ends_at && $this->subscription_ends_at->isPast()) {
            return false;
        }
        return true;
    }

    public function daysRemaining(): ?int
    {
        if (!$this->subscription_ends_at) {
            return null;
        }
        $end = $this->subscription_ends_at->copy()->startOfDay();
        $today = now()->startOfDay();

        // For non-trial plans whose start date is in the future, count start -> end
        if ($this->subscription_status !== 'trial' && $this->subscription_starts_at) {
            $start = $this->subscription_starts_at->copy()->startOfDay();
            $from = $start->greaterThan($today) ? $start : $today;
            return (int) $from->diffInDays($end, false);
        }

        return (int) $today->diffInDays($end, false);
    }

    public function totalPeriodDays(): ?int
    {
        if (!$this->subscription_starts_at || !$this->subscription_ends_at) {
            return null;
        }
        return max(0, (int) $this->subscription_starts_at->copy()->startOfDay()->diffInDays($this->subscription_ends_at->copy()->startOfDay(), false));
    }

    public function getLoginSlugAttribute(): string
    {
        return Str::slug($this->name ?: $this->code ?: ('company-' . $this->id));
    }

    public function getLoginUrlAttribute(): string
    {
        $request = app()->bound('request') ? request() : null;
        $scheme = $request ? $request->getScheme() : (parse_url(config('app.url'), PHP_URL_SCHEME) ?: 'http');
        $host = $request ? $request->getHost() : (parse_url(config('app.url'), PHP_URL_HOST) ?: 'localhost');
        $port = $request ? $request->getPort() : parse_url(config('app.url'), PHP_URL_PORT);

        // IP addresses (like 127.0.0.1) cannot have subdomains per RFC/DNS; use .localhost locally
        if ($host === '127.0.0.1' || str_ends_with($host, '.127.0.0.1') || str_ends_with($host, '.localhost')) {
            $host = 'localhost';
        }

        $portSuffix = ($port && !in_array((int) $port, [80, 443], true)) ? ':' . $port : '';

        return "{$scheme}://{$this->login_slug}.{$host}{$portSuffix}/login";
    }

    public static function findByLoginSlug(string $slug): ?self
    {
        $needle = Str::slug($slug);
        return static::where('is_active', true)
            ->get()
            ->first(function (self $company) use ($needle) {
                return $company->login_slug === $needle
                    || Str::slug($company->code) === $needle;
            });
    }
}
