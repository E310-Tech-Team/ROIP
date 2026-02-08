<?php

namespace App\Http\Controllers;

use App\Models\Role;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class ImpersonationController extends Controller
{
    public function start(Request $request): RedirectResponse
    {
        $actor = Auth::user();
        if (!$actor || !$actor->hasActualRole(Role::SUPER_ADMIN)) {
            abort(403, 'Only super admins can use View As.');
        }

        $validated = $request->validate([
            'role' => ['required', 'string', 'in:'.implode(',', $this->availableRoleNames())],
        ]);

        $request->session()->put('view_as_role', $validated['role']);
        $request->session()->regenerate();

        $roleLabel = Role::where('name', $validated['role'])->value('label') ?? str_replace('_', ' ', $validated['role']);

        Log::info('Role view started', [
            'user_id' => $actor->id,
            'view_as_role' => $validated['role'],
        ]);

        return redirect()->route('dashboard')->with('success', "You are now viewing as {$roleLabel}.");
    }

    public function stop(Request $request): RedirectResponse
    {
        if (!$request->session()->has('view_as_role')) {
            return back()->with('error', 'No active View As session.');
        }

        $actor = Auth::user();
        if (!$actor || !$actor->hasActualRole(Role::SUPER_ADMIN)) {
            abort(403, 'Only super admins can stop View As.');
        }

        Log::info('Role view stopped', [
            'user_id' => $actor->id,
            'previous_view_as_role' => $request->session()->get('view_as_role'),
        ]);

        $request->session()->forget(['view_as_role']);
        $request->session()->regenerate();

        return redirect()->route('dashboard')->with('success', 'Returned to your account.');
    }

    /**
     * @return array<int, string>
     */
    private function availableRoleNames(): array
    {
        return [
            Role::LIGHT_BEARER,
            Role::STATE_COORDINATOR,
            Role::INITIATIVE_ADMIN,
            Role::PARTNER_ADMIN,
        ];
    }
}
