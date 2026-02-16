<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $now = now();

        $regionId = DB::table('rccg_regions')->where('name', 'R4C Team')->value('id');

        if (!$regionId) {
            $regionId = DB::table('rccg_regions')->insertGetId([
                'name' => 'R4C Team',
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        $provinceId = DB::table('rccg_provinces')->where('name', 'R4C Team')->value('id');

        if (!$provinceId) {
            DB::table('rccg_provinces')->insert([
                'rccg_region_id' => $regionId,
                'name' => 'R4C Team',
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            return;
        }

        DB::table('rccg_provinces')
            ->where('id', $provinceId)
            ->update([
                'rccg_region_id' => $regionId,
                'updated_at' => $now,
            ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('rccg_provinces')->where('name', 'R4C Team')->delete();
        DB::table('rccg_regions')->where('name', 'R4C Team')->delete();
    }
};
