<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Trip extends Model
{
    use HasFactory;

    protected $fillable = [
        'rider_id', 'start_lat', 'start_lng', 'dest_lat', 'dest_lng',
        'start_address', 'dest_address', 'trip_length_km',
        'avg_speed_kmh', 'max_speed_kmh', 'overall_score',
        'status', 'started_at', 'ended_at',
    ];

    protected $casts = [
        'started_at' => 'datetime',
        'ended_at'   => 'datetime',
    ];

    public function rider()
    {
        return $this->belongsTo(User::class, 'rider_id');
    }

    public function locationPoints()
    {
        return $this->hasMany(LocationPoint::class);
    }

    public function gyroscopeReadings()
    {
        return $this->hasMany(GyroscopeReading::class);
    }

    public function accelerationReadings()
    {
        return $this->hasMany(AccelerationReading::class);
    }

    public function events()
    {
        return $this->hasMany(Event::class);
    }
}
