<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CustomerConsultation extends Model
{
    use HasFactory;

    protected $fillable = [
        'company_id',
        'branch_id',
        'customer_id',
        'therapist_id',
        'spa_session_id',
        'health_conditions',
        'skin_type',
        'pressure_preference',
        'oil_preference',
        'therapist_notes',
        'consulted_at',
    ];

    protected $casts = ['consulted_at' => 'datetime'];
}
