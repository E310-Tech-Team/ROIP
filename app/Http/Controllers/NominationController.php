<?php

namespace App\Http\Controllers;

use App\Exceptions\RegionAlreadyNominatedException;
use App\Http\Requests\StoreRegionNominationRequest;
use App\Models\RccgRegion;
use App\Models\RegionNomination;
use App\Models\RegionNominee;
use App\Notifications\NominationReceipt;
use App\Services\RegionNominationService;
use App\Support\PhoneNumber;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Throwable;

/**
 * Public (no login) Reach4Christ regional team nomination form.
 */
class NominationController extends Controller
{
    private const SESSION_KEY = 'nomination_received';

    /** Mailers that only write to a log/void, i.e. mail is not really configured. */
    private const NON_DELIVERING_MAILERS = ['log', 'null'];

    public function create(Request $request): View
    {
        $regions = self::sortedRegions(
            RccgRegion::nominatable()->withExists('nomination as has_nomination')->get()
        );

        return view('nominate.create', [
            'regions' => $regions,
            'selectedRegionId' => $this->preselectedRegionId($request->query('region'), $regions),
            'positions' => RegionNominee::POSITIONS,
            'chairmanNote' => RegionNominee::CHAIRMAN_NOTE,
            'defaultCountryCode' => PhoneNumber::DEFAULT_COUNTRY_CODE,
        ]);
    }

    public function store(StoreRegionNominationRequest $request, RegionNominationService $service): RedirectResponse
    {
        $data = $request->nominationData();

        try {
            $nomination = $service->submit((int) $request->validated('region_id'), $data['submitter'], $data['nominees'], $request->ip());
        } catch (RegionAlreadyNominatedException $e) {
            return back()->withInput()->withErrors(['region_id' => $e->getMessage()]);
        }

        $this->sendReceipt($nomination);
        $request->session()->put(self::SESSION_KEY, $nomination->id);

        return redirect()->route('nominate.received');
    }

    public function received(Request $request): View|RedirectResponse
    {
        $nomination = RegionNomination::with('region')->find($request->session()->get(self::SESSION_KEY));

        if (! $nomination) {
            return redirect()->route('nominate.create');
        }

        return view('nominate.received', ['nomination' => $nomination]);
    }

    /**
     * @param  Collection<int, RccgRegion>  $regions
     */
    private function preselectedRegionId(mixed $value, Collection $regions): ?int
    {
        if (! is_string($value) || $value === '') {
            return null;
        }

        $match = ctype_digit($value)
            ? $regions->firstWhere('id', (int) $value)
            : $regions->first(fn (RccgRegion $r) => Str::slug($r->name) === Str::slug($value));

        return $match?->id;
    }

    /**
     * @param  Collection<int, RccgRegion>  $regions
     * @return Collection<int, RccgRegion>
     */
    public static function sortedRegions(Collection $regions): Collection
    {
        return $regions->sort(fn ($a, $b) => strnatcasecmp($a->name, $b->name))->values();
    }

    private function sendReceipt(RegionNomination $nomination): void
    {
        if (! $nomination->submitter_email
            || in_array(config('mail.default'), self::NON_DELIVERING_MAILERS, true)) {
            return;
        }

        try {
            Notification::route('mail', $nomination->submitter_email)->notify(new NominationReceipt(
                $nomination->reference,
                $nomination->region->name,
                $nomination->submitter_name,
            ));
        } catch (Throwable $e) {
            // The nomination is saved; a failed receipt must not undo that.
            Log::error('Nomination receipt email failed', [
                'nomination_id' => $nomination->id,
                'error' => $e->getMessage(),
            ]);
        }
    }
}
