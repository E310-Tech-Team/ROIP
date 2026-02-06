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
        Schema::create('rccg_regions', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->timestamps();
        });

        Schema::create('rccg_provinces', function (Blueprint $table) {
            $table->id();
            $table->foreignId('rccg_region_id')->constrained('rccg_regions')->cascadeOnDelete();
            $table->string('name')->unique();
            $table->timestamps();

            $table->index(['rccg_region_id', 'name']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('rccg_provinces');
        Schema::dropIfExists('rccg_regions');
    }
};

