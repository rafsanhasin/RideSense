<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Poi extends Model
{
    protected $fillable = [
        'type', 'name', 'latitude', 'longitude', 'source', 'status',
        'submitted_by', 'reviewed_by', 'reviewed_at',
    ];

    protected $casts = [
        'reviewed_at' => 'datetime',
    ];

    public function submittedBy() { return $this->belongsTo(User::class, 'submitted_by'); }
    public function reviewedBy()  { return $this->belongsTo(User::class, 'reviewed_by'); }
}
