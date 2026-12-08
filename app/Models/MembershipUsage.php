<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MembershipUsage extends Model
{
    use HasFactory;

    protected $fillable = ['membership_id', 'customer_id', 'invoice_id', 'discount_applied', 'used_at'];

    protected $casts = ['used_at' => 'datetime', 'discount_applied' => 'decimal:2'];
}
