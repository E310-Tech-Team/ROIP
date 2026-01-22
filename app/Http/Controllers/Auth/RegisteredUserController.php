<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules;
use Illuminate\View\View;

class RegisteredUserController extends Controller
{
    /**
     * Display the registration view.
     */
    public function create(): View
    {
        return view('auth.register');
    }

    /**
     * Handle an incoming registration request.
     *
     * @throws \Illuminate\Validation\ValidationException
     */
    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:'.User::class],
            'phone' => ['required', 'string', 'max:20'],
            'state_of_residence' => ['required', 'string', 'max:255'],
            'address' => ['nullable', 'string'],
            'is_rccg_member' => ['required', 'boolean'],
            'region' => ['nullable', 'string'],
            'parish_name' => ['nullable', 'string'],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
        ]);

        $role = \App\Models\Role::where('name', 'light_bearer')->first();

        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'phone' => $request->phone,
            'state_of_residence' => $request->state_of_residence,
            'address' => $request->address,
            'is_rccg_member' => $request->is_rccg_member,
            'region' => $request->region,
            'parish_name' => $request->parish_name,
            'password' => Hash::make($request->password),
            'role_id' => $role ? $role->id : 4, // Default strictly if DB not seeded
        ]);

        event(new Registered($user));

        Auth::login($user);

        return redirect(route('dashboard', absolute: false));
    }
}
