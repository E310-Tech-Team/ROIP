<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class RccgRegion extends Model
{
    use HasFactory;

    protected $fillable = ['name'];

    public function provinces()
    {
        return $this->hasMany(RccgProvince::class);
    }
}

