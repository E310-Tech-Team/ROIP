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
            $providerIdField = $provider . '_id';

            // If this provider is not yet linked to the account, require the
            // user to confirm their password first before linking, preventing
            // account takeover via a compromised OAuth provider.
            if (! $user->{$providerIdField}) {
                // Store the pending link in session and redirect to confirmation
                session([
                    'social_link_pending' => [
                        'provider'    => $provider,
                        'provider_id' => $socialUser->getId(),
                        'avatar'      => $socialUser->getAvatar(),
                        'user_id'     => $user->id,
                    ],
                ]);

                return redirect()->route('social.confirm-link')
                    ->with('info', 'Please confirm your password to link your ' . ucfirst($provider) . ' account.');
            }

            if (! $user->avatar) {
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
