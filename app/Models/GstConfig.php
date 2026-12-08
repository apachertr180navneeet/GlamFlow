<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class GstConfig extends Model
{
    use HasFactory;

    protected $fillable = [
        'company_id',
        'branch_id',
        'gstin',
        'legal_name',
        'state_code',
        'is_composition',
        'tax_inclusive',
        'is_active',
    ];

    protected $casts = [
        'is_composition' => 'boolean',
        'tax_inclusive' => 'boolean',
        'is_active' => 'boolean',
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
