<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class StaffRoster extends Model
{
    use HasFactory;

    protected $fillable = ['company_id', 'branch_id', 'staff_id', 'shift_id', 'roster_date', 'is_weekly_off'];

    protected $casts = [
        'roster_date' => 'date',
        'is_weekly_off' => 'boolean',
    ];
}
