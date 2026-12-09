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
        Schema::create('document_submissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('document_requirement_id')
                ->constrained('document_requirements')
                ->restrictOnDelete();
            $table->foreignId('iso_document_reference_id')
                ->constrained('iso_document_references')
                ->restrictOnDelete();
            $table->string('selected_iso_revision');
            $table->string('iso_validation_status');
            $table->string('file_path');
            $table->string('original_filename');
            $table->string('status')->default('submitted');
            $table->timestamp('initial_submitted_at');
            $table->timestamp('last_submitted_at');
            $table->unsignedInteger('correction_count')->default(0);
            $table->string('timeliness_classification')->nullable();
            $table->text('assistant_remarks')->nullable();
            $table->foreignId('assistant_reviewed_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->text('head_remarks')->nullable();
            $table->foreignId('head_reviewed_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'last_submitted_at']);
            $table->index(['status', 'last_submitted_at']);
            $table->index(['document_requirement_id', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('document_submissions');
    }
};
