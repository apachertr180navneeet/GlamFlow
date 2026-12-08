<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SupplierLedger extends Model
{
    use HasFactory;

    protected $fillable = [
        'company_id',
        'supplier_id',
        'entry_type',
        'debit_amount',
        'credit_amount',
        'reference_type',
        'reference_id',
        'entry_date',
        'notes',
    ];

    protected $casts = [
        'entry_date' => 'date',
    ];
}
