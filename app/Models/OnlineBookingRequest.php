<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class OnlineBookingRequest extends Model
{
    use HasFactory;

    protected $fillable = [
        'company_id',
        'branch_id',
        'customer_id',
        'appointment_id',
        'service_id',
        'staff_id',
        'booking_reference',
        'requested_slot',
        'advance_amount',
        'payment_gateway',
        'gateway_reference',
        'payment_status',
        'status',
    ];

    protected $casts = [
        'requested_slot' => 'datetime',
        'advance_amount' => 'decimal:2',
    ];

    public function appointment()
    {
        return $this->belongsTo(Appointment::class);
    }
}
