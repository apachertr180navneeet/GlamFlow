<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class StaffCommission extends Model
{
    use HasFactory;

    protected $fillable = [
        'company_id',
        'branch_id',
        'invoice_id',
        'invoice_item_id',
        'staff_id',
        'commission_rule_id',
        'settlement_id',
        'role_type',
        'base_amount',
        'commission_amount',
        'status',
    ];

    protected $casts = [
        'base_amount' => 'decimal:2',
        'commission_amount' => 'decimal:2',
    ];

    public function staff()
    {
        return $this->belongsTo(Staff::class);
    }

    public function rule()
    {
        return $this->belongsTo(CommissionRule::class, 'commission_rule_id');
    }
}
