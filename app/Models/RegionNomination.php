<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RegionNomination extends Model
{
    protected $fillable = [
        'rccg_region_id',
        'reference',
        'submitter_name',
        'submitter_phone',
        'submitter_email',
        'submitter_role',
        'ip_address',
    ];

    public function region(): BelongsTo
    {
        return $this->belongsTo(RccgRegion::class, 'rccg_region_id');
    }

    public function nominees(): HasMany
    {
        return $this->hasMany(RegionNominee::class)->orderBy('position_order');
    }
}
