<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BranchConfig extends Model
{
    use HasFactory;

    protected $fillable = [
        'company_id',
        'branch_id',
        'branch_code',
        'gstin',
        'state_code',
        'tax_inclusive',
        'default_tax_rate',
        'allow_walk_in',
        'allow_online_booking',
        'invoice_prefix',
        'opening_time',
        'closing_time',
        'is_franchise',
        'franchise_owner_name',
        'franchise_owner_phone',
        'royalty_percentage',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'tax_inclusive' => 'boolean',
        'default_tax_rate' => 'decimal:2',
        'allow_walk_in' => 'boolean',
        'allow_online_booking' => 'boolean',
        'is_franchise' => 'boolean',
        'royalty_percentage' => 'decimal:2',
    ];

    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }
}
