<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class StaffTarget extends Model
{
    use HasFactory;

    protected $fillable = ['company_id', 'branch_id', 'staff_id', 'target_month', 'service_target', 'product_target', 'incentive_percentage'];
}
