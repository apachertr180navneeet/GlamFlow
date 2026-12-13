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
        'logo',
        'is_active',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'enabled_modules' => 'array',
    ];

    /**
     * Canonical SaaS modules that can be assigned per Company.
     * Maps module_key => ['label' => ..., 'keywords' => [permission substrings]].
     */
    public static function availableModules(): array
    {
        return [
            'appointments'    => ['label' => 'Appointments & Calendar', 'keywords' => ['appointments']],
            'online_bookings' => ['label' => 'Online Bookings',         'keywords' => ['online bookings']],
            'pos'             => ['label' => 'POS & Billing',           'keywords' => ['pos']],
            'stores_branches' => ['label' => 'Stores & Branches',       'keywords' => ['stores', 'branches']],
            'customers'       => ['label' => 'Customer CRM',            'keywords' => ['customers', 'birthday']],
            'memberships'     => ['label' => 'Memberships',             'keywords' => ['memberships']],
            'packages'        => ['label' => 'Packages',                'keywords' => ['packages']],
            'coupons'         => ['label' => 'Coupons & Offers',        'keywords' => ['coupons']],
            'loyalty_wallet'  => ['label' => 'Loyalty & Wallet',        'keywords' => ['loyalty wallet']],
            'gift_cards'      => ['label' => 'Gift Cards',              'keywords' => ['gift cards']],
            'feedbacks'       => ['label' => 'Feedback & Reviews',      'keywords' => ['feedbacks']],
            'services'        => ['label' => 'Service Catalog',         'keywords' => ['services', 'service categories', 'service durations']],
            'spa'             => ['label' => 'Spa Management',          'keywords' => ['spa']],
            'inventory'       => ['label' => 'Inventory & Stock',       'keywords' => ['inventory', 'items']],
            'purchase'        => ['label' => 'Purchase & Suppliers',    'keywords' => ['purchase']],
            'equipments'      => ['label' => 'Equipments & Assets',     'keywords' => ['equipments']],
            'complaints'      => ['label' => 'Complaints',              'keywords' => ['complaints']],
            'hr_staff'        => ['label' => 'HR, Staff & Attendance',  'keywords' => ['staffs', 'attendances', 'leave requests', 'holidays', 'payrolls', 'advances']],
            'commissions'     => ['label' => 'Commissions',             'keywords' => ['commissions']],
            'laundry'         => ['label' => 'Laundry Orders',          'keywords' => ['laundry']],
            'expenses'        => ['label' => 'Expenses',                'keywords' => ['expenses', 'expense categories']],
            'accounts_gst'    => ['label' => 'Accounts, Finance & GST', 'keywords' => ['accounts', 'gst']],
            'marketing'       => ['label' => 'Marketing & Campaigns',   'keywords' => ['marketing', 'crm', 'sms logs', 'whatsapp logs', 'email logs']],
            'reports'         => ['label' => 'Reports & Analytics',     'keywords' => ['report', 'ledger', 'sales pdf', 'sales excel', 'package usage']],
            'users'           => ['label' => 'Users & Access',          'keywords' => ['users']],
            'settings'        => ['label' => 'Settings & Logs',         'keywords' => ['settings', 'activity logs']],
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
