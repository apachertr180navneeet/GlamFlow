<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class NotificationTemplate extends Model
{
    use HasFactory;

    protected $fillable = ['company_id', 'event_key', 'channel', 'subject', 'body', 'is_active'];

    protected $casts = ['is_active' => 'boolean'];
}
