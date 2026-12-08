<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class SpaRoom extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = ['company_id', 'branch_id', 'name', 'room_type', 'capacity', 'cleaning_status', 'is_active'];

    protected $casts = ['is_active' => 'boolean'];

    public function sessions()
    {
        return $this->hasMany(SpaSession::class);
    }
}
