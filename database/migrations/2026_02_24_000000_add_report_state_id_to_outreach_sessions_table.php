<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('outreach_sessions', function (Blueprint $table) {
            $table->foreignId('report_state_id')
                ->nullable()
                ->after('location_id')
                ->constrained('states')
                ->nullOnDelete();
        });

        // Snapshot current location state into report_state_id for existing rows.
        $rows = DB::table('outreach_sessions')
            ->join('locations', 'locations.id', '=', 'outreach_sessions.location_id')
            ->select('outreach_sessions.id', 'locations.state_id')
            ->get();

        foreach ($rows as $row) {
            DB::table('outreach_sessions')
                ->where('id', $row->id)
                ->update(['report_state_id' => $row->state_id]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('outreach_sessions', function (Blueprint $table) {
            $table->dropConstrainedForeignId('report_state_id');
        });
    }
};
