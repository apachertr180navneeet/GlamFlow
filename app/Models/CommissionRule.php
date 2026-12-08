<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class CommissionRule extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'company_id',
        'branch_id',
        'name',
        'rule_scope',
        'service_id',
        'product_id',
        'staff_id',
        'calculation_type',
        'value',
        'assistant_share_percentage',
        'apply_on_discounted_amount',
        'is_active',
    ];

    protected $casts = [
        'value' => 'decimal:2',
        'assistant_share_percentage' => 'decimal:2',
        'apply_on_discounted_amount' => 'boolean',
        'is_active' => 'boolean',
    ];

    public function slabs()
    {
        return $this->hasMany(CommissionSlab::class);
    }
}
