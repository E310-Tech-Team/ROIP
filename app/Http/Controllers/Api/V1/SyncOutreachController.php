<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\SyncOfflineOutreachRequest;
use App\Models\Initiative;
use App\Services\OutreachSessionService;
use Illuminate\Http\JsonResponse;

/**
 * Single-action controller: accept one offline-queued outreach submission.
 * Idempotency is enforced by OutreachSessionService — duplicate keys return
 * the existing session rather than creating a new one.
 */
class SyncOutreachController extends Controller
{
    public function __construct(private readonly OutreachSessionService $service) {}

    public function __invoke(SyncOfflineOutreachRequest $request): JsonResponse
    {
        $validated  = $request->validated();
        $initiative = Initiative::findOrFail($validated['initiative_id']);

        $session = $this->service->create($validated, $initiative, $request->user());

        return response()->json([
            'status'     => 'ok',
            'message'    => 'Outreach synced successfully.',
            'session_id' => $session->id,
        ]);
    }
}
