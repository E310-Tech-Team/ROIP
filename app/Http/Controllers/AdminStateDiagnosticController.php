<?php

namespace App\Http\Controllers;

use App\Models\Role;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminStateDiagnosticController extends Controller
{
    public function index(Request $request): View
    {
        $this->ensureSuperAdmin($request->user());

        $missingStateUsers = User::query()
            ->whereNull('state_id')
            ->orderByDesc('created_at')
            ->paginate(50);

        $totalUsers = User::count();
        $missingStateCount = User::whereNull('state_id')->count();

        return view('admin.state-diagnostics', compact(
            'missingStateUsers',
            'totalUsers',
            'missingStateCount'
        ));
    }

    public function backfill(Request $request): RedirectResponse
    {
        $this->ensureSuperAdmin($request->user());

        $updated = 0;
        User::query()
            ->whereNull('state_id')
            ->orderBy('id')
            ->chunkById(200, function ($users) use (&$updated): void {
                foreach ($users as $user) {
                    if ($user->resolveStateId(true) !== null) {
                        $updated++;
                    }
                }
            });

        $remaining = User::whereNull('state_id')->count();

        return redirect()
            ->route('admin.state-diagnostics.index')
            ->with('success', "State backfill completed. Updated {$updated} users. Remaining without state: {$remaining}.");
    }

    private function ensureSuperAdmin(?User $user): void
    {
        abort_unless($user && $user->hasActualRole(Role::SUPER_ADMIN), 403);
    }
}

