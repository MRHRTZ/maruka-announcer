<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('audio_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('audio_type'); // ANNOUNCE_START, ANNOUNCE_END, DEPARTURE, SONG, SOUNDBOARD
            $table->string('audio_name');
            $table->string('source_type')->nullable(); // e.g. Song, Soundboard, AnnouncerAudio model class name
            $table->unsignedBigInteger('source_id')->nullable();
            $table->timestamp('played_at');
            $table->timestamps();

            // Indexes for faster lookups
            $table->index(['user_id']);
            $table->index(['audio_type']);
            $table->index(['played_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audio_histories');
    }
};
