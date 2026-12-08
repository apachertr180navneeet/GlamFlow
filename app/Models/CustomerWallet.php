<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CustomerWallet extends Model
{
    use HasFactory;

    protected $fillable = ['company_id', 'customer_id', 'balance'];

    protected $casts = ['balance' => 'decimal:2'];

    public function transactions()
    {
        return $this->hasMany(WalletTransaction::class);
    }
}
