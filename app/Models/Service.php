<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Service extends Model
{
    use SoftDeletes;
    protected $fillable = [
        'company_id', 'category_id', 'subcategory_id', 'service_name', 'gender_type',
        'description', 'duration', 'price', 'tax_rate', 'status', 'is_combo', 'is_addon'
    ];

    protected $casts = [
        'tax_rate' => 'decimal:2',
        'status' => 'boolean',
        'is_combo' => 'boolean',
        'is_addon' => 'boolean',
    ];

    public function category()
    {
        return $this->belongsTo(ServiceCategory::class, 'category_id');
    }

    public function subcategory()
    {
        return $this->belongsTo(ServiceSubcategory::class, 'subcategory_id');
    }

    public function branchServices()
    {
        return $this->hasMany(BranchService::class);
    }

    public function staff()
    {
        return $this->belongsToMany(Staff::class, 'staff_services')->withTimestamps();
    }

    public function comboItems()
    {
        return $this->belongsToMany(Service::class, 'service_combos', 'combo_service_id', 'child_service_id')
            ->withPivot('quantity')
            ->withTimestamps();
    }

    public function appointments()
    {
        return $this->hasMany(Appointment::class);
    }


    public function feedbacks()
    {
        return $this->hasMany(Feedback::class);
    }
}
