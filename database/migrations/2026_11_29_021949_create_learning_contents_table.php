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
        Schema::create('learning_contents', function (Blueprint $table) {
            $table->id();
            $table->string('type', 32);
            $table->string('title', 180);
            $table->text('description')->nullable();
            $table->string('category', 120)->nullable();
            $table->foreignId('academic_year_id')->nullable()->constrained('tahun_ajarans')->nullOnDelete();
            $table->foreignId('rombel_id')->nullable()->constrained()->nullOnDelete();
            $table->string('file_path');
            $table->string('original_file_name');
            $table->string('mime_type', 150);
            $table->unsignedBigInteger('file_size');
            $table->string('answer_key_path')->nullable();
            $table->string('answer_key_original_file_name')->nullable();
            $table->timestamps();
            $table->index(['type', 'category']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('learning_contents');
    }
};
