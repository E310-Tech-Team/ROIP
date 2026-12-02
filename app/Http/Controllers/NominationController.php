<?php

namespace App\Http\Controllers;

use App\Exceptions\RegionAlreadyNominatedException;
use App\Http\Requests\StoreRegionNominationRequest;
use App\Models\RccgRegion;
use App\Models\RegionNomination;
use App\Models\RegionNominee;
use App\Notifications\NominationReceipt;
use App\Services\RegionNominationService;
use App\Support\NominationLink;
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
    private const CONTACT_EMAIL = 'info@reach4christ.org';

    private const SESSION_KEY = 'nomination_received';

    /** Mailers that only write to a log/void, i.e. mail is not really configured. */
    private const NON_DELIVERING_MAILERS = ['log', 'null'];

    public function create(Request $request): View
    {
        $region = $this->resolveRegion($request->query('region'));

        if (! $region || ! NominationLink::isValid($region, $request->query('k'))) {
            return view('nominate.notice', [
                'heading' => 'Please use your region\'s link',
                'message' => 'Please use the nomination link sent to your region. Contact '.self::CONTACT_EMAIL.' if you don\'t have it.',
            ]);
        }

        $existing = RegionNomination::where('rccg_region_id', $region->id)->first();
        if ($existing) {
            // Deliberately no names or contact details, only the fact and the date.
            return view('nominate.notice', [
                'heading' => $region->name,
                'message' => "Your region's nomination has already been received (submitted on {$existing->created_at->format('d M Y')}). Contact ".self::CONTACT_EMAIL.' to make changes.',
            ]);
        }

        return view('nominate.create', [
            'region' => $region,
            'linkKey' => NominationLink::key($region),
            'positions' => RegionNominee::POSITIONS,
            'chairmanNote' => RegionNominee::CHAIRMAN_NOTE,
            'defaultCountryCode' => PhoneNumber::DEFAULT_COUNTRY_CODE,
            'contactEmail' => self::CONTACT_EMAIL,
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
        $nomination = RegionNomination::with('region')->find($request->session()->pull(self::SESSION_KEY));

        if (! $nomination) {
            return redirect()->route('nominate.create');
        }

        return view('nominate.received', [
            'nomination' => $nomination,
            'maskedEmail' => $nomination->submitter_email ? self::maskEmail($nomination->submitter_email) : null,
        ]);
    }

    private function resolveRegion(mixed $value): ?RccgRegion
    {
        if (! is_string($value) || $value === '') {
            return null;
        }

        $regions = RccgRegion::nominatable()->get();

        return ctype_digit($value)
            ? $regions->firstWhere('id', (int) $value)
            : $regions->first(fn (RccgRegion $r) => Str::slug($r->name) === Str::slug($value));
    }

    /** j***@example.com */
    private static function maskEmail(string $email): string
    {
        [$local, $domain] = array_pad(explode('@', $email, 2), 2, '');

        return mb_substr($local, 0, 1).'***@'.$domain;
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
                'exception' => $e::class,
            ]);
        }
    }
}
