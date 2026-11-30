<?php

namespace App\Services;

use App\Exceptions\RegionAlreadyNominatedException;
use App\Models\RegionNomination;
use App\Models\RegionNominee;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

class RegionNominationService
{
    private const REFERENCE_ALPHABET = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

    private const MAX_REFERENCE_ATTEMPTS = 5;

    /**
     * @param  array<string, mixed>  $submitter  name, phone, email, role
     * @param  array<string, array<string, mixed>>  $nominees  keyed by position
     *
     * @throws RegionAlreadyNominatedException when the region already has a nomination
     */
    public function submit(int $regionId, array $submitter, array $nominees, ?string $ip): RegionNomination
    {
        for ($attempt = 1; $attempt <= self::MAX_REFERENCE_ATTEMPTS; $attempt++) {
            try {
                return DB::transaction(
                    fn () => $this->store($regionId, $submitter, $nominees, $ip)
                );
            } catch (UniqueConstraintViolationException $e) {
                // The DB unique index on region_id is the real guard against
                // two simultaneous submissions from one region.
                if (RegionNomination::where('rccg_region_id', $regionId)->exists()) {
                    throw new RegionAlreadyNominatedException;
                }
                // Otherwise it was a reference collision: try a new reference.
                if ($attempt === self::MAX_REFERENCE_ATTEMPTS) {
                    throw $e;
                }
            }
        }

        throw new \LogicException('Unreachable');
    }

    private function store(int $regionId, array $submitter, array $nominees, ?string $ip): RegionNomination
    {
        $nomination = RegionNomination::create([
            'rccg_region_id' => $regionId,
            'reference' => $this->newReference(),
            'submitter_name' => $submitter['name'],
            'submitter_phone' => $submitter['phone'],
            'submitter_email' => $submitter['email'] ?? null,
            'submitter_role' => $submitter['role'] ?? null,
            'ip_address' => $ip,
        ]);

        $order = 0;
        foreach (array_keys(RegionNominee::POSITIONS) as $position) {
            $order++;
            $nomination->nominees()->create([
                'position' => $position,
                'position_order' => $order,
                'full_name' => $nominees[$position]['name'],
                'phone' => $nominees[$position]['phone'],
                'email' => $nominees[$position]['email'] ?? null,
            ]);
        }

        return $nomination;
    }

    private function newReference(): string
    {
        do {
            $code = '';
            for ($i = 0; $i < 4; $i++) {
                $code .= self::REFERENCE_ALPHABET[random_int(0, strlen(self::REFERENCE_ALPHABET) - 1)];
            }
            $reference = 'NOM-'.$code;
        } while (RegionNomination::where('reference', $reference)->exists());

        return $reference;
    }
}
