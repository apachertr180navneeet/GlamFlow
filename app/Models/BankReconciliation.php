<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BankReconciliation extends Model
{
    use HasFactory;

    protected $fillable = [
        'company_id',
        'branch_id',
        'account_id',
        'voucher_entry_id',
        'statement_date',
        'bank_reference',
        'is_reconciled',
        'reconciled_at',
    ];

    protected $casts = [
        'statement_date' => 'date',
        'is_reconciled' => 'boolean',
        'reconciled_at' => 'datetime',
    ];
}
