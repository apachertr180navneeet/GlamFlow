<?php

namespace App\Traits;

use App\Models\Company;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

trait BelongsToCompany
{
    public static function bootBelongsToCompany(): void
    {
        static::creating(function ($model) {
            if (empty($model->company_id) && Auth::check() && !empty(Auth::user()->company_id)) {
                $model->company_id = Auth::user()->company_id;
            }
        });
    }

    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    public function scopeForCompany(Builder $query, ?int $companyId = null): Builder
    {
        $resolvedCompanyId = $companyId ?? (Auth::check() ? Auth::user()->company_id : null);

        if ($resolvedCompanyId === null) {
            return $query;
        }

        return $query->where($this->getTable() . '.company_id', $resolvedCompanyId);
    }
}
