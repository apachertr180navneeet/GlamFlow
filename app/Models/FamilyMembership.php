<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class FamilyMembership extends Model
{
    use HasFactory;

    protected $fillable = ['membership_id', 'customer_id', 'relation'];
}
