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
        try {
            $socialUser = Socialite::driver($provider)->user();
        } catch (\Exception $e) {
            return redirect('/login')->withErrors(['email' => 'Unable to login with ' . ucfirst($provider) . '. Please try again.']);
        }

        $user = User::where('email', $socialUser->getEmail())->first();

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
                'name' => $socialUser->getName(),
                'email' => $socialUser->getEmail(),
                'password' => Hash::make(Str::random(16)), // Random password
                'avatar' => $socialUser->getAvatar(), 
                'role_id' => 4, // Default to Light Bearer (ID 4 based on seeder assumption, we should check this)
                $provider . '_id' => $socialUser->getId(),
                'email_verified_at' => now(), // Social login implies verification usually
            ]);
            
            // We should ensure the role exists or default safely. 
            // In the seeder: 1=SuperAdmin, 2=InitiativeAdmin, 3=StateCoord, 4=LightBearer.
            // Let's assume 4 is light bearer.
        }

        Auth::login($user);

        return redirect('/dashboard');
    }
}
