<?php

namespace App\Traits;

use App\Models\Branch;
use App\Models\User;
use App\Services\BranchAccessService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

trait BelongsToBranch
{
    public static function bootBelongsToBranch(): void
    {
        static::creating(function ($model) {
            if (empty($model->branch_id) && Auth::check() && !empty(Auth::user()->branch_id)) {
                $model->branch_id = Auth::user()->branch_id;
            }
        });
    }

    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }

    public function scopeForBranch(Builder $query, ?int $branchId = null): Builder
    {
        $resolvedBranchId = $branchId ?? (Auth::check() ? Auth::user()->branch_id : null);

        if ($resolvedBranchId === null) {
            return $query;
        }

        return $query->where($this->getTable() . '.branch_id', $resolvedBranchId);
    }

    public function scopeForAuthorizedBranches(Builder $query, ?User $user = null): Builder
    {
        $targetUser = $user ?? Auth::user();
        if (!$targetUser) {
            return $query->whereRaw('1 = 0');
        }

        $branchIds = app(BranchAccessService::class)->getAuthorizedBranchIds($targetUser);

        if ($branchIds === null) {
            return $query; // Central admin: unrestricted within company
        }

        if (empty($branchIds)) {
            return $query->whereRaw('1 = 0');
        }

        return $query->whereIn($this->getTable() . '.branch_id', $branchIds);
    }
}
