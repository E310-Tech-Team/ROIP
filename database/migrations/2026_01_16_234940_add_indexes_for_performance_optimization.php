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
        Schema::table('outreach_sessions', function (Blueprint $table) {
            // Index for filtering outreaches by initiative (e.g., Dashboard stats)
            $table->index('initiative_id');
            // Index for filtering by user (e.g., Light Bearer dashboard)
            $table->index('user_id');
            // Index for filtering by location (e.g., State/LGA filtering)
            $table->index('location_id');
            // Compound index for sorting by date within an initiative (Frequent access pattern)
            $table->index(['initiative_id', 'created_at']); 
        });

        Schema::table('users', function (Blueprint $table) {
            // Index for filtering users by role (e.g., "Active Light Bearers" count)
            $table->index('role_id');
        });

        Schema::table('locations', function (Blueprint $table) {
            // Index for filtering locations by state (e.g., State Coordinator dashboard)
            $table->index('state_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('outreach_sessions', function (Blueprint $table) {
            $table->dropIndex(['initiative_id']);
            $table->dropIndex(['user_id']);
            $table->dropIndex(['location_id']);
            $table->dropIndex(['initiative_id', 'created_at']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['role_id']);
        });

        Schema::table('locations', function (Blueprint $table) {
            $table->dropIndex(['state_id']);
        });
    }
};
