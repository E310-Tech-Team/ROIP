<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\RccgRegion;
use App\Models\RegionNomination;
use App\Models\RegionNominee;
use App\Models\Role;
use App\Support\NominationLink;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Response;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Super Admin view of regional team nominations.
 */
class NominationAdminController extends Controller
{
    public function index(Request $request): View
    {
        $this->ensureSuperAdmin($request->user());

        $nominations = RegionNomination::with(['region', 'nominees'])->orderByDesc('created_at')->get();
        $pendingRegions = NominationController::sortedRegions(
            RccgRegion::nominatable()->whereDoesntHave('nomination')->get()
        );

        $submittedRegionIds = $nominations->pluck('rccg_region_id')->all();
        $links = NominationController::sortedRegions(RccgRegion::nominatable()->get())
            ->map(fn (RccgRegion $r) => [
                'name' => $r->name,
                'url' => NominationLink::url($r),
                'submitted' => in_array($r->id, $submittedRegionIds, true),
            ]);

        return view('admin.nominations', [
            'links' => $links,
            'nominations' => $nominations,
            'pendingRegions' => $pendingRegions,
            'totalRegions' => RccgRegion::nominatable()->count(),
            'positions' => RegionNominee::POSITIONS,
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        $this->ensureSuperAdmin($request->user());

        $this->audit($request, 'nomination_export', ['rows' => RegionNomination::count()]);
        $filename = 'region_nominations_'.now()->format('Ymd_His').'.csv';

        return Response::streamDownload(function (): void {
            $file = fopen('php://output', 'w');
            fwrite($file, "\xEF\xBB\xBF"); // UTF-8 BOM so Excel reads names correctly
            fputcsv($file, $this->csvHeader());

            RegionNomination::with(['region', 'nominees'])->orderBy('id')->chunk(100, function ($nominations) use ($file): void {
                foreach ($nominations as $nomination) {
                    fputcsv($file, $this->csvRow($nomination));
                }
            });

            fclose($file);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function exportLinks(Request $request): StreamedResponse
    {
        $this->ensureSuperAdmin($request->user());

        $regions = NominationController::sortedRegions(RccgRegion::nominatable()->get());
        $this->audit($request, 'nomination_links_export', ['rows' => $regions->count()]);

        return Response::streamDownload(function () use ($regions): void {
            $file = fopen('php://output', 'w');
            fputcsv($file, ['Region', 'Link']);
            foreach ($regions as $region) {
                fputcsv($file, [$region->name, NominationLink::url($region)]);
            }
            fclose($file);
        }, 'region_nomination_links.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function destroy(Request $request, RegionNomination $nomination): RedirectResponse
    {
        $user = $request->user();
        $this->ensureSuperAdmin($user);

        $nomination->load(['region', 'nominees']);
        $snapshot = $this->snapshot($nomination);

        DB::transaction(function () use ($nomination, $user, $request, $snapshot): void {
            AuditLog::create([
                'user_id' => $user->id,
                'action' => 'nomination_reset',
                'auditable_type' => RegionNomination::class,
                'auditable_id' => $nomination->id,
                'old_values' => $snapshot,
                'new_values' => null,
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]);

            $nomination->nominees()->delete();
            $nomination->delete();
        });

        return redirect()
            ->route('admin.nominations.index')
            ->with('success', "{$snapshot['region']} can now submit again (reference {$snapshot['reference']} removed).");
    }

    /**
     * @return array<int, string>
     */
    private function csvHeader(): array
    {
        $header = ['Region', 'Reference', 'Submitted At', 'Submitter Name', 'Submitter Phone', 'Submitter Email', 'Submitter Role'];
        foreach (RegionNominee::POSITIONS as $label) {
            array_push($header, "$label Name", "$label Phone", "$label Email");
        }

        return $header;
    }

    /**
     * @return array<int, string>
     */
    private function csvRow(RegionNomination $nomination): array
    {
        $row = [
            self::csvSafe($nomination->region->name),
            $nomination->reference,
            $nomination->created_at?->toDateTimeString() ?? '',
            self::csvSafe($nomination->submitter_name),
            self::csvPhone($nomination->submitter_phone),
            self::csvSafe($nomination->submitter_email),
            self::csvSafe($nomination->submitter_role),
        ];

        $byPosition = $nomination->nominees->keyBy('position');
        foreach (array_keys(RegionNominee::POSITIONS) as $key) {
            $nominee = $byPosition->get($key);
            array_push($row, self::csvSafe($nominee?->full_name), self::csvPhone($nominee?->phone), self::csvSafe($nominee?->email));
        }

        return $row;
    }

    /** ="+234..." makes Excel keep the number as text instead of 2.35E+12. */
    private static function csvPhone(?string $phone): string
    {
        return $phone ? '="'.$phone.'"' : '';
    }

    /** Neutralise spreadsheet formula injection in free-text cells. */
    private static function csvSafe(?string $value): string
    {
        $value = (string) $value;

        return $value !== '' && str_contains("=+-@\t\r", $value[0]) ? "'".$value : $value;
    }

    /**
     * Audit data deliberately holds no contact details.
     *
     * @return array<string, mixed>
     */
    private function snapshot(RegionNomination $nomination): array
    {
        return [
            'region' => $nomination->region->name,
            'region_id' => $nomination->rccg_region_id,
            'reference' => $nomination->reference,
            'submitted_at' => $nomination->created_at?->toIso8601String(),
            'nominee_count' => $nomination->nominees->count(),
        ];
    }

    /**
     * @param  array<string, mixed>  $details
     */
    private function audit(Request $request, string $action, array $details): void
    {
        AuditLog::create([
            'user_id' => $request->user()->id,
            'action' => $action,
            'auditable_type' => RegionNomination::class,
            'auditable_id' => 0,
            'old_values' => null,
            'new_values' => $details,
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);
    }

    private function ensureSuperAdmin(?User $user): void
    {
        abort_unless($user && $user->hasActualRole(Role::SUPER_ADMIN), 403);
    }
}
