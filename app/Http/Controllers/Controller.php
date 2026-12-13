<?php

namespace App\Http\Controllers;

use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Foundation\Validation\ValidatesRequests;
use Illuminate\Routing\Controller as BaseController;

class Controller extends BaseController
{
    use AuthorizesRequests, ValidatesRequests;

    /**
     * Returns the authenticated user's company_id when scoped to a single company
     * (Company Admin, Branch Manager, etc.), or null for global Admin.
     */
    protected function scopedCompanyId(): ?int
    {
        $user = auth()->user();
        if (!$user || $user->hasRole('Admin')) {
            return null;
        }
        return $user->company_id ? (int) $user->company_id : -1;
    }

    /**
     * Abort with 403 if a company-scoped user tries to access another company's record.
     */
    protected function assertCompanyAccess($recordCompanyId): void
    {
        $scopedId = $this->scopedCompanyId();
        if ($scopedId !== null && (int) $recordCompanyId !== $scopedId) {
            abort(403, 'Unauthorized: you can only access data belonging to your own company.');
        }
    }
}
