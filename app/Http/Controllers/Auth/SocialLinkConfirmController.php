<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class SocialLinkConfirmController extends Controller
{
    public function show()
    {
        if (! session()->has('social_link_pending')) {
            return redirect()->route('login');
        }

        return view('auth.social-link-confirm');
    }

    public function confirm(Request $request): RedirectResponse
    {
        $pending = session('social_link_pending');

        if (! $pending) {
            return redirect()->route('login');
        }

        $request->validate(['password' => 'required|string']);

        $user = User::find($pending['user_id']);

        if (! $user || ! Hash::check($request->password, $user->password)) {
            return back()->withErrors(['password' => 'Incorrect password.']);
        }

        $providerIdField = $pending['provider'] . '_id';
        $updates         = [$providerIdField => $pending['provider_id']];

        if (! $user->avatar && ! empty($pending['avatar'])) {
            $updates['avatar'] = $pending['avatar'];
        }

        $user->update($updates);
        session()->forget('social_link_pending');

        Auth::login($user);

        return redirect('/dashboard')->with('success', ucfirst($pending['provider']) . ' account linked successfully.');
    }
}
