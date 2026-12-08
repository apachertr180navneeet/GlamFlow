<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class InvoiceNumberSeries extends Model
{
    use HasFactory;

    protected $table = 'invoice_number_series';

    protected $fillable = [
        'company_id',
        'branch_id',
        'document_type',
        'prefix',
        'financial_year',
        'next_number',
        'padding',
        'is_active',
    ];

    protected $casts = [
        'next_number' => 'integer',
        'padding' => 'integer',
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
