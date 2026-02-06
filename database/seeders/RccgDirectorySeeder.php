<?php

namespace Database\Seeders;

use App\Models\RccgProvince;
use App\Models\RccgRegion;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class RccgDirectorySeeder extends Seeder
{
    public function run(): void
    {
        // Keep seed data in the repo (non-secret), but out of the project root.
        $path = base_path('database/seeders/data/rccg_directories.csv');

        if (!file_exists($path)) {
            throw new \RuntimeException("Missing RCCG directories CSV at {$path}");
        }

        $handle = fopen($path, 'r');
        if ($handle === false) {
            throw new \RuntimeException("Unable to open RCCG directories CSV at {$path}");
        }

        // Header: SN, REGION, PROVINCE (SN may have UTF-8 BOM)
        $header = fgetcsv($handle, 0, ',', '"', '\\');
        if (!is_array($header) || count($header) < 3) {
            fclose($handle);
            throw new \RuntimeException('Invalid RCCG directories CSV header.');
        }

        $header[0] = preg_replace("/^\xEF\xBB\xBF/", '', $header[0]);
        $snIdx = array_search('SN', $header, true);
        $regionIdx = array_search('REGION', $header, true);
        $provinceIdx = array_search('PROVINCE', $header, true);

        if ($regionIdx === false || $provinceIdx === false) {
            fclose($handle);
            throw new \RuntimeException('RCCG directories CSV must include REGION and PROVINCE columns.');
        }

        DB::transaction(function () use ($handle, $snIdx, $regionIdx, $provinceIdx) {
            while (($row = fgetcsv($handle, 0, ',', '"', '\\')) !== false) {
                // Skip empty lines
                if (count($row) === 1 && trim((string) ($row[0] ?? '')) === '') {
                    continue;
                }

                $regionName = trim((string) ($row[$regionIdx] ?? ''));
                $provinceName = trim((string) ($row[$provinceIdx] ?? ''));

                if ($regionName === '' || $provinceName === '') {
                    continue;
                }

                $region = RccgRegion::firstOrCreate(['name' => $regionName]);

                // Province names are unique in the CSV; keep them unique in the DB.
                RccgProvince::firstOrCreate(
                    ['name' => $provinceName],
                    ['rccg_region_id' => $region->id]
                );
            }
        });

        fclose($handle);
    }
}
