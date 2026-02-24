<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\V1\OutreachSessionResource;
use App\Models\Location;
use App\Models\OutreachSession;
use App\Models\Role;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class OutreachController extends Controller
{
    public function index(Request $request)
    {
        $this->authorize('viewAny', OutreachSession::class);
        $user = Auth::user();
        $query = OutreachSession::with('initiative', 'location', 'reportState');

        if ($user->hasRole(Role::LIGHT_BEARER)) {
            $query->where('user_id', $user->id);
        } elseif ($user->hasRole(Role::INITIATIVE_ADMIN)) {
            $initiativeIds = $user->accessibleInitiatives()->pluck('initiatives.id');
            $query->whereIn('initiative_id', $initiativeIds);
        } elseif ($user->hasRole(Role::STATE_COORDINATOR)) {
            $query->where('report_state_id', $user->state_id);
        } elseif ($user->hasRole(Role::PARTNER_ADMIN)) {
            $query->whereHas('user', function ($q) use ($user) {
                $q->where('partner_id', $user->partner_id);
            });
        }

        return OutreachSessionResource::collection($query->latest()->paginate(20));
    }

    public function store(Request $request)
    {
        $this->authorize('create', OutreachSession::class);

        $validated = $request->validate([
            'initiative_id' => 'required|exists:initiatives,id',
            'location_id' => 'required_without:new_location_name|nullable|exists:locations,id',
            'new_location_name' => 'required_without:location_id|nullable|string',
            'new_location_type' => 'required_with:new_location_name|nullable|string',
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
                'address' => $request->new_location_address ?? null,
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
            'initiative_id' => $validated['initiative_id'],
            'location_id' => $locationId,
            'report_state_id' => $stateId,
            'user_id' => Auth::id(),
            'attendance' => $validated['attendance'],
            'souls_saved' => $validated['souls_saved'],
            'rededications' => $validated['rededications'] ?? 0,
            'session_data' => $validated['answers'] ?? [],
            'notes' => $validated['notes'] ?? null,
        ]);

        return new OutreachSessionResource($session);
    }

    public function show(OutreachSession $outreach)
    {
        $this->authorize('view', $outreach);
        return new OutreachSessionResource($outreach);
    }
}
