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
        Schema::create('assessments', function (Blueprint $table) {
            $table->id();
            $table->string('type', 32);
            $table->string('title', 180);
            $table->text('description')->nullable();
            $table->string('google_form_url', 2048);
            $table->timestamp('opens_at');
            $table->timestamp('closes_at');
            $table->timestamps();
            $table->index(['type', 'opens_at', 'closes_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('assessments');
    }
};
