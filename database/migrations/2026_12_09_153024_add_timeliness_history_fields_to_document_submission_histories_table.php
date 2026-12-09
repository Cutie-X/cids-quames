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
                $table->string('previous_timeliness_classification')->nullable();
                $table->string('new_timeliness_classification')->nullable();
                $table->date('previous_due_date')->nullable();
                $table->date('new_due_date')->nullable();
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
                $table->dropColumn([
                    'previous_timeliness_classification',
                    'new_timeliness_classification',
                    'previous_due_date',
                    'new_due_date',
                ]);
            });
        });
    }
};
