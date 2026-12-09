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
        Schema::table('document_requirements', function (Blueprint $table) {
            $table->date('due_date')->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('document_requirements')
            ->whereNull('due_date')
            ->update(['due_date' => '2026-12-31']);

        Schema::table('document_requirements', function (Blueprint $table) {
            $table->date('due_date')->nullable(false)->change();
        });
    }
};
