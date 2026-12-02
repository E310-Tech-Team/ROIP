<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;

class RccgRegion extends Model
{
    use HasFactory;

    /** Pseudo-region holding the central R4C team; it never nominates. */
    public const R4C_TEAM_NAME = 'R4C Team';

    protected $fillable = ['name'];

    /** Real RCCG regions (everything except the R4C Team pseudo-region). */
    public function scopeNominatable(Builder $query): Builder
    {
        return $query->where('name', '!=', self::R4C_TEAM_NAME);
    }

    public function nomination(): HasOne
    {
        return $this->hasOne(RegionNomination::class, 'rccg_region_id');
    }

    public function provinces()
    {
        return $this->hasMany(RccgProvince::class);
    }
}

