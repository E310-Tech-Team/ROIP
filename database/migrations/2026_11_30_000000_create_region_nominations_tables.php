<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('region_nominations', function (Blueprint $table) {
            $table->id();
            // One submission per region, ever. Enforced by the database so two
            // simultaneous submissions from the same region cannot both succeed.
            $table->foreignId('rccg_region_id')->unique()->constrained('rccg_regions')->cascadeOnDelete();
            $table->string('reference', 12)->unique();
            $table->string('submitter_name', 120);
            $table->string('submitter_phone', 20);
            $table->string('submitter_email', 190)->nullable();
            $table->string('submitter_role', 120)->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->timestamps();
        });

        Schema::create('region_nominees', function (Blueprint $table) {
            $table->id();
            $table->foreignId('region_nomination_id')->constrained('region_nominations')->cascadeOnDelete();
            $table->string('position', 30);
            $table->unsignedTinyInteger('position_order');
            $table->string('full_name', 120);
            $table->string('phone', 20);
            $table->string('email', 190)->nullable();
            $table->timestamps();

            $table->unique(['region_nomination_id', 'position']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('region_nominees');
        Schema::dropIfExists('region_nominations');
    }
};
