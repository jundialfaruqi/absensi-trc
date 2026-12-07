<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('amprahs', function (Blueprint $table) {
            $table->id();
            $table->string('judul');
            $table->date('start_month');
            $table->date('end_month');
            $table->foreignId('opd_id')->nullable()->constrained('opds')->nullOnDelete();
            $table->decimal('harga_satuan', 15, 2);
            $table->decimal('pajak_persen', 5, 2)->default(0);
            $table->unsignedInteger('total_personnels')->default(0);
            $table->decimal('grand_total_jumlah', 18, 2)->default(0);
            $table->decimal('grand_total_pajak', 18, 2)->default(0);
            $table->decimal('grand_total_bersih', 18, 2)->default(0);
            $table->foreignId('created_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('amprah_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('amprah_id')->constrained('amprahs')->cascadeOnDelete();
            $table->foreignId('personnel_id')->nullable()->constrained('personnels')->nullOnDelete();
            $table->string('nama');
            $table->string('jabatan')->nullable();
            $table->string('opd_nama')->nullable();
            $table->unsignedInteger('bulan_count')->default(0);
            $table->decimal('harga_satuan', 15, 2);
            $table->decimal('jumlah', 18, 2)->default(0);
            $table->decimal('pajak_persen', 5, 2)->default(0);
            $table->decimal('jumlah_pajak', 18, 2)->default(0);
            $table->decimal('total', 18, 2)->default(0);
            $table->json('detail_bulan')->nullable();
            $table->timestamps();
        });

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $permission = Permission::firstOrCreate(
            ['name' => 'amprah-lihat', 'guard_name' => 'web'],
            ['group' => 'Dokumentasi']
        );

        $superAdminRole = Role::where('name', 'super-admin')->first();
        if ($superAdminRole && ! $superAdminRole->hasPermissionTo($permission)) {
            $superAdminRole->givePermissionTo($permission);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('amprah_items');
        Schema::dropIfExists('amprahs');

        app(PermissionRegistrar::class)->forgetCachedPermissions();
        Permission::where('name', 'amprah-lihat')->where('guard_name', 'web')->delete();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
