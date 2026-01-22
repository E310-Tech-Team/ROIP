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
            $table->string('state_of_residence')->nullable()->after('phone');
            $table->text('address')->nullable()->after('state_of_residence');
            $table->boolean('is_rccg_member')->default(true)->after('address');
            $table->string('region')->nullable()->after('is_rccg_member'); // "Region 1", "Region 2", etc.
            $table->string('parish_name')->nullable()->after('region');
            $table->string('profile_photo_path', 2048)->nullable()->after('parish_name');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'state_of_residence', 
                'address', 
                'is_rccg_member', 
                'region', 
                'parish_name',
                'profile_photo_path'
            ]);
        });
    }
};
