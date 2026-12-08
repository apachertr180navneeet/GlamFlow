<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ServiceConsumable extends Model
{
    use HasFactory;

    protected $fillable = [
        'company_id',
        'service_id',
        'product_id',
        'variant_id',
        'default_qty',
        'is_active',
    ];

    protected $casts = [
        'default_qty' => 'decimal:3',
        'is_active' => 'boolean',
    ];

    public function service()
    {
        return $this->belongsTo(Service::class);
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }
}
