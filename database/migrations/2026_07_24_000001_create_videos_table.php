<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('videos', function (Blueprint $table) {
            $table->id();
            $table->string('original_name');
            $table->string('stored_name')->nullable();
            $table->string('optimized_name')->nullable();
            $table->bigInteger('original_size')->default(0);
            $table->bigInteger('optimized_size')->nullable();
            $table->string('duration')->nullable();
            $table->string('resolution')->nullable();
            $table->enum('status', ['uploaded', 'processing', 'completed', 'failed'])->default('uploaded');
            $table->text('error_message')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('videos');
    }
};
