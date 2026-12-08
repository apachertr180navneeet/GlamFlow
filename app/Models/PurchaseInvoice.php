<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PurchaseInvoice extends Model
{
    use HasFactory;

    protected $fillable = [
        'company_id',
        'branch_id',
        'supplier_id',
        'goods_receipt_note_id',
        'invoice_number',
        'invoice_date',
        'total_amount',
        'paid_amount',
        'payment_status',
    ];

    protected $casts = [
        'invoice_date' => 'date',
    ];
}
