<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Role extends Model
{
    use HasFactory;

    public const SUPER_ADMIN = 'super_admin';
    public const INITIATIVE_ADMIN = 'initiative_admin';
    public const STATE_COORDINATOR = 'state_coordinator';
    public const LIGHT_BEARER = 'light_bearer';
    public const PARTNER_ADMIN = 'ngo_admin';

    protected $fillable = ['name', 'label'];

    public function users()
    {
        return $this->hasMany(User::class);
    }

    public function permissions()
    {
        return $this->belongsToMany(Permission::class);
    }
}
