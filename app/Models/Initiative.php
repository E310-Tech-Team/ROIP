<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Initiative extends Model
{
    use HasFactory, SoftDeletes, \App\Traits\Auditable;

    protected $fillable = [
        'name',
        'description',
        'status',
        'custom_fields',
    ];

    protected $casts = [
        'custom_fields' => 'array',
    ];

    public function getIsActiveAttribute(): bool
    {
        return ($this->status ?? 'active') === 'active';
    }

    public function outreachSessions()
    {
        return $this->hasMany(OutreachSession::class);
    }

    public function assignedUsers()
    {
        return $this->belongsToMany(User::class, 'initiative_user');
    }
}
