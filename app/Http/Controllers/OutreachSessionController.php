<?php

namespace App\Http\Controllers;

use App\Models\Initiative;
use App\Models\Location;
use App\Models\OutreachSession;
use App\Models\Role;
use App\Models\State;
use App\Models\User;
use App\Notifications\OutreachSubmissionReceived;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class OutreachSessionController extends Controller
{
    public function index(Request $request): View
    {
        $user = Auth::user();
        $query = OutreachSession::with(['initiative', 'location.state', 'reportState', 'user']);

        // Apply role-based access control
        if ($user->hasRole(Role::SUPER_ADMIN)) {
            // Super Admin sees all
        } elseif ($user->hasRole(Role::INITIATIVE_ADMIN)) {
            $initiativeIds = $user->accessibleInitiatives()->pluck('initiatives.id');
            $query->whereIn('initiative_id', $initiativeIds);
        } elseif ($user->hasRole(Role::STATE_COORDINATOR)) {
            if ($user->state_id) {
                $query->where('report_state_id', $user->state_id);
            } else {
                $query->whereRaw('1=0');
            }
        } elseif ($user->hasRole(Role::PARTNER_ADMIN)) {
            $query->whereHas('user', function ($q) use ($user) {
                $q->where('partner_id', $user->partner_id);
            });
        } else {
            // Light Bearer or any regular user: only see their own
            $query->where('user_id', $user->id);
        }

        // Global Search
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('notes', 'like', "%{$search}%")
                    ->orWhereHas('location', function ($locQuery) use ($search) {
                        $locQuery->where('name', 'like', "%{$search}%")
                            ->orWhere('address', 'like', "%{$search}%");
                    })
                    ->orWhereHas('initiative', function ($initQuery) use ($search) {
                        $initQuery->where('name', 'like', "%{$search}%");
                    })
                    ->orWhereHas('user', function ($userQuery) use ($search) {
                        $userQuery->where('name', 'like', "%{$search}%");
                    });
            });
        }

        // Date Range Filters
        if ($request->filled('date_from')) {
            $query->whereDate('created_at', '>=', $request->date_from);
        }
        if ($request->filled('date_to')) {
            $query->whereDate('created_at', '<=', $request->date_to);
        }

        // Multiple Initiatives Filter
        if ($request->filled('initiatives') && is_array($request->initiatives)) {
            $query->whereIn('initiative_id', $request->initiatives);
        }

        // State Filter (state recorded on each report)
        if ($request->filled('state_id')) {
            $query->where('report_state_id', $request->state_id);
        }

        // Location Filter
        if ($request->filled('location_id')) {
            $query->where('location_id', $request->location_id);
        }

        // Souls Saved Range
        if ($request->filled('souls_min')) {
            $query->where('souls_saved', '>=', $request->souls_min);
        }
        if ($request->filled('souls_max')) {
            $query->where('souls_saved', '<=', $request->souls_max);
        }

        // Attendance Range
        if ($request->filled('attendance_min')) {
            $query->where('attendance', '>=', $request->attendance_min);
        }
        if ($request->filled('attendance_max')) {
            $query->where('attendance', '<=', $request->attendance_max);
        }

        // User/Light Bearer Filter (for coordinators/admins)
        if ($request->filled('user_id') && ($user->hasRole(Role::SUPER_ADMIN) || $user->hasRole(Role::STATE_COORDINATOR) || $user->hasRole(Role::INITIATIVE_ADMIN))) {
            $query->where('user_id', $request->user_id);
        }

        $totalCount = $query->count();
        $sessions = $query->latest()->paginate(20)->withQueryString();

        $initiatives = Initiative::where('status', 'active')->orderBy('name')->get();
        $states = State::orderBy('name')->get();
        $locations = $request->filled('state_id')
            ? Location::where('state_id', $request->state_id)->orderBy('name')->get()
            : collect();

        $savedFilters = \App\Models\SavedFilter::where('user_id', $user->id)
            ->orWhere('is_shared', true)
            ->orderBy('name')
            ->get();

        $users = collect();
        if ($user->hasRole(Role::SUPER_ADMIN)) {
            $users = User::orderBy('name')->get();
        } elseif ($user->hasRole(Role::STATE_COORDINATOR) && $user->state_id) {
            $users = User::whereIn('id', function ($sub) use ($user) {
                $sub->from('outreach_sessions')
                    ->select('user_id')
                    ->where('report_state_id', $user->state_id)
                    ->distinct();
            })->orderBy('name')->get();
        } elseif ($user->hasRole(Role::INITIATIVE_ADMIN)) {
            $initiativeIds = $user->accessibleInitiatives()->pluck('initiatives.id');
            $users = User::whereHas('accessibleInitiatives', function ($q) use ($initiativeIds) {
                $q->whereIn('initiatives.id', $initiativeIds);
            })->orderBy('name')->get();
        }

        return view('outreach.index', compact(
            'sessions',
            'initiatives',
            'states',
            'locations',
            'savedFilters',
            'users',
            'totalCount'
        ));
    }

    public function selectInitiative(): View
    {
        $this->authorize('create', OutreachSession::class);
        $initiatives = Initiative::where('status', 'active')->get();
        return view('outreach.select-initiative', compact('initiatives'));
    }

    public function create(Initiative $initiative): View
    {
        $this->authorize('create', OutreachSession::class);
        $locations = Location::with('state')->orderBy('name')->get();
        $states = State::orderBy('name')->get();

        return view('outreach.create', compact('initiative', 'locations', 'states'));
    }

    public function store(Request $request, Initiative $initiative)
    {
        $this->authorize('create', OutreachSession::class);

        if ($request->input('location_id') === '__new__') {
            $request->merge(['location_id' => null]);
        }

        $validated = $request->validate([
            'location_id' => 'required_without:new_location_name|nullable|exists:locations,id',
            'new_location_name' => 'required_without:location_id|nullable|string',
            'new_location_type' => 'required_with:new_location_name|nullable|string',
            'new_location_address' => 'nullable|string',
            'new_location_state_id' => 'required_with:new_location_name|nullable|exists:states,id',
            'attendance' => 'required|integer|min:0',
            'souls_saved' => 'required|integer|min:0',
            'rededications' => 'nullable|integer|min:0',
            'answers' => 'nullable|array',
            'notes' => 'nullable|string',
        ]);

        if ($request->filled('new_location_name')) {
            $stateId = (int) ($validated['new_location_state_id'] ?? 0);
            if ($stateId <= 0) {
                throw ValidationException::withMessages([
                    'new_location_state_id' => 'Please select a valid state for the new location.',
                ]);
            }

            $location = Location::firstOrCreate([
                'name' => $request->new_location_name,
                'state_id' => $stateId,
            ], [
                'type' => $request->new_location_type,
                'address' => $request->new_location_address,
            ]);
            $locationId = $location->id;
        } else {
            $locationId = (int) $request->location_id;
            $stateId = (int) Location::whereKey($locationId)->value('state_id');
            if ($stateId <= 0) {
                throw ValidationException::withMessages([
                    'location_id' => 'Selected location is missing state information.',
                ]);
            }
        }

        $answers = $validated['answers'] ?? [];

        // Handle File Uploads for Custom Fields
        if ($initiative->custom_fields) {
            foreach ($initiative->custom_fields as $field) {
                if (($field['type'] ?? '') === 'file') {
                    $fieldName = $field['label'];
                    if ($request->hasFile("answers.$fieldName")) {
                        $path = $request->file("answers.$fieldName")->store('outreach-uploads', 'public');
                        $answers[$fieldName] = $path;
                    }
                }
            }
        }

        $session = OutreachSession::create([
            'initiative_id' => $initiative->id,
            'location_id' => $locationId,
            'report_state_id' => $stateId,
            'user_id' => Auth::id(),
            'attendance' => $validated['attendance'],
            'souls_saved' => $validated['souls_saved'],
            'rededications' => $validated['rededications'] ?? 0,
            'session_data' => $answers,
            'notes' => $request->notes,
        ]);

        $session->loadMissing('initiative');
        $request->user()->notify(new OutreachSubmissionReceived($session));

        return redirect()->route('dashboard')->with('success', 'Outreach Report Submitted Successfully!');
    }

    public function syncOffline(Request $request)
    {
        $this->authorize('create', OutreachSession::class);

        $validated = $request->validate([
            'initiative_id' => 'required|exists:initiatives,id',
            'location_id' => 'required_without:new_location_name|nullable|exists:locations,id',
            'new_location_name' => 'required_without:location_id|nullable|string',
            'new_location_type' => 'required_with:new_location_name|nullable|string',
            'new_location_address' => 'nullable|string',
            'new_location_state_id' => 'required_with:new_location_name|nullable|exists:states,id',
            'attendance' => 'required|integer|min:0',
            'souls_saved' => 'required|integer|min:0',
            'rededications' => 'nullable|integer|min:0',
            'answers' => 'nullable|array',
            'notes' => 'nullable|string',
        ]);

        $initiative = Initiative::findOrFail($validated['initiative_id']);
        $user = $request->user();

        if (!($user instanceof User)) {
            abort(401, 'Unauthorized.');
        }

        if (!empty($validated['new_location_name'])) {
            $stateId = (int) ($validated['new_location_state_id'] ?? 0);
            if ($stateId <= 0) {
                throw ValidationException::withMessages([
                    'new_location_state_id' => 'Please select a valid state for the new location.',
                ]);
            }

            $location = Location::firstOrCreate([
                'name' => $validated['new_location_name'],
                'state_id' => $stateId,
            ], [
                'type' => $validated['new_location_type'] ?? 'Other',
                'address' => $validated['new_location_address'] ?? null,
            ]);
            $locationId = $location->id;
        } else {
            $locationId = (int) $validated['location_id'];
            $stateId = (int) Location::whereKey($locationId)->value('state_id');
            if ($stateId <= 0) {
                throw ValidationException::withMessages([
                    'location_id' => 'Selected location is missing state information.',
                ]);
            }
        }

        $session = OutreachSession::create([
            'initiative_id' => $initiative->id,
            'location_id' => $locationId,
            'report_state_id' => $stateId,
            'user_id' => $user->id,
            'attendance' => $validated['attendance'],
            'souls_saved' => $validated['souls_saved'],
            'rededications' => $validated['rededications'] ?? 0,
            'session_data' => $validated['answers'] ?? [],
            'notes' => $validated['notes'] ?? null,
        ]);

        $session->loadMissing('initiative');
        $user->notify(new OutreachSubmissionReceived($session));

        return response()->json([
            'status' => 'ok',
            'message' => 'Outreach synced successfully.',
            'session_id' => $session->id,
        ]);
    }

    public function show(OutreachSession $outreach): View
    {
        $this->authorize('view', $outreach);

        $outreach->load(['initiative', 'location.state', 'reportState', 'user']);

        return view('outreach.show', compact('outreach'));
    }
}
