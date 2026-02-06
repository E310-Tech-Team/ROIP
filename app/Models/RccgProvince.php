<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class RccgProvince extends Model
{
    use HasFactory;

    protected $fillable = ['rccg_region_id', 'name'];

    public function region()
    {
        return $this->belongsTo(RccgRegion::class, 'rccg_region_id');
    }
}

