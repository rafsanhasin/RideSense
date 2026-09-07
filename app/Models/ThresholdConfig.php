<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ThresholdConfig extends Model
{
    protected $fillable = ['key', 'value', 'description', 'updated_by'];

    public function updatedBy()
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
