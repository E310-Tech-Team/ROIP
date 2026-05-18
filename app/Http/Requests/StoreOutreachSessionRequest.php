<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreOutreachSessionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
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
            'idempotency_key'       => 'required|string|max:64|uuid',
        ];
    }

    public function prepareForValidation(): void
    {
        // Normalise the sentinel value from the location dropdown
        if ($this->input('location_id') === '__new__') {
            $this->merge(['location_id' => null]);
        }

        // Ensure every web submission carries an idempotency key so that an
        // accidental double-submit (e.g. fast double-click) cannot create
        // two outreach rows. Clients that already send one are respected.
        if (! $this->filled('idempotency_key')) {
            $this->merge(['idempotency_key' => (string) \Illuminate\Support\Str::uuid()]);
        }
    }
}
