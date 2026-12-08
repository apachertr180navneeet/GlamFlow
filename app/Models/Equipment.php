<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Equipment extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'equipments';

    protected $fillable = [
        'company_id',
        'branch_id',
        'equipment_category_id',
        'name',
        'asset_code',
        'serial_number',
        'purchase_date',
        'purchase_cost',
        'depreciation_rate',
        'warranty_expiry',
        'assigned_staff_id',
        'status',
    ];

    protected $casts = [
        'purchase_date' => 'date',
        'warranty_expiry' => 'date',
        'purchase_cost' => 'decimal:2',
        'depreciation_rate' => 'decimal:2',
    ];

    public function maintenances()
    {
        return $this->hasMany(EquipmentMaintenance::class);
    }
}
