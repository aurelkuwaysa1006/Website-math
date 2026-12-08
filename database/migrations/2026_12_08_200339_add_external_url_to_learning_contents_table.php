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
        Schema::table('learning_contents', function (Blueprint $table) {
            $table->string('external_url', 2048)->nullable()->after('rombel_id');
            $table->string('file_path')->nullable()->change();
            $table->string('original_file_name')->nullable()->change();
            $table->string('mime_type', 150)->nullable()->change();
            $table->unsignedBigInteger('file_size')->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('learning_contents', function (Blueprint $table) {
            $table->dropColumn('external_url');
            $table->string('file_path')->change();
            $table->string('original_file_name')->change();
            $table->string('mime_type', 150)->change();
            $table->unsignedBigInteger('file_size')->change();
        });
    }
};
