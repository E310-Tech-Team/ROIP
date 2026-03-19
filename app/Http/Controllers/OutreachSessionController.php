<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreOutreachSessionRequest;
use App\Http\Requests\SyncOfflineOutreachRequest;
use App\Models\Initiative;
use App\Models\Location;
use App\Models\OutreachSession;
use App\Models\Role;
use App\Models\State;
use App\Models\User;
use App\Services\OutreachSessionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class OutreachSessionController extends Controller
{
    public function __construct(private readonly OutreachSessionService $service) {}

    public function index(Request $request): View
    {
        $user  = Auth::user();
        $query = OutreachSession::with(['initiative', 'location.state', 'reportState', 'user']);
        $canFilterByUser = $user->hasRole(Role::SUPER_ADMIN)
            || $user->hasRole(Role::STATE_COORDINATOR)
            || $user->hasRole(Role::INITIATIVE_ADMIN)
            || $user->hasRole(Role::PARTNER_ADMIN);
        $showReporterColumn = $canFilterByUser;

        // Role-based scoping
        if ($user->hasRole(Role::SUPER_ADMIN)) {
            // sees all
        } elseif ($user->hasRole(Role::INITIATIVE_ADMIN)) {
            $query->whereIn('initiative_id', $user->accessibleInitiatives()->pluck('initiatives.id'));
        } elseif ($user->hasRole(Role::STATE_COORDINATOR)) {
            $query->when($user->state_id,
                fn ($q) => $q->where('report_state_id', $user->state_id),
                fn ($q) => $q->whereRaw('1=0')
            );
        } elseif ($user->hasRole(Role::PARTNER_ADMIN)) {
            $query->whereHas('user', fn ($q) => $q->where('partner_id', $user->partner_id));
        } else {
            $query->where('user_id', $user->id);
        }

        // Search
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('notes', 'like', "%{$search}%")
                    ->orWhereHas('location', fn ($lq) => $lq->where('name', 'like', "%{$search}%")->orWhere('address', 'like', "%{$search}%"))
                    ->orWhereHas('initiative', fn ($iq) => $iq->where('name', 'like', "%{$search}%"))
                    ->orWhereHas('user', fn ($uq) => $uq->where('name', 'like', "%{$search}%")->orWhere('email', 'like', "%{$search}%"));
            });
        }

        // Date filters
        if ($request->filled('date_from')) {
            $query->whereDate('created_at', '>=', $request->date_from);
        }
        if ($request->filled('date_to')) {
            $query->whereDate('created_at', '<=', $request->date_to);
        }

        // Initiative filter
        if ($request->filled('initiatives') && is_array($request->initiatives)) {
            $query->whereIn('initiative_id', $request->initiatives);
        }

        // State / location filters
        if ($request->filled('state_id')) {
            $query->where('report_state_id', $request->state_id);
        }
        if ($request->filled('location_id')) {
            $query->where('location_id', $request->location_id);
        }

        // Metric range filters
        if ($request->filled('souls_min')) {
            $query->where('souls_saved', '>=', $request->souls_min);
        }
        if ($request->filled('souls_max')) {
            $query->where('souls_saved', '<=', $request->souls_max);
        }
        if ($request->filled('attendance_min')) {
            $query->where('attendance', '>=', $request->attendance_min);
        }
        if ($request->filled('attendance_max')) {
            $query->where('attendance', '<=', $request->attendance_max);
        }

        // User filter (admins/coordinators only)
        if ($request->filled('user_id') && $canFilterByUser) {
            $query->where('user_id', $request->integer('user_id'));
        }

        $totalCount = $query->count();
        $sessions   = $query->latest()->paginate(20)->withQueryString();

        $initiatives  = Initiative::where('status', 'active')->orderBy('name')->get();
        $states       = State::orderBy('name')->get();
        $locations    = $request->filled('state_id')
            ? Location::where('state_id', $request->state_id)->orderBy('name')->get()
            : collect();
        $savedFilters = \App\Models\SavedFilter::where('user_id', $user->id)
            ->orWhere('is_shared', true)
            ->orderBy('name')
            ->get();

        $users = $this->resolveUserDropdown($user);

        return view('outreach.index', compact(
            'sessions',
            'initiatives',
            'states',
            'locations',
            'savedFilters',
            'users',
            'totalCount',
            'canFilterByUser',
            'showReporterColumn',
        ));
    }

    public function selectInitiative(): View
    {
        $this->authorize('create', OutreachSession::class);
        return view('outreach.select-initiative', [
            'initiatives' => Initiative::where('status', 'active')->get(),
        ]);
    }

    public function create(Initiative $initiative): View
    {
        $this->authorize('create', OutreachSession::class);
        return view('outreach.create', [
            'initiative' => $initiative,
            'locations'  => Location::with('state')->orderBy('name')->get(),
            'states'     => State::orderBy('name')->get(),
        ]);
    }

    public function store(StoreOutreachSessionRequest $request, Initiative $initiative)
    {
        $this->authorize('create', OutreachSession::class);

        $this->service->create($request->validated(), $initiative, $request->user());

        return redirect()->route('dashboard')->with('success', 'Outreach Report Submitted Successfully!');
    }

    public function syncOffline(SyncOfflineOutreachRequest $request)
    {
        $this->authorize('create', OutreachSession::class);

        $validated  = $request->validated();
        $initiative = Initiative::findOrFail($validated['initiative_id']);
        $session    = $this->service->create($validated, $initiative, $request->user());

        return response()->json([
            'status'     => 'ok',
            'message'    => 'Outreach synced successfully.',
            'session_id' => $session->id,
        ]);
    }

    public function show(OutreachSession $outreach): View
    {
        $this->authorize('view', $outreach);
        $outreach->load(['initiative', 'location.state', 'reportState', 'user']);
        return view('outreach.show', compact('outreach'));
    }

    public function destroy(OutreachSession $outreach): RedirectResponse
    {
        $this->authorize('delete', $outreach);

        $outreach->delete();

        return redirect()
            ->route('outreach.index')
            ->with('success', 'Outreach report deleted successfully.');
    }

    // ── Private helpers ────────────────────────────────────────────────────────

    private function resolveUserDropdown(User $user)
    {
        if ($user->hasRole(Role::SUPER_ADMIN)) {
            return User::orderBy('name')->get();
        }

        if ($user->hasRole(Role::STATE_COORDINATOR) && $user->state_id) {
            return User::whereIn('id', function ($sub) use ($user) {
                $sub->from('outreach_sessions')
                    ->select('user_id')
                    ->whereNull('deleted_at')
                    ->where('report_state_id', $user->state_id)
                    ->distinct();
            })->orderBy('name')->get();
        }

        if ($user->hasRole(Role::INITIATIVE_ADMIN)) {
            $ids = $user->accessibleInitiatives()->pluck('initiatives.id');
            return User::whereIn('id', function ($sub) use ($ids) {
                $sub->from('outreach_sessions')
                    ->select('user_id')
                    ->whereNull('deleted_at')
                    ->whereIn('initiative_id', $ids)
                    ->distinct();
            })
                ->orderBy('name')->get();
        }

        if ($user->hasRole(Role::PARTNER_ADMIN) && $user->partner_id) {
            return User::where('partner_id', $user->partner_id)
                ->orderBy('name')
                ->get();
        }

        return collect();
    }
}
