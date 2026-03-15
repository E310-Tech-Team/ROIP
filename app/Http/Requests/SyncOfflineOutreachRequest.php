<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SyncOfflineOutreachRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'initiative_id'         => 'required|exists:initiatives,id',
            'location_id'           => 'required_without:new_location_name|nullable|exists:locations,id',
            'new_location_name'     => 'required_without:location_id|nullable|string|max:255',
            'new_location_type'     => 'required_with:new_location_name|nullable|string|max:100',
            'new_location_address'  => 'nullable|string|max:500',
            'new_location_state_id' => 'required_with:new_location_name|nullable|exists:states,id',
            'attendance'            => 'required|integer|min:0|max:100000',
            'souls_saved'           => 'required|integer|min:0|max:100000',
            'rededications'         => 'nullable|integer|min:0|max:100000',
            'answers'               => 'nullable|array',
            'notes'                 => 'nullable|string|max:5000',
            // UUID generated client-side per queued submission — prevents
            // duplicates when the queue retries after a partial sync.
            'idempotency_key'       => 'required|string|max:64|uuid',
        ];
    }

    public function prepareForValidation(): void
    {
        if ($this->input('location_id') === '__new__') {
            $this->merge(['location_id' => null]);
        }
    }
}
