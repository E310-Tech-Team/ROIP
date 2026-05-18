<?php

namespace App\Http\Controllers;

use App\Models\Role;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', User::class);

        $currentUser = Auth::user();
        $query = User::with(['role', 'state', 'partner']);

        if ($currentUser->hasRole(Role::STATE_COORDINATOR)) {
            $query->where('state_id', $currentUser->state_id)
                  ->whereHas('role', function ($q) {
                      $q->where('name', Role::LIGHT_BEARER);
                  });
        } elseif ($currentUser->hasRole(Role::PARTNER_ADMIN)) {
            $query->where('partner_id', $currentUser->partner_id);
        }

        if ($request->filled('search')) {
            $search = $request->string('search')->toString();
            $query->where(function ($sub) use ($search) {
                $sub->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        if ($request->filled('role_id')) {
            $query->where('role_id', $request->integer('role_id'));
        }

        if ($currentUser->hasRole(Role::SUPER_ADMIN) && $request->filled('state_id')) {
            $query->where('state_id', $request->integer('state_id'));
        }

        if ($currentUser->hasRole(Role::SUPER_ADMIN) && $request->filled('partner_id')) {
            $query->where('partner_id', $request->integer('partner_id'));
        }

        $users = $query->latest()->paginate(20)->withQueryString();
        $roles = Role::orderBy('label')->get();
        $states = \App\Models\State::orderBy('name')->get();
        $partners = \App\Models\Partner::orderBy('name')->get();

        return view('users.index', compact('users', 'roles', 'states', 'partners'));
    }

    public function create(): View
    {
        $this->authorize('create', User::class);
        $roles = Role::all();
        $states = \App\Models\State::orderBy('name')->get();
        $initiatives = \App\Models\Initiative::where('status', 'active')->orderBy('name')->get();
        $partners = \App\Models\Partner::orderBy('name')->get();
        return view('users.create', compact('roles', 'states', 'initiatives', 'partners'));
    }

    public function store(Request $request)
    {
        $this->authorize('create', User::class);

        $currentUser = Auth::user();
        $assignableRoleIds = $this->assignableRoleIds($currentUser);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:'.User::class],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
            'role_id' => ['required', Rule::in($assignableRoleIds)],
            'state_id' => ['nullable', 'exists:states,id'],
            'partner_id' => ['nullable', 'exists:partners,id'],
            'initiative_ids' => ['nullable', 'array'],
            'initiative_ids.*' => ['exists:initiatives,id'],
        ]);

        // Enforce state/partner scope on creation. Role is already constrained
        // to the actor's allowed roles via the validation rule above.
        if ($currentUser->hasRole(Role::STATE_COORDINATOR)) {
            $validated['state_id'] = $currentUser->state_id;
        } elseif ($currentUser->hasRole(Role::PARTNER_ADMIN)) {
            $validated['partner_id'] = $currentUser->partner_id;
        }

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'role_id' => $validated['role_id'],
            'state_id' => $validated['state_id'] ?? null,
            'partner_id' => $validated['partner_id'] ?? null,
        ]);

        // Attach initiatives if Initiative Admin
        if (isset($validated['initiative_ids'])) {
            $user->accessibleInitiatives()->sync($validated['initiative_ids']);
        }

        return redirect()->route('users.index')->with('success', 'User created successfully.');
    }

    public function edit(User $user): View
    {
        $this->authorize('update', $user);
        $roles = Role::all();
        $states = \App\Models\State::orderBy('name')->get();
        $initiatives = \App\Models\Initiative::where('status', 'active')->orderBy('name')->get();
        $partners = \App\Models\Partner::orderBy('name')->get();
        return view('users.edit', compact('user', 'roles', 'states', 'initiatives', 'partners'));
    }

    public function update(Request $request, User $user)
    {
        $this->authorize('update', $user);

        $currentUser = Auth::user();
        $assignableRoleIds = $this->assignableRoleIds($currentUser);

        // The target user's current role must remain assignable to the actor
        // so a coordinator cannot edit a Super Admin even via the update form.
        abort_unless(
            in_array((int) $user->role_id, $assignableRoleIds, true),
            403,
            'You may not edit a user with an elevated role.'
        );

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:users,email,'.$user->id],
            'role_id' => ['required', Rule::in($assignableRoleIds)],
            'state_id' => ['nullable', 'exists:states,id'],
            'partner_id' => ['nullable', 'exists:partners,id'],
            'initiative_ids' => ['nullable', 'array'],
            'initiative_ids.*' => ['exists:initiatives,id'],
        ]);

        // Enforce state/partner scope on update. Role is constrained above.
        if ($currentUser->hasRole(Role::STATE_COORDINATOR)) {
            $validated['state_id'] = $currentUser->state_id;
        } elseif ($currentUser->hasRole(Role::PARTNER_ADMIN)) {
            $validated['partner_id'] = $currentUser->partner_id;
        }

        $user->update([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'role_id' => $validated['role_id'],
            'state_id' => $validated['state_id'] ?? null,
            'partner_id' => $validated['partner_id'] ?? null,
        ]);

        // Sync initiatives if Initiative Admin
        if (isset($validated['initiative_ids'])) {
            $user->accessibleInitiatives()->sync($validated['initiative_ids']);
        } else {
            $user->accessibleInitiatives()->detach();
        }

        return redirect()->route('users.index')->with('success', 'User updated successfully.');
    }

    /**
     * Returns the role IDs that the actor is permitted to assign.
     * Super Admin can assign any role. All other authorised actors can only
     * assign Light Bearer.
     *
     * @return array<int, int>
     */
    private function assignableRoleIds(User $actor): array
    {
        if ($actor->hasRole(Role::SUPER_ADMIN)) {
            return Role::query()->pluck('id')->map(fn ($id) => (int) $id)->all();
        }

        $lightBearerRoleId = (int) Role::where('name', Role::LIGHT_BEARER)->value('id');

        return $lightBearerRoleId > 0 ? [$lightBearerRoleId] : [];
    }
}
