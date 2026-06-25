<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('announcer_audios', function (Blueprint $table) {
            $table->id();
            $table->string('type'); // START_ANNOUNCE, END_ANNOUNCE, DEPARTURE
            $table->string('name');
            $table->string('file_name');
            $table->string('file_path');
            $table->string('mime_type');
            $table->integer('duration')->nullable(); // in seconds
            $table->foreignId('uploaded_by')->constrained('users')->cascadeOnDelete();
            $table->boolean('is_active')->default(false);
            $table->timestamps();

            // Indexes
            $table->index(['type', 'is_active']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('announcer_audios');
    }
};
