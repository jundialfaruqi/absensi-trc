<?php

use App\Models\Absensi;
use App\Models\DokumentasiKonsumsi;
use App\Models\Jadwal;
use App\Models\Konsumsi;
use App\Models\Opd;
use App\Models\Penugasan;
use App\Models\Personnel;
use App\Models\Shift;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

beforeEach(function () {
    $permission = Permission::firstOrCreate(['name' => 'lihat-dashboard', 'group' => 'Dashboard']);
    $role = Role::firstOrCreate(['name' => 'super-admin', 'color' => '#ef4444']);
    $role->givePermissionTo($permission);
});

test('dashboard filter siang and malam includes flexible personnel based on actual attendance hours', function () {
    $user = User::factory()->create();
    $user->assignRole('super-admin');

    $opd = Opd::create(['name' => 'Dinkes', 'singkatan' => 'DINKES', 'warna' => '#22c55e']);
    $penugasan = Penugasan::create(['name' => 'Medis', 'opd_id' => $opd->id]);

    $today = Carbon::today()->format('Y-m-d');

    // 1. Personel Fleksibel Siang
    $personnelSiang = Personnel::create([
        'name' => 'Budi Siang Flex',
        'nik' => '1234567890123451',
        'nomor_hp' => '081234567891',
        'email' => 'budi.flex@test.com',
        'password' => bcrypt('password'),
        'pin' => bcrypt('123456'),
        'opd_id' => $opd->id,
        'penugasan_id' => $penugasan->id,
        'attendance_type' => 'FLEXIBLE',
    ]);
    Absensi::create([
        'personnel_id' => $personnelSiang->id,
        'tanggal' => $today,
        'jam_masuk' => $today.' 08:00:00',
        'jam_pulang' => $today.' 14:00:00',
        'status' => 'HADIR',
        'status_masuk' => 'HADIR',
        'status_pulang' => 'HADIR',
    ]);

    // 2. Personel Fleksibel Malam
    $personnelMalam = Personnel::create([
        'name' => 'Siti Malam Flex',
        'nik' => '1234567890123452',
        'nomor_hp' => '081234567892',
        'email' => 'siti.flex@test.com',
        'password' => bcrypt('password'),
        'pin' => bcrypt('123456'),
        'opd_id' => $opd->id,
        'penugasan_id' => $penugasan->id,
        'attendance_type' => 'FLEXIBLE',
    ]);
    Absensi::create([
        'personnel_id' => $personnelMalam->id,
        'tanggal' => $today,
        'jam_masuk' => $today.' 19:30:00',
        'jam_pulang' => $today.' 23:30:00',
        'status' => 'HADIR',
        'status_masuk' => 'HADIR',
        'status_pulang' => 'HADIR',
    ]);

    // Test Filter Siang
    Livewire::actingAs($user)
        ->test('admin::dashboard')
        ->call('load')
        ->set('filterShift', 'siang')
        ->assertSee('Budi Siang Flex')
        ->assertDontSee('Siti Malam Flex');

    // Test Filter Malam
    Livewire::actingAs($user)
        ->test('admin::dashboard')
        ->call('load')
        ->set('filterShift', 'malam')
        ->assertSee('Siti Malam Flex')
        ->assertDontSee('Budi Siang Flex');

    // Test Filter Flexible
    Livewire::actingAs($user)
        ->test('admin::dashboard')
        ->call('load')
        ->set('filterShift', 'flexible')
        ->assertSee('Budi Siang Flex')
        ->assertSee('Siti Malam Flex');
});

