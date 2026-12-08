<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CustomerPackage extends Model
{
    use HasFactory;

    protected $fillable = [
        'company_id',
        'branch_id',
        'customer_id',
        'package_id',
        'package_code',
        'package_name',
        'package_type',
        'total_sessions',
        'used_sessions',
        'total_balance',
        'remaining_balance',
        'start_date',
        'expiry_date',
        'status',
    ];

    protected $casts = [
        'total_balance' => 'decimal:2',
        'remaining_balance' => 'decimal:2',
        'start_date' => 'date',
        'expiry_date' => 'date',
    ];

    public function redemptions()
    {
        return $this->hasMany(PackageRedemption::class);
    }
}
