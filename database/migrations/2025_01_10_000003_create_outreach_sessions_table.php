<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('outreach_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('initiative_id')->constrained();
            $table->foreignId('location_id')->constrained();
            $table->foreignId('user_id')->constrained()->comment('Light Bearer ID');
            $table->integer('attendance')->default(0);
            $table->integer('souls_saved')->default(0);
            $table->integer('rededications')->default(0);
            $table->json('session_data')->nullable(); // Answers to dynamic custom fields
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('outreach_sessions');
    }
};
