<?php

namespace App\Providers;

use App\Models\Company;
use Illuminate\Support\Facades\Gate;
use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;

class AuthServiceProvider extends ServiceProvider
{
    protected $policies = [
        //
    ];

    public function boot(): void
    {
        Gate::before(function ($user, $ability) {
            // Global Admin always has full access
            if ($user->hasRole('Admin')) {
                return true;
            }

            // 1. Company-level module license check
            if ($user->company_id) {
                static $companyCache = [];
                $cid = (int) $user->company_id;
                if (!array_key_exists($cid, $companyCache)) {
                    $companyCache[$cid] = Company::find($cid);
                }
                $company = $companyCache[$cid];
                if ($company && !$company->allowsPermission((string) $ability)) {
                    return false;
                }
            }

            // 2. User-level Custom Modules strict override
            if ($user->permissions()->exists()) {
                return $user->permissions->contains('name', $ability);
            }

            return null;
        });
    }
}
