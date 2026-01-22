<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class OutreachSession extends Model
{
    use HasFactory, \App\Traits\Auditable;

    protected $fillable = [
        'initiative_id',
        'location_id',
        'user_id',
        'attendance',
        'souls_saved',
        'rededications',
        'session_data',
        'notes',
    ];

    protected $casts = [
        'session_data' => 'array',
    ];

    public function initiative()
    {
        return $this->belongsTo(Initiative::class);
    }

    public function location()
    {
        return $this->belongsTo(Location::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
