<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Location extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'state_id',
        'lga_id',
        'type',
        'address',
    ];

    public function outreachSessions()
    {
        return $this->hasMany(OutreachSession::class);
    }

    public function state()
    {
        return $this->belongsTo(State::class);
    }
}
