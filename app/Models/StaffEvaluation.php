<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class StaffEvaluation extends Model
{
    use HasFactory;

    protected $fillable = ['company_id', 'staff_id', 'evaluation_date', 'rating', 'remarks', 'evaluated_by'];

    protected $casts = ['evaluation_date' => 'date'];
}
