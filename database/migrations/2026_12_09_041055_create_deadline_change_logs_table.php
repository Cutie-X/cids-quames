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
        Schema::create('deadline_change_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('document_requirement_id')
                ->constrained('document_requirements')
                ->restrictOnDelete();
            $table->date('previous_due_date');
            $table->date('new_due_date');
            $table->text('reason');
            $table->foreignId('changed_by')->constrained('users')->restrictOnDelete();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['document_requirement_id', 'created_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('deadline_change_logs');
    }
};
