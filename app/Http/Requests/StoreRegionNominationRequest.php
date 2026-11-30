<?php

namespace App\Http\Requests;

use App\Exceptions\RegionAlreadyNominatedException;
use App\Models\RccgRegion;
use App\Models\RegionNomination;
use App\Models\RegionNominee;
use App\Support\NominationLink;
use App\Support\PhoneNumber;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreRegionNominationRequest extends FormRequest
{
    private const NAME_MAX = 120;

    private const EMAIL_MAX = 190;

    public const INVALID_LINK_MESSAGE = 'This nomination link is not valid. Please use the link sent to your region.';

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $nominees = [];
        foreach (array_keys(RegionNominee::POSITIONS) as $key) {
            $nominees[$key] = $this->withPhone((array) data_get($this->input('nominees'), $key, []));
        }

        $this->merge([
            'nominees' => $nominees,
            'submitter' => $this->withPhone((array) $this->input('submitter', [])),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $rules = [
            'region_id' => [
                'bail', 'required', 'integer',
                Rule::exists('rccg_regions', 'id')->where(
                    fn ($q) => $q->where('name', '!=', RccgRegion::R4C_TEAM_NAME)
                ),
                function (string $attribute, mixed $value, \Closure $fail): void {
                    $region = RccgRegion::find($value);
                    if (! $region || ! NominationLink::isValid($region, $this->input('k'))) {
                        $fail(self::INVALID_LINK_MESSAGE);
                    }
                },
                function (string $attribute, mixed $value, \Closure $fail): void {
                    if (RegionNomination::where('rccg_region_id', $value)->exists()) {
                        $fail(RegionAlreadyNominatedException::MESSAGE);
                    }
                },
            ],
            'submitter.name' => ['required', 'string', 'max:'.self::NAME_MAX],
            'submitter.phone' => $this->phoneRules(),
            'submitter.email' => ['nullable', 'email', 'max:'.self::EMAIL_MAX],
            'submitter.role' => ['nullable', 'string', 'max:'.self::NAME_MAX],
            'confirm_agreed' => ['accepted'],
            'confirm_consent' => ['accepted'],
            // Honeypot: real people never see or fill this field.
            'website' => ['prohibited'],
        ];

        foreach (array_keys(RegionNominee::POSITIONS) as $key) {
            $rules["nominees.$key.name"] = ['required', 'string', 'max:'.self::NAME_MAX];
            $rules["nominees.$key.phone"] = $this->phoneRules();
            $rules["nominees.$key.email"] = ['nullable', 'email', 'max:'.self::EMAIL_MAX];
        }

        return $rules;
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'region_id.required' => 'Please choose your region.',
            'region_id.exists' => 'Please choose a valid region from the list.',
            '*.phone.regex' => 'Enter a valid phone number for :attribute: country code (e.g. +234) and the number, digits only.',
            'confirm_agreed.accepted' => 'Please confirm that these nominations are agreed by the region.',
            'confirm_consent.accepted' => 'Please confirm the nominees have agreed to their details being shared.',
            'website.prohibited' => 'Your submission could not be processed.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        $attributes = ['submitter.name' => 'your name', 'submitter.phone' => 'your phone',
            'submitter.email' => 'your email', 'submitter.role' => 'your role'];

        foreach (RegionNominee::POSITIONS as $key => $label) {
            $attributes["nominees.$key.name"] = "$label full name";
            $attributes["nominees.$key.phone"] = "$label phone";
            $attributes["nominees.$key.email"] = "$label email";
        }

        return $attributes;
    }

    public function after(): array
    {
        return [fn (Validator $validator) => $this->rejectDuplicatePhones($validator)];
    }

    /**
     * @return array<int, mixed>
     */
    private function phoneRules(): array
    {
        return ['required', 'string', 'regex:'.PhoneNumber::PATTERN];
    }

    /**
     * @param  array<string, mixed>  $person
     * @return array<string, mixed>
     */
    private function withPhone(array $person): array
    {
        return array_merge($person, [
            'phone' => PhoneNumber::normalize($person['phone_country_code'] ?? '', $person['phone_national'] ?? ''),
        ]);
    }

    private function rejectDuplicatePhones(Validator $validator): void
    {
        $seen = [];
        foreach (RegionNominee::POSITIONS as $key => $label) {
            $phone = (string) data_get($this->input('nominees'), "$key.phone");
            if ($phone === '') {
                continue;
            }
            if (isset($seen[$phone])) {
                $validator->errors()->add(
                    "nominees.$key.phone",
                    "$label has the same phone number as {$seen[$phone]}. Each nominee needs their own number."
                );

                continue;
            }
            $seen[$phone] = $label;
        }
    }

    /**
     * @return array{submitter: array<string, mixed>, nominees: array<string, array<string, mixed>>}
     */
    public function nominationData(): array
    {
        $validated = $this->validated();

        return ['submitter' => $validated['submitter'], 'nominees' => $validated['nominees']];
    }
}
