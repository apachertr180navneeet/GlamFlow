<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CampaignLog extends Model
{
    use HasFactory;

    protected $fillable = [
        'campaign_id',
        'customer_id',
        'channel',
        'recipient',
        'rendered_message',
        'status',
        'sent_at',
        'error_message',
    ];

    protected $casts = ['sent_at' => 'datetime'];
}
