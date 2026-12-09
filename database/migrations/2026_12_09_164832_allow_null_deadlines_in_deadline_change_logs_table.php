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
        Schema::table('deadline_change_logs', function (Blueprint $table) {
            $table->date('previous_due_date')->nullable()->change();
            $table->date('new_due_date')->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (
            DB::table('deadline_change_logs')
                ->whereNull('previous_due_date')
                ->orWhereNull('new_due_date')
                ->exists()
        ) {
            throw new RuntimeException('Cannot restore non-null deadline history columns while null dates exist.');
        }

        Schema::table('deadline_change_logs', function (Blueprint $table) {
            $table->date('previous_due_date')->nullable(false)->change();
            $table->date('new_due_date')->nullable(false)->change();
        });
    }
};
