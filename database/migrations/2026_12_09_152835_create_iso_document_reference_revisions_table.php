<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $tableName = 'iso_document_reference_revisions';
        $referenceIndex = 'idrr_reference_created_index';

        if (! Schema::hasTable($tableName)) {
            Schema::create($tableName, function (Blueprint $table) use ($referenceIndex) {
                $table->id();
                $table->foreignId('iso_document_reference_id');
                $table->string('document_code');
                $table->string('title');
                $table->string('revision', 40);
                $table->date('effective_date');
                $table->foreignId('recorded_by')->nullable();
                $table->timestamps();

                $table->index(['iso_document_reference_id', 'created_at'], $referenceIndex);
            });
        }

        if (! Schema::hasIndex($tableName, ['iso_document_reference_id', 'created_at'])) {
            Schema::table($tableName, function (Blueprint $table) use ($referenceIndex) {
                $table->index(['iso_document_reference_id', 'created_at'], $referenceIndex);
            });
        }

        if (! Schema::hasForeignKey($tableName, ['iso_document_reference_id'])) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->foreign('iso_document_reference_id', 'idrr_reference_foreign')
                    ->references('id')
                    ->on('iso_document_references')
                    ->cascadeOnDelete();
            });
        }

        if (! Schema::hasForeignKey($tableName, ['recorded_by'])) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->foreign('recorded_by', 'idrr_recorded_by_foreign')
                    ->references('id')
                    ->on('users')
                    ->nullOnDelete();
            });
        }

        DB::table('iso_document_references')
            ->orderBy('id')
            ->chunkById(100, function ($references): void {
                foreach ($references as $reference) {
                    $hasInitialRevision = DB::table('iso_document_reference_revisions')
                        ->where('iso_document_reference_id', $reference->id)
                        ->where('revision', $reference->latest_revision)
                        ->exists();

                    if ($hasInitialRevision) {
                        continue;
                    }

                    DB::table('iso_document_reference_revisions')->insert([
                        'iso_document_reference_id' => $reference->id,
                        'document_code' => $reference->document_code,
                        'title' => $reference->title,
                        'revision' => $reference->latest_revision,
                        'effective_date' => $reference->effective_date,
                        'recorded_by' => null,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('iso_document_reference_revisions');
    }
};
