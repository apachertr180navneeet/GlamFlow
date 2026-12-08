<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Product extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'company_id',
        'category_id',
        'subcategory_id',
        'brand_id',
        'unit_id',
        'name',
        'sku',
        'barcode',
        'hsn_code',
        'product_type',
        'cost_price',
        'selling_price',
        'tax_rate',
        'reorder_level',
        'track_expiry',
        'is_active',
    ];

    protected $casts = [
        'cost_price' => 'decimal:2',
        'selling_price' => 'decimal:2',
        'tax_rate' => 'decimal:2',
        'reorder_level' => 'decimal:2',
        'track_expiry' => 'boolean',
        'is_active' => 'boolean',
    ];

    public function variants()
    {
        return $this->hasMany(ProductVariant::class);
    }

    public function stockBatches()
    {
        return $this->hasMany(StockBatch::class);
    }
}
