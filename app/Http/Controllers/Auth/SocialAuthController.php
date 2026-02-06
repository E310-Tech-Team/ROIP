<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Role;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;

class SocialAuthController extends Controller
{
    /**
     * Redirect the user to the provider authentication page.
     *
     * @param  string $provider
     * @return \Symfony\Component\HttpFoundation\RedirectResponse
     */
    public function redirectToProvider($provider)
    {
        if (!in_array($provider, ['google', 'facebook'], true)) {
            abort(404);
        }

        return Socialite::driver($provider)->redirect();
    }

    /**
     * Obtain the user information from the provider.
     *
     * @param  string $provider
     * @return \Illuminate\Http\RedirectResponse
     */
    public function handleProviderCallback($provider)
    {
        if (!in_array($provider, ['google', 'facebook'], true)) {
            abort(404);
        }

        try {
            $socialUser = Socialite::driver($provider)->user();
        } catch (\Exception $e) {
            return redirect('/login')->withErrors(['email' => 'Unable to login with ' . ucfirst($provider) . '. Please try again.']);
        }

        if (!$socialUser->getEmail()) {
            return redirect('/login')->withErrors(['email' => 'Your ' . ucfirst($provider) . ' account did not provide an email address. Please use email/password registration.']);
        }

        $user = User::where('email', $socialUser->getEmail())->first();
        $lightBearerRoleId = Role::where('name', Role::LIGHT_BEARER)->value('id');

        if ($user) {
            // User exists, update their social ID if not present
            if ($provider === 'google' && !$user->google_id) {
                $user->update(['google_id' => $socialUser->getId()]);
            }
            // For facebook
            if ($provider === 'facebook' && !$user->facebook_id) {
                $user->update(['facebook_id' => $socialUser->getId()]);
            }
            
            // If they don't have an avatar, maybe grab it?
            if (!$user->avatar) {
                 $user->update(['avatar' => $socialUser->getAvatar()]);
            }

        } else {
            // Create a new user
            $user = User::create([
                'name' => $socialUser->getName() ?: 'New User',
                'email' => $socialUser->getEmail(),
                'password' => Hash::make(Str::random(16)), // Random password
                'avatar' => $socialUser->getAvatar(), 
                'role_id' => $lightBearerRoleId, // Null-safe if seeders haven't been run
                $provider . '_id' => $socialUser->getId(),
                'email_verified_at' => now(), // Social login implies verification usually
                // Defaults; user should still review/complete these in profile.
                'is_rccg_member' => false,
                'account_type' => 'individual',
            ]);
        }

        Auth::login($user);

        return redirect('/dashboard');
    }
}
