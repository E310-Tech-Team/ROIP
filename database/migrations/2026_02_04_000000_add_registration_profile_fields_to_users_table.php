<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // Registration flow:
            // - is_rccg_member (already exists)
            // - account_type: individual|group|church
            // - individual: denomination
            // - group/church: organization_* fields
            $table->string('account_type')->nullable()->after('is_rccg_member');
            $table->string('denomination')->nullable()->after('account_type');

            $table->string('organization_name')->nullable()->after('denomination');
            $table->string('organization_website', 2048)->nullable()->after('organization_name');
            $table->string('organization_social')->nullable()->after('organization_website');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'account_type',
                'denomination',
                'organization_name',
                'organization_website',
                'organization_social',
            ]);
        });
    }
};

