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
        Schema::table('document_submission_histories', function (Blueprint $table) {
            Schema::table('document_submission_histories', function (Blueprint $table): void {
                $table->string('file_path')->nullable()->after('original_filename');
            });
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('document_submission_histories', function (Blueprint $table) {
            Schema::table('document_submission_histories', function (Blueprint $table): void {
                $table->dropColumn('file_path');
            });
        });
    }
};
