<?php

namespace App\Services;

use App\Models\Branch;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;

class BranchAccessService
{
    public function __construct(
        private readonly CompanyScopeService $companyScopeService
    ) {}

    /**
     * Return authorized branch IDs for the user, or null if unrestricted (central/company admin).
     *
     * @return int[]|null
     */
    public function getAuthorizedBranchIds(User $user): ?array
    {
        if ($this->companyScopeService->isCentralAdmin($user)) {
            return null;
        }

        if (method_exists($user, 'hasRole') && $user->hasRole('Company Admin')) {
            return Branch::where('company_id', $user->company_id)->pluck('id')->all();
        }

        $pivotIds = $user->accessibleBranches()
            ->when($user->company_id, fn ($q) => $q->where('branches.company_id', $user->company_id))
            ->pluck('branches.id')
            ->all();

        if ($user->branch_id) {
            $pivotIds[] = (int) $user->branch_id;
        }

        return array_values(array_unique(array_map('intval', $pivotIds)));
    }

    /**
     * Check whether the user can access the given branch.
     */
    public function canAccessBranch(User $user, int $branchId): bool
    {
        $branch = Branch::find($branchId);
        if (!$branch) {
            return false;
        }

        if ($branch->company_id && !$this->companyScopeService->canAccessCompany($user, (int) $branch->company_id)) {
            return false;
        }

        $authorizedIds = $this->getAuthorizedBranchIds($user);
        if ($authorizedIds === null) {
            return true;
        }

        return in_array($branchId, $authorizedIds, true);
    }

    /**
     * Throw an AuthorizationException if the user cannot access the given branch.
     */
    public function assertBranchAccess(User $user, int $branchId): void
    {
        if (!$this->canAccessBranch($user, $branchId)) {
            throw new AuthorizationException('Unauthorized branch access.');
        }
    }
}
