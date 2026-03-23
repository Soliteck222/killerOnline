<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class IntelAlert extends Model
{
    protected $fillable = [
        'cell_id',
        'triggering_user_id',
        'triggering_faction_id',
        'target_faction_id',
        'alert_type',
        'description',
        'resolved_at',
    ];

    public $timestamps = false;

    protected $casts = [
        'created_at' => 'datetime',
        'resolved_at' => 'datetime',
    ];
}

