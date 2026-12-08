<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;

class CompanyScopeService
{
    /**
     * Determine whether a user is a central/super administrator with cross-company visibility.
     */
    public function isCentralAdmin(User $user): bool
    {
        if (method_exists($user, 'hasRole') && $user->hasRole('Super Admin')) {
            return true;
        }

        return $user->role === 'admin' && $user->company_id === null;
    }

    /**
     * Resolve the active company ID for the given user (respecting session switch for central admins).
     */
    public function activeCompanyId(?User $user = null): ?int
    {
        if (!$user) {
            return null;
        }

        if ($this->isCentralAdmin($user)) {
            $sessionCompanyId = session('active_company_id');
            return $sessionCompanyId ? (int) $sessionCompanyId : null;
        }

        return $user->company_id ? (int) $user->company_id : null;
    }

    /**
     * Check whether the user is allowed to access a specific company's records.
     */
    public function canAccessCompany(User $user, int $companyId): bool
    {
        if ($this->isCentralAdmin($user)) {
            return true;
        }

        return (int) $user->company_id === $companyId;
    }

    /**
     * Throw an AuthorizationException if the user cannot access the given company.
     */
    public function assertCompanyAccess(User $user, int $companyId): void
    {
        if (!$this->canAccessCompany($user, $companyId)) {
            throw new AuthorizationException('Unauthorized cross-company data access.');
        }
    }
}
