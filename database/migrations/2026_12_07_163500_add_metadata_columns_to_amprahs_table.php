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
            $table->string('kegiatan', 500)->nullable()->after('judul');
            $table->string('sub_kegiatan', 500)->nullable()->after('kegiatan');
            $table->string('no_rekening_belanja', 500)->nullable()->after('sub_kegiatan');
            $table->string('acara', 500)->nullable()->after('no_rekening_belanja');
            $table->string('bulan_label', 150)->nullable()->after('acara');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('amprahs', function (Blueprint $table) {
            $table->dropColumn([
                'kegiatan',
                'sub_kegiatan',
                'no_rekening_belanja',
                'acara',
                'bulan_label',
            ]);
        });
    }
};
