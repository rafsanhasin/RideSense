<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AccidentAlert extends Model
{
    protected $fillable = [
        'trip_id', 'user_id', 'triggered_at', 'elapsed_ms',
        'latitude', 'longitude', 'trigger_reason', 'status',
        'contacted_emergency_contact_id', 'resolved_at',
    ];

    protected $casts = [
        'triggered_at' => 'datetime',
        'resolved_at'  => 'datetime',
    ];

    public function trip()
    {
        return $this->belongsTo(Trip::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function contactedEmergencyContact()
    {
        return $this->belongsTo(EmergencyContact::class, 'contacted_emergency_contact_id');
    }
}
