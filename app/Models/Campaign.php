<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Campaign extends Model
{
    use HasFactory;

    protected $fillable = [
        'company_id',
        'branch_id',
        'campaign_template_id',
        'name',
        'campaign_type',
        'channel',
        'scheduled_at',
        'sent_at',
        'status',
        'total_recipients',
        'sent_count',
    ];

    protected $casts = [
        'scheduled_at' => 'datetime',
        'sent_at' => 'datetime',
    ];

    public function template()
    {
        return $this->belongsTo(CampaignTemplate::class, 'campaign_template_id');
    }

    public function logs()
    {
        return $this->hasMany(CampaignLog::class);
    }
}
