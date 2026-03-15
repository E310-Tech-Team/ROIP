<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // ── State aliases table ───────────────────────────────────────────────
        // Replaces hardcoded string normalisation in User::resolveStateIdFromResidence().
        // Seed initial aliases below; add more rows without touching PHP code.
        Schema::create('state_aliases', function (Blueprint $table) {
            $table->id();
            $table->foreignId('state_id')->constrained('states')->cascadeOnDelete();
            $table->string('alias')->unique();   // normalised to lowercase on insert
            $table->timestamps();
        });

        // Seed the aliases that were previously hardcoded in User model
        $fctId = DB::table('states')->whereRaw("LOWER(name) = 'fct'")->value('id')
            ?? DB::table('states')->whereRaw("LOWER(name) = 'federal capital territory'")->value('id');

        if ($fctId) {
            $now = now();
            DB::table('state_aliases')->insert([
                ['state_id' => $fctId, 'alias' => 'fct - abuja',                 'created_at' => $now, 'updated_at' => $now],
                ['state_id' => $fctId, 'alias' => 'fct-abuja',                   'created_at' => $now, 'updated_at' => $now],
                ['state_id' => $fctId, 'alias' => 'abuja',                       'created_at' => $now, 'updated_at' => $now],
                ['state_id' => $fctId, 'alias' => 'federal capital territory',   'created_at' => $now, 'updated_at' => $now],
            ]);
        }

        // ── Additional composite indexes on outreach_sessions ─────────────────
        // (user_id, initiative_id, created_at) covers the most common analytics
        // GROUP BY + date-range patterns missed by the earlier index migration.
        if (!Schema::hasIndex('outreach_sessions', 'outreach_sessions_report_state_id_created_at_index')) {
            Schema::table('outreach_sessions', function (Blueprint $table) {
                $table->index(['report_state_id', 'created_at'], 'outreach_sessions_report_state_id_created_at_index');
            });
        }

        if (!Schema::hasIndex('outreach_sessions', 'outreach_sessions_user_id_created_at_index')) {
            Schema::table('outreach_sessions', function (Blueprint $table) {
                $table->index(['user_id', 'created_at'], 'outreach_sessions_user_id_created_at_index');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('state_aliases');

        if (Schema::hasIndex('outreach_sessions', 'outreach_sessions_report_state_id_created_at_index')) {
            Schema::table('outreach_sessions', function (Blueprint $table) {
                $table->dropIndex('outreach_sessions_report_state_id_created_at_index');
            });
        }

        if (Schema::hasIndex('outreach_sessions', 'outreach_sessions_user_id_created_at_index')) {
            Schema::table('outreach_sessions', function (Blueprint $table) {
                $table->dropIndex('outreach_sessions_user_id_created_at_index');
            });
        }
    }
};
