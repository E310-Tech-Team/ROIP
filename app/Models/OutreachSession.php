<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class OutreachSession extends Model
{
    use HasFactory, SoftDeletes, \App\Traits\Auditable;

    protected $fillable = [
        'initiative_id',
        'location_id',
        'report_state_id',
        'user_id',
        'attendance',
        'souls_saved',
        'rededications',
        'session_data',
        'notes',
        'idempotency_key',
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

    public function reportState()
    {
        return $this->belongsTo(State::class, 'report_state_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
