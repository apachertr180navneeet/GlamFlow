<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Voucher extends Model
{
    use HasFactory;

    protected $fillable = [
        'company_id',
        'branch_id',
        'financial_year_id',
        'voucher_number',
        'voucher_type',
        'voucher_date',
        'total_debit',
        'total_credit',
        'narration',
        'reference_type',
        'reference_id',
        'status',
        'created_by',
    ];

    protected $casts = [
        'voucher_date' => 'date',
        'total_debit' => 'decimal:2',
        'total_credit' => 'decimal:2',
    ];

    public function entries()
    {
        return $this->hasMany(VoucherEntry::class);
    }
}
