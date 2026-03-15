<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('outreach_sessions', function (Blueprint $table) {
            // Prevents duplicate submissions when offline queue retries.
            // Client generates a UUID per submission and includes it; server
            // rejects (or deduplicates) any second request with the same key.
            $table->string('idempotency_key', 64)->nullable()->unique()->after('notes');
        });
    }

    public function down(): void
    {
        Schema::table('outreach_sessions', function (Blueprint $table) {
            $table->dropUnique(['idempotency_key']);
            $table->dropColumn('idempotency_key');
        });
    }
};
