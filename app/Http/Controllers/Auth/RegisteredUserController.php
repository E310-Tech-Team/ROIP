<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\RccgProvince;
use App\Models\RccgRegion;
use App\Models\User;
use App\Models\Role;
use App\Notifications\RegistrationSuccessful;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules;
use Illuminate\View\View;

class RegisteredUserController extends Controller
{
    /**
     * Display the registration view.
     */
    public function create(): View
    {
        $rccgRegions = RccgRegion::orderBy('name')->get();
        $rccgProvinces = RccgProvince::select(['id', 'name', 'rccg_region_id'])->orderBy('name')->get();

        return view('auth.register', [
            'rccgRegions' => $rccgRegions,
            'rccgProvinces' => $rccgProvinces,
        ]);
    }

    /**
     * Handle an incoming registration request.
     *
     * @throws \Illuminate\Validation\ValidationException
     */
    public function store(Request $request): RedirectResponse
    {
        $accountType = $request->input('account_type');

        $countryCodeDigits = preg_replace('/\D+/', '', (string) $request->input('phone_country_code'));
        $nationalNumberDigits = preg_replace('/\D+/', '', (string) $request->input('phone_national'));
        $fullPhoneNumber = $countryCodeDigits !== '' && $nationalNumberDigits !== ''
            ? '+'.$countryCodeDigits.$nationalNumberDigits
            : '+'.preg_replace('/\D+/', '', (string) $request->input('phone'));

        $request->merge([
            'phone' => $fullPhoneNumber,
        ]);

        $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:'.User::class],
            'phone_country_code' => ['required', 'string', 'max:6'],
            'phone_national' => ['required', 'string', 'max:25'],
            'phone' => ['required', 'string', 'max:20', 'regex:/^\\+\\d{7,19}$/'],
            'state_of_residence' => ['required', 'string', 'max:255'],
            'address' => ['required', 'string'],
            'is_rccg_member' => ['required', 'boolean'],
            'rccg_region_id' => [
                Rule::requiredIf(fn () => (string) $request->input('is_rccg_member') === '1'),
                'nullable',
                'integer',
                Rule::exists('rccg_regions', 'id'),
            ],
            'rccg_province_id' => [
                Rule::requiredIf(fn () => (string) $request->input('is_rccg_member') === '1'),
                'nullable',
                'integer',
                Rule::exists('rccg_provinces', 'id')->where(fn ($q) => $q->where('rccg_region_id', $request->input('rccg_region_id'))),
            ],
            'account_type' => ['required', 'string', Rule::in(['individual', 'group', 'church'])],
            'denomination' => [
                Rule::requiredIf(fn () => $accountType === 'individual' && (string) $request->input('is_rccg_member') !== '1'),
                'nullable',
                'string',
                'max:255',
            ],
            'organization_name' => [
                Rule::requiredIf(fn () => in_array($accountType, ['group', 'church'], true)),
                'nullable',
                'string',
                'max:255',
            ],
            'organization_website' => ['nullable', 'url', 'max:2048'],
            'organization_social' => ['nullable', 'string', 'max:255'],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
        ]);

        $roleId = Role::where('name', Role::LIGHT_BEARER)->value('id');

        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'phone' => $request->phone,
            'state_id' => User::resolveStateIdFromResidence($request->state_of_residence),
            'state_of_residence' => $request->state_of_residence,
            'address' => $request->address,
            'is_rccg_member' => $request->is_rccg_member,
            'rccg_region_id' => $request->rccg_region_id,
            'rccg_province_id' => $request->rccg_province_id,
            'account_type' => $request->account_type,
            'denomination' => (string) $request->input('is_rccg_member') === '1' ? null : $request->denomination,
            'organization_name' => $request->organization_name,
            'organization_website' => $request->organization_website,
            'organization_social' => $request->organization_social,
            'password' => Hash::make($request->password),
            // Default to Light Bearer; keep null-safe to avoid FK issues on fresh DBs without seeders.
            'role_id' => $roleId,
        ]);

        event(new Registered($user));
        $user->notify(new RegistrationSuccessful());

        Auth::login($user);

        return redirect(route('dashboard', absolute: false));
    }
}