test('dashboard calculates maksimal and riil konsumsi for scheduled and flexible personnel across shift filters', function () {
    $user = User::factory()->create();
    $user->assignRole('super-admin');
    $opd = Opd::create(['name' => 'Dinas Sosial Test', 'singkatan' => 'DINSOS']);
    $penugasan = Penugasan::create(['name' => 'TRC']);
    $today = now()->format('Y-m-d');

    $konsumsiSiang = Konsumsi::firstOrCreate(['nama' => 'siang']);
    $konsumsiMalam = Konsumsi::firstOrCreate(['nama' => 'malam']);

    $shiftP1 = Shift::create([
        'name' => 'P1',
        'type' => 'shift',
        'start_time' => '07:00:00',
        'end_time' => '19:00:00',
        'color' => '#10b981',
    ]);
    $shiftP1->konsumsis()->sync([$konsumsiSiang->id]);

    $shiftM1 = Shift::create([
        'name' => 'M1',
        'type' => 'shift',
        'start_time' => '19:00:00',
        'end_time' => '07:00:00',
        'color' => '#6366f1',
    ]);
    $shiftM1->konsumsis()->sync([$konsumsiMalam->id]);

    $shiftPM = Shift::create([
        'name' => 'PM',
        'type' => 'shift',
        'start_time' => '07:00:00',
        'end_time' => '07:00:00',
        'color' => '#f59e0b',
    ]);
    $shiftPM->konsumsis()->sync([$konsumsiSiang->id, $konsumsiMalam->id]);

    $createPersonnel = function (string $name, string $email, string $type) use ($opd, $penugasan) {
        return Personnel::create([
            'name' => $name,
            'opd_id' => $opd->id,
            'penugasan_id' => $penugasan->id,
            'email' => $email,
            'password' => bcrypt('password'),
            'attendance_type' => $type,
        ]);
    };

    $p1Hadir = $createPersonnel('P1 Hadir', 'p1hadir@example.com', 'SCHEDULED');
    $p1Alpa = $createPersonnel('P1 Alpa', 'p1alpa@example.com', 'SCHEDULED');
    $m1Hadir = $createPersonnel('M1 Hadir', 'm1hadir@example.com', 'SCHEDULED');
    $pmHadir = $createPersonnel('PM Hadir', 'pmhadir@example.com', 'SCHEDULED');
    $pmCuti = $createPersonnel('PM Cuti', 'pmcuti@example.com', 'SCHEDULED');
    $flexHadir = $createPersonnel('Flex Hadir Siang', 'flexhadir@example.com', 'FLEXIBLE');
    $flexAlpa = $createPersonnel('Flex Belum Absen', 'flexalpa@example.com', 'FLEXIBLE');

    $addRecord = function ($personnel, $shift, string $status, ?string $jamMasuk = null) use ($today) {
        $jadwal = $shift ? Jadwal::create([
            'personnel_id' => $personnel->id,
            'shift_id' => $shift->id,
            'tanggal' => $today,
            'status' => $status === 'HADIR' ? 'HADIR' : 'ALPA',
            'is_manual' => false,
        ]) : null;

        Absensi::create([
            'personnel_id' => $personnel->id,
            'jadwal_id' => $jadwal?->id,
            'tanggal' => $today,
            'status' => $status,
            'status_masuk' => $status === 'HADIR' ? 'HADIR' : $status,
            'jam_masuk' => $jamMasuk,
        ]);
    };

    $addRecord($p1Hadir, $shiftP1, 'HADIR', "{$today} 07:05:00");
    $addRecord($p1Alpa, $shiftP1, 'ALPA');
    $addRecord($m1Hadir, $shiftM1, 'HADIR', "{$today} 19:05:00");
    $addRecord($pmHadir, $shiftPM, 'HADIR', "{$today} 07:10:00");
    $addRecord($pmCuti, $shiftPM, 'CUTI');
    $addRecord($flexHadir, null, 'HADIR', "{$today} 08:00:00");
    $addRecord($flexAlpa, null, 'ALPA');

    DokumentasiKonsumsi::create([
        'opd_id' => null,
        'tanggal' => $today,
        'jumlah_siang' => 2,
        'jumlah_malam' => 1,
    ]);

    // Mengikuti hitungan halaman Dokumentasi Konsumsi:
    // - Maks. Konsumsi = otomatis dari personel hadir (3 siang + 2 malam = 5; ALPA/CUTI/Belum Absen = 0)
    // - Riil Konsumsi = nilai aktual tabel dokumentasi_konsumsis (2 siang + 1 malam = 3)
    Livewire::actingAs($user)
        ->test('admin::dashboard')
        ->call('load')
        ->set('filterShift', '')
        ->assertSee('dashboard-stats-grid')
        ->assertSee('Maks. Konsumsi')
        ->assertSee('Riil Konsumsi')
        ->assertSee('MAKS. KONSUMSI:')
        ->assertSee('RIIL KONSUMSI:')
        ->assertViewHas('stats', function (array $stats): bool {
            expect($stats)->toMatchArray([
                'total_required' => 7,
                'maksimal_siang' => 3,
                'maksimal_malam' => 2,
                'maksimal_konsumsi' => 5,
                'riil_siang' => 2,
                'riil_malam' => 1,
                'riil_konsumsi' => 3,
                'konsumsi_sublabel' => null,
            ]);

            return true;
        })
        // Filter Siang hanya menghitung porsi sesi siang (Maksimal = 3, Riil = 2)
        ->set('filterShift', 'siang')
        ->assertViewHas('stats', function (array $stats): bool {
            expect($stats)->toMatchArray([
                'maksimal_konsumsi' => 3,
                'riil_konsumsi' => 2,
                'konsumsi_sublabel' => 'Sesi Siang',
            ]);

            return true;
        })
        // Filter Malam hanya menghitung porsi sesi malam (Maksimal = 2, Riil = 1)
        ->set('filterShift', 'malam')
        ->assertViewHas('stats', function (array $stats): bool {
            expect($stats)->toMatchArray([
                'maksimal_konsumsi' => 2,
                'riil_konsumsi' => 1,
                'konsumsi_sublabel' => 'Sesi Malam',
            ]);

            return true;
        })
        // Filter Flexible: hanya yang sudah absen dihitung, ALPA = 0 untuk Maksimal
        ->set('filterShift', 'flexible')
        ->assertViewHas('stats', function (array $stats): bool {
            expect($stats)->toMatchArray([
                'total_required' => 2,
                'maksimal_siang' => 1,
                'maksimal_malam' => 0,
                'maksimal_konsumsi' => 1,
                'riil_siang' => 2,
                'riil_malam' => 1,
                'riil_konsumsi' => 3,
                'konsumsi_sublabel' => null,
            ]);

            return true;
        });
});
