<?php

namespace App\Services;

use App\Events\OutreachSessionSubmitted;
use App\Models\Initiative;
use App\Models\Location;
use App\Models\OutreachSession;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;

class OutreachSessionService
{
    /**
     * Create an outreach session from validated form data.
     * Handles location resolution, file uploads, and idempotency.
     *
     * @param  array<string, mixed> $data
     */
    public function create(array $data, Initiative $initiative, User $submitter): OutreachSession
    {
        $idempotencyKey = ! empty($data['idempotency_key']) ? (string) $data['idempotency_key'] : null;

        if ($idempotencyKey !== null) {
            $existing = $this->findExistingForKey($idempotencyKey, $submitter);
            if ($existing !== null) {
                return $existing;
            }
        }

        [$locationId, $stateId] = $this->resolveLocation($data, $initiative);

        $answers = $this->resolveAnswers($data, $initiative, $data['answers'] ?? []);

        try {
            $session = OutreachSession::create([
                'initiative_id'   => $initiative->id,
                'location_id'     => $locationId,
                'report_state_id' => $stateId,
                'user_id'         => $submitter->id,
                'attendance'      => $data['attendance'],
                'souls_saved'     => $data['souls_saved'],
                'rededications'   => $data['rededications'] ?? 0,
                'session_data'    => $answers,
                'notes'           => $data['notes'] ?? null,
                'idempotency_key' => $idempotencyKey,
            ]);
        } catch (QueryException $e) {
            // Concurrent submit with same idempotency_key — the unique index
            // race we just lost. Re-read and return the winning row, applying
            // the same per-user safety check as the pre-insert lookup.
            if ($idempotencyKey !== null && $this->isUniqueViolation($e)) {
                $existing = $this->findExistingForKey($idempotencyKey, $submitter);
                if ($existing !== null) {
                    return $existing;
                }
            }

            throw $e;
        }

        $session->loadMissing('initiative');
        event(new OutreachSessionSubmitted($session, $submitter));

        return $session;
    }

    private function findExistingForKey(string $idempotencyKey, User $submitter): ?OutreachSession
    {
        $existing = OutreachSession::where('idempotency_key', $idempotencyKey)->first();
        if ($existing === null) {
            return null;
        }

        if ((int) $existing->user_id !== (int) $submitter->id) {
            throw ValidationException::withMessages([
                'idempotency_key' => 'This idempotency key was already used by another user.',
            ]);
        }

        return $existing;
    }

    private function isUniqueViolation(QueryException $e): bool
    {
        // SQLSTATE 23000 covers MySQL/MariaDB/SQLite unique constraint failures.
        return $e->getCode() === '23000' || str_contains((string) $e->getMessage(), 'UNIQUE constraint');
    }

    /**
     * Trim and collapse internal whitespace so "  UNILAG  Main " and
     * "UNILAG Main" don't create two rows.
     */
    private function normaliseLocationName(string $name): string
    {
        $name = trim($name);
        $name = preg_replace('/\s+/u', ' ', $name);

        return (string) $name;
    }

    private function normaliseAddress(?string $address): ?string
    {
        if ($address === null) {
            return null;
        }

        $address = trim($address);

        return $address === '' ? null : $address;
    }

    // ── Private helpers ────────────────────────────────────────────────────────

    /**
     * @param  array<string, mixed> $data
     * @return array{int, int}  [$locationId, $stateId]
     */
    private function resolveLocation(array $data, Initiative $initiative): array
    {
        if (! empty($data['new_location_name'])) {
            $stateId = (int) ($data['new_location_state_id'] ?? 0);
            if ($stateId <= 0) {
                throw ValidationException::withMessages([
                    'new_location_state_id' => 'Please select a valid state for the new location.',
                ]);
            }

            $normalisedName = $this->normaliseLocationName((string) $data['new_location_name']);
            if ($normalisedName === '') {
                throw ValidationException::withMessages([
                    'new_location_name' => 'Location name cannot be empty.',
                ]);
            }

            // Case-insensitive lookup so "UNILAG" / "Unilag " / "unilag" all
            // collapse to a single row; if no existing match, create with the
            // user-supplied casing.
            $location = Location::query()
                ->where('state_id', $stateId)
                ->whereRaw('LOWER(name) = ?', [mb_strtolower($normalisedName)])
                ->first();

            if (! $location) {
                $location = Location::create([
                    'name' => $normalisedName,
                    'state_id' => $stateId,
                    'type' => $data['new_location_type'] ?? 'Other',
                    'address' => $this->normaliseAddress($data['new_location_address'] ?? null),
                ]);
            }

            return [$location->id, $stateId];
        }

        $locationId = (int) $data['location_id'];
        $stateId    = (int) Location::whereKey($locationId)->value('state_id');

        if ($stateId <= 0) {
            throw ValidationException::withMessages([
                'location_id' => 'Selected location is missing state information.',
            ]);
        }

        return [$locationId, $stateId];
    }

    /**
     * Merge uploaded file paths into the answers array for file-type custom fields.
     *
     * @param  array<string, mixed>            $data
     * @param  array<string, mixed>            $answers
     * @return array<string, mixed>
     */
    private function resolveAnswers(array $data, Initiative $initiative, array $answers): array
    {
        if (empty($initiative->custom_fields)) {
            return $answers;
        }

        foreach ($initiative->custom_fields as $field) {
            if (($field['type'] ?? '') !== 'file') {
                continue;
            }
            $fieldName = $field['label'];
            $file      = $data['answers'][$fieldName] ?? null;
            if ($file instanceof UploadedFile) {
                $answers[$fieldName] = $file->store('outreach-uploads', 'public');
            }
        }

        return $answers;
    }
}
