<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProfileUpdateRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'string',
                'lowercase',
                'email',
                'max:255',
                Rule::unique(User::class)->ignore($this->user()->id),
            ],
            'phone' => ['required', 'string', 'max:20'],
            'state_of_residence' => ['required', 'string', 'max:255'],
            'address' => ['required', 'string'],
            'is_rccg_member' => ['required', 'boolean'],
            'rccg_region_id' => [
                Rule::requiredIf(fn () => (string) $this->input('is_rccg_member') === '1'),
                'nullable',
                'integer',
                Rule::exists('rccg_regions', 'id'),
            ],
            'rccg_province_id' => [
                Rule::requiredIf(fn () => (string) $this->input('is_rccg_member') === '1'),
                'nullable',
                'integer',
                Rule::exists('rccg_provinces', 'id')->where(fn ($q) => $q->where('rccg_region_id', $this->input('rccg_region_id'))),
            ],
            'account_type' => ['required', 'string', Rule::in(['individual', 'group', 'church'])],
            'denomination' => [
                Rule::requiredIf(fn () => $this->input('account_type') === 'individual'),
                'nullable',
                'string',
                'max:255',
            ],
            'organization_name' => [
                Rule::requiredIf(fn () => in_array($this->input('account_type'), ['group', 'church'], true)),
                'nullable',
                'string',
                'max:255',
            ],
            'organization_website' => ['nullable', 'url', 'max:2048'],
            'organization_social' => ['nullable', 'string', 'max:255'],
            'region' => ['nullable', 'string'], // legacy/optional
            'parish_name' => ['nullable', 'string'], // legacy/optional
            'profile_photo' => ['nullable', 'image', 'max:1024'], // 1MB max
        ];
    }
}
