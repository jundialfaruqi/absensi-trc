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
        Schema::table('amprahs', function (Blueprint $table) {
            $table->date('cutoff_date')->nullable()->after('min_persen_kehadiran');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('amprahs', function (Blueprint $table) {
            $table->dropColumn('cutoff_date');
        });
    }
};
