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
        Schema::create('tugas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('learning_content_id')->constrained()->restrictOnDelete();
            $table->foreignId('academic_year_id')->constrained('tahun_ajarans')->restrictOnDelete();
            $table->foreignId('rombel_id')->nullable()->constrained()->nullOnDelete();
            $table->text('instructions')->nullable();
            $table->timestamps();
            $table->unique(['learning_content_id', 'academic_year_id', 'rombel_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tugas');
    }
};
