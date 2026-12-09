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
        Schema::table('document_requirements', function (Blueprint $table) {
            $table->string('semester', 40)->nullable();
            $table->string('employment_type', 40)->nullable();
            $table->text('subjects')->nullable();
        });

        Schema::create('document_requirement_user', function (Blueprint $table) {
            $table->foreignId('document_requirement_id')
                ->constrained()
                ->cascadeOnDelete();
            $table->foreignId('user_id')
                ->constrained()
                ->cascadeOnDelete();
            $table->primary(['document_requirement_id', 'user_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('document_requirement_user');

        Schema::table('document_requirements', function (Blueprint $table) {
            $table->dropColumn(['semester', 'employment_type', 'subjects']);
        });
    }
};
