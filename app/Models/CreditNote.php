<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CreditNote extends Model
{
    use HasFactory;

    protected $fillable = [
        'company_id',
        'branch_id',
        'invoice_id',
        'sales_return_id',
        'customer_id',
        'credit_note_number',
        'issue_date',
        'amount',
        'utilized_amount',
        'status',
        'notes',
    ];

    protected $casts = [
        'issue_date' => 'date',
        'amount' => 'decimal:2',
        'utilized_amount' => 'decimal:2',
    ];
}
