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
        $tableName = 'document_submission_histories';
        $indexColumns = ['document_submission_id', 'created_at'];
        $indexName = 'dsh_submission_created_at_index';

        if (! Schema::hasTable($tableName)) {
            Schema::create($tableName, function (Blueprint $table) use ($indexColumns, $indexName) {
                $table->id();
                $table->foreignId('document_submission_id')
                    ->constrained('document_submissions')
                    ->cascadeOnDelete();
                $table->string('action');
                $table->string('status')->nullable();
                $table->text('remarks')->nullable();
                $table->foreignId('actor_id')->nullable()->constrained('users')->restrictOnDelete();
                $table->string('original_filename')->nullable();
                $table->unsignedInteger('correction_count')->default(0);
                $table->timestamps();

                $table->index($indexColumns, $indexName);
            });

            return;
        }

        if (! Schema::hasIndex($tableName, $indexColumns)) {
            Schema::table($tableName, function (Blueprint $table) use ($indexColumns, $indexName) {
                $table->index($indexColumns, $indexName);
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('document_submission_histories');
    }
};
