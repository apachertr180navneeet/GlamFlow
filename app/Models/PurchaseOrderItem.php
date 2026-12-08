<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PurchaseOrderItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'purchase_order_id',
        'product_id',
        'variant_id',
        'quantity',
        'received_qty',
        'unit_cost',
        'tax_rate',
        'line_total',
    ];
}
