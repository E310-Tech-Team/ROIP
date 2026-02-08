<?php

namespace App\Http\Controllers;

use App\Models\Role;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class ImpersonationController extends Controller
{
    public function start(Request $request, User $user): RedirectResponse
    {
        if ($request->session()->has('impersonator_id')) {
            return back()->with('error', 'Please return to your account before starting another View As session.');
        }

        $actor = Auth::user();
        if (!$actor || !$actor->hasRole(Role::SUPER_ADMIN)) {
            abort(403, 'Only super admins can use View As.');
        }

        if ($user->id === $actor->id) {
            return back()->with('error', 'You are already signed in as this account.');
        }

        if ($user->hasRole(Role::SUPER_ADMIN)) {
            return back()->with('error', 'Viewing as another super admin is not allowed.');
        }

        $request->session()->put('impersonator_id', $actor->id);
        $request->session()->put('impersonated_user_id', $user->id);

        Log::info('Impersonation started', [
            'impersonator_id' => $actor->id,
            'impersonated_user_id' => $user->id,
        ]);

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('dashboard')->with('success', "You are now viewing the app as {$user->name}.");
    }

    public function stop(Request $request): RedirectResponse
    {
        $impersonatorId = $request->session()->get('impersonator_id');
        if (!$impersonatorId) {
            return back()->with('error', 'No active View As session.');
        }

        $impersonator = User::find($impersonatorId);
        if (!$impersonator || !$impersonator->hasRole(Role::SUPER_ADMIN)) {
            Log::warning('Impersonation stop failed due to invalid impersonator', [
                'impersonator_id' => $impersonatorId,
                'current_user_id' => Auth::id(),
            ]);

            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->with('error', 'Your View As session is no longer valid.');
        }

        Auth::login($impersonator);

        Log::info('Impersonation stopped', [
            'impersonator_id' => $impersonator->id,
            'impersonated_user_id' => $request->session()->get('impersonated_user_id'),
        ]);

        $request->session()->forget(['impersonator_id', 'impersonated_user_id']);
        $request->session()->regenerate();

        return redirect()->route('dashboard')->with('success', 'Returned to your account.');
    }
}
