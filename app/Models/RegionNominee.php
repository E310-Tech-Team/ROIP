<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RegionNominee extends Model
{
    /** Position key => display label, in the order they appear on the form. */
    public const POSITIONS = [
        'chairman' => 'Chairman',
        'vice_chairman' => 'Vice Chairman',
        'secretary' => 'Secretary',
        'member_1' => 'Member 1',
        'member_2' => 'Member 2',
        'member_3' => 'Member 3',
        'member_4' => 'Member 4',
    ];

    /** Shown beside the Chairman position on the form. */
    public const CHAIRMAN_NOTE = 'Regional Coordinator / R4C Rep';

    protected $fillable = [
        'region_nomination_id',
        'position',
        'position_order',
        'full_name',
        'phone',
        'email',
    ];

    public function nomination(): BelongsTo
    {
        return $this->belongsTo(RegionNomination::class, 'region_nomination_id');
    }
}
