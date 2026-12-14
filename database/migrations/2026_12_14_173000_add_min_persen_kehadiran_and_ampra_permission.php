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
        Schema::table('amprahs', function (Blueprint $table) {
            $table->decimal('min_persen_kehadiran', 5, 2)->default(50)->after('pajak_persen');
        });

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $permission = Permission::firstOrCreate(
            ['name' => 'ampra-persen-min-kehadiran-edit', 'guard_name' => 'web'],
            ['group' => 'Dokumentasi']
        );

        $devRole = Role::where('name', 'dev')->where('guard_name', 'web')->first();
        if ($devRole && ! $devRole->hasPermissionTo($permission)) {
            $devRole->givePermissionTo($permission);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('amprahs', function (Blueprint $table) {
            $table->dropColumn('min_persen_kehadiran');
        });

        app(PermissionRegistrar::class)->forgetCachedPermissions();
        Permission::where('name', 'ampra-persen-min-kehadiran-edit')
            ->where('guard_name', 'web')
            ->delete();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
