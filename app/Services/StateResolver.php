<?php

namespace App\Services;

use App\Models\State;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Resolves a free-text state-of-residence string to a canonical State ID.
 *
 * Alias mappings are stored in the `state_aliases` table so they can be
 * managed without touching PHP code. Results are cached for 24 hours.
 */
class StateResolver
{
    public function resolve(?string $stateOfResidence): ?int
    {
        $value = trim((string) $stateOfResidence);
        if ($value === '') {
            return null;
        }

        $normalised = mb_strtolower($value);

        // 1. Check alias table (DB-driven, cacheable)
        $aliasStateId = $this->resolveFromAliasTable($normalised);
        if ($aliasStateId !== null) {
            return $aliasStateId;
        }

        // 2. Direct case-insensitive name match
        return State::query()
            ->whereRaw('LOWER(name) = ?', [$normalised])
            ->value('id');
    }

    private function resolveFromAliasTable(string $normalised): ?int
    {
        // Cache the entire alias map for 24 hours to avoid per-request queries
        $aliases = Cache::remember('state_aliases_map', 86400, function () {
            return DB::table('state_aliases')
                ->join('states', 'states.id', '=', 'state_aliases.state_id')
                ->select('state_aliases.alias', 'state_aliases.state_id')
                ->get()
                ->pluck('state_id', 'alias')
                ->all();
        });

        return isset($aliases[$normalised]) ? (int) $aliases[$normalised] : null;
    }

    /**
     * Flush the alias cache (call after adding/editing state_aliases rows).
     */
    public function flushCache(): void
    {
        Cache::forget('state_aliases_map');
    }
}
