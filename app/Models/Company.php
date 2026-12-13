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
        'logo',
        'is_active',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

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
