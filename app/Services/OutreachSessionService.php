<?php

namespace App\Services;

use App\Events\OutreachSessionSubmitted;
use App\Models\Initiative;
use App\Models\Location;
use App\Models\OutreachSession;
use App\Models\User;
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
        // Idempotency: if a session with this key already exists for this user,
        // return it instead of creating a duplicate row.
        if (! empty($data['idempotency_key'])) {
            $existing = OutreachSession::where('idempotency_key', $data['idempotency_key'])->first();
            if ($existing) {
                if ((int) $existing->user_id !== (int) $submitter->id) {
                    throw ValidationException::withMessages([
                        'idempotency_key' => 'This idempotency key was already used by another user.',
                    ]);
                }

                return $existing;
            }
        }

        [$locationId, $stateId] = $this->resolveLocation($data, $initiative);

        $answers = $this->resolveAnswers($data, $initiative, $data['answers'] ?? []);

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
            'idempotency_key' => $data['idempotency_key'] ?? null,
        ]);

        $session->loadMissing('initiative');
        event(new OutreachSessionSubmitted($session, $submitter));

        return $session;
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

            $location = Location::firstOrCreate(
                ['name' => $data['new_location_name'], 'state_id' => $stateId],
                ['type' => $data['new_location_type'] ?? 'Other', 'address' => $data['new_location_address'] ?? null]
            );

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
