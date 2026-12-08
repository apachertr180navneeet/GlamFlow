<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PackageRedemption extends Model
{
    use HasFactory;

    protected $fillable = [
        'customer_package_id',
        'appointment_id',
        'invoice_id',
        'sessions_used',
        'amount_used',
        'redeemed_at',
    ];

    protected $casts = [
        'amount_used' => 'decimal:2',
        'redeemed_at' => 'datetime',
    ];
}
