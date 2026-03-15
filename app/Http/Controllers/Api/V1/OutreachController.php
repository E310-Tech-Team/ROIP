<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\SyncOfflineOutreachRequest;
use App\Http\Resources\V1\OutreachSessionResource;
use App\Models\Initiative;
use App\Models\OutreachSession;
use App\Models\Role;
use App\Services\OutreachSessionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class OutreachController extends Controller
{
    public function __construct(private readonly OutreachSessionService $service) {}

    public function index(Request $request)
    {
        $this->authorize('viewAny', OutreachSession::class);
        $user  = Auth::user();
        $query = OutreachSession::with('initiative', 'location', 'reportState');

        if ($user->hasRole(Role::LIGHT_BEARER)) {
            $query->where('user_id', $user->id);
        } elseif ($user->hasRole(Role::INITIATIVE_ADMIN)) {
            $query->whereIn('initiative_id', $user->accessibleInitiatives()->pluck('initiatives.id'));
        } elseif ($user->hasRole(Role::STATE_COORDINATOR) && $user->state_id) {
            $query->where('report_state_id', $user->state_id);
        } elseif ($user->hasRole(Role::PARTNER_ADMIN)) {
            $query->whereHas('user', fn ($q) => $q->where('partner_id', $user->partner_id));
        }

        // Cursor pagination — efficient at scale, does not scan preceding rows
        return OutreachSessionResource::collection(
            $query->latest('outreach_sessions.id')->cursorPaginate(20)
        );
    }

    public function store(SyncOfflineOutreachRequest $request)
    {
        $this->authorize('create', OutreachSession::class);

        $validated  = $request->validated();
        $initiative = Initiative::findOrFail($validated['initiative_id']);
        $session    = $this->service->create($validated, $initiative, $request->user());

        return new OutreachSessionResource($session->load('initiative', 'location', 'reportState'));
    }

    public function show(OutreachSession $outreach)
    {
        $this->authorize('view', $outreach);
        return new OutreachSessionResource($outreach->load('initiative', 'location', 'reportState'));
    }
}
