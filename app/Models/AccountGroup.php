<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class AccountGroup extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = ['company_id', 'name', 'nature', 'parent_id'];

    public function accounts()
    {
        return $this->hasMany(ChartOfAccount::class);
    }
}
