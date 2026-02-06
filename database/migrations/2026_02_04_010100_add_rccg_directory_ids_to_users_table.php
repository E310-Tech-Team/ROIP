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
            $table->foreignId('rccg_region_id')->nullable()->after('account_type')->constrained('rccg_regions')->nullOnDelete();
            $table->foreignId('rccg_province_id')->nullable()->after('rccg_region_id')->constrained('rccg_provinces')->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('rccg_province_id');
            $table->dropConstrainedForeignId('rccg_region_id');
        });
    }
};

