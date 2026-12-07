<?php

use App\Exports\AmprahExport;
use App\Models\Absensi;
use App\Models\Amprah;
use App\Models\Jadwal;
use App\Models\Opd;
use App\Models\Penugasan;
use App\Models\Personnel;
use App\Models\Shift;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

beforeEach(function () {
    Permission::firstOrCreate(['name' => 'amprah-lihat', 'guard_name' => 'web'], ['group' => 'Dokumentasi']);
    Permission::firstOrCreate(['name' => 'lihat-dokumentasi-konsumsi', 'guard_name' => 'web'], ['group' => 'Dokumentasi']);
    $superAdmin = Role::firstOrCreate(['name' => 'super-admin', 'guard_name' => 'web'], ['color' => '#ef4444']);
    $superAdmin->givePermissionTo(['amprah-lihat', 'lihat-dokumentasi-konsumsi']);
});

test('user without amprah-lihat permission cannot access amprah page or export', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('amprah'))
        ->assertForbidden();

    $amprah = Amprah::create([
        'judul' => 'Test Amprah',
        'start_month' => '2026-01-01',
        'end_month' => '2026-03-01',
        'harga_satuan' => 500000,
        'pajak_persen' => 5,
    ]);

    $this->actingAs($user)
        ->get(route('amprah.export-excel', $amprah))
        ->assertForbidden();
});

test('amprah tab appears on dokumentasi konsumsi only when user has amprah-lihat permission', function () {
    $onlyKonsumsiUser = User::factory()->create();
    $onlyKonsumsiUser->givePermissionTo('lihat-dokumentasi-konsumsi');

    $this->actingAs($onlyKonsumsiUser)
        ->get(route('dokumentasi-konsumsi'))
        ->assertSuccessful()
        ->assertDontSee(route('amprah'));

    $superAdmin = User::factory()->create();
    $superAdmin->assignRole('super-admin');

    $this->actingAs($superAdmin)
        ->get(route('dokumentasi-konsumsi'))
        ->assertSuccessful()
        ->assertSee(route('amprah'))
        ->assertSee('Amprah');

    $this->actingAs($superAdmin)
        ->get(route('amprah'))
        ->assertSuccessful()
        ->assertSee('Buat Amprah Baru');
});

function seedScheduleAndAttendance(Personnel $personnel, Shift $workShift, Shift $offShift, string $ym, int $workDays, int $hadirDays, int $offDays = 0, int $telatDays = 0, int $cutiDays = 0): void
{
    $monthStart = Carbon::createFromFormat('Y-m', $ym)->startOfMonth();

    for ($i = 0; $i < $workDays; $i++) {
        $date = $monthStart->copy()->addDays($i)->format('Y-m-d');
        $jadwal = Jadwal::create([
            'personnel_id' => $personnel->id,
            'shift_id' => $workShift->id,
            'tanggal' => $date,
            'status' => 'SHIFT',
            'is_manual' => false,
        ]);

        $status = 'ALPA';
        if ($i < $hadirDays) {
            $status = 'HADIR';
        } elseif ($i < $hadirDays + $telatDays) {
            $status = 'TELAT';
        } elseif ($i < $hadirDays + $telatDays + $cutiDays) {
            $status = 'CUTI';
        }

        Absensi::create([
            'personnel_id' => $personnel->id,
            'jadwal_id' => $jadwal->id,
            'tanggal' => $date,
            'status' => $status,
            'status_masuk' => $status,
            'status_pulang' => $status,
        ]);
    }

    for ($j = 0; $j < $offDays; $j++) {
        $date = $monthStart->copy()->addDays($workDays + $j)->format('Y-m-d');
        $jadwal = Jadwal::create([
            'personnel_id' => $personnel->id,
            'shift_id' => $offShift->id,
            'tanggal' => $date,
            'status' => 'OFF',
            'is_manual' => false,
        ]);

        Absensi::create([
            'personnel_id' => $personnel->id,
            'jadwal_id' => $jadwal->id,
            'tanggal' => $date,
            'status' => 'OFF',
            'status_masuk' => 'OFF',
            'status_pulang' => 'OFF',
        ]);
    }
}

test('amprah counts a month only when HADIR strictly exceeds half of working schedule and generates matching excel', function () {
    $superAdmin = User::factory()->create(['name' => 'Super Admin Test']);
    $superAdmin->assignRole('super-admin');

    $opd = Opd::create(['name' => 'Dinas Sosial', 'singkatan' => 'DINSOS']);
    $penugasan = Penugasan::create(['name' => 'Call Taker']);

    $workShift = Shift::create([
        'name' => 'P1',
        'type' => 'shift',
        'start_time' => '08:00:00',
        'end_time' => '20:00:00',
        'color' => '#10b981',
    ]);

    $offShift = Shift::create([
        'name' => 'L',
        'type' => 'off',
        'keterangan' => 'OFF',
        'color' => '#64748b',
    ]);

    $siA = Personnel::create([
        'name' => 'si A',
        'opd_id' => $opd->id,
        'penugasan_id' => $penugasan->id,
        'email' => 'sia@example.com',
        'password' => bcrypt('password'),
        'attendance_type' => 'SCHEDULED',
    ]);

    $siB = Personnel::create([
        'name' => 'si B',
        'opd_id' => $opd->id,
        'penugasan_id' => $penugasan->id,
        'email' => 'sib@example.com',
        'password' => bcrypt('password'),
        'attendance_type' => 'SCHEDULED',
    ]);

    // si A: Jan (11/20 -> pass), Feb (10/20 HADIR + 3 TELAT + 2 CUTI -> fail because HADIR must > 10), Mar (11/21 -> pass) => 2 months
    seedScheduleAndAttendance($siA, $workShift, $offShift, '2026-01', workDays: 20, hadirDays: 11, offDays: 5);
    seedScheduleAndAttendance($siA, $workShift, $offShift, '2026-02', workDays: 20, hadirDays: 10, offDays: 0, telatDays: 3, cutiDays: 2);
    seedScheduleAndAttendance($siA, $workShift, $offShift, '2026-03', workDays: 21, hadirDays: 11, offDays: 2);

    // si B: passes all 3 months => 3 months -> 1.500.000, tax 75.000, net 1.425.000
    seedScheduleAndAttendance($siB, $workShift, $offShift, '2026-01', workDays: 20, hadirDays: 15);
    seedScheduleAndAttendance($siB, $workShift, $offShift, '2026-02', workDays: 20, hadirDays: 12);
    seedScheduleAndAttendance($siB, $workShift, $offShift, '2026-03', workDays: 20, hadirDays: 11);

    $component = Livewire::actingAs($superAdmin)
        ->test('admin::amprah')
        ->call('openCreateModal')
        ->assertSee('calendar-range', false)
        ->assertSee('cally', false)
        ->set('startMonth', '2026-01')
        ->set('endMonth', '2026-03')
        ->set('selectedOpdId', (string) $opd->id)
        ->set('hargaSatuan', 500000)
        ->set('pajakPersen', 5)
        ->call('generateAndSave')
        ->assertHasNoErrors()
        ->assertSet('showCreateModal', false)
        ->assertDispatched('amprah-generated');

    $amprah = Amprah::with('items')->firstOrFail();

    expect($amprah->total_personnels)->toBe(2);
    expect($amprah->grand_total_jumlah)->toBe(2500000.0);
    expect($amprah->grand_total_pajak)->toBe(125000.0);
    expect($amprah->grand_total_bersih)->toBe(2375000.0);

    $itemA = $amprah->items->firstWhere('personnel_id', $siA->id);
    expect($itemA->nama)->toBe('si A');
    expect($itemA->jabatan)->toBe('Call Taker');
    expect($itemA->opd_nama)->toBe('DINSOS');
    expect($itemA->bulan_count)->toBe(2);
    expect($itemA->jumlah)->toBe(1000000.0);
    expect($itemA->jumlah_pajak)->toBe(50000.0);
    expect($itemA->total)->toBe(950000.0);

    $itemB = $amprah->items->firstWhere('personnel_id', $siB->id);
    expect($itemB->bulan_count)->toBe(3);
    expect($itemB->jumlah)->toBe(1500000.0);
    expect($itemB->jumlah_pajak)->toBe(75000.0);
    expect($itemB->total)->toBe(1425000.0);

    // Detail & Excel route verification
    $component->call('openDetailModal', $amprah->id)
        ->assertSet('showDetailModal', true)
        ->assertSee('si A')
        ->assertSee('Call Taker')
        ->assertSee('DINSOS');

    $downloadResponse = $this->actingAs($superAdmin)
        ->get(route('amprah.export-excel', $amprah))
        ->assertSuccessful();

    // Generate raw xlsx in memory/temp via AmprahExport and verify structure & formulas
    $rawXlsx = Excel::raw(new AmprahExport($amprah), Maatwebsite\Excel\Excel::XLSX);
    $tempFile = tempnam(sys_get_temp_dir(), 'amprah_xlsx_').'.xlsx';
    file_put_contents($tempFile, $rawXlsx);

    try {
        $spreadsheet = IOFactory::load($tempFile);
        $sheet = $spreadsheet->getActiveSheet();

        expect($sheet->getCell('A1')->getValue())->toBe('No');
        expect($sheet->getStyle('A1')->getAlignment()->getHorizontal())->toBe(Alignment::HORIZONTAL_CENTER);
        expect($sheet->getStyle('A2')->getAlignment()->getHorizontal())->toBe(Alignment::HORIZONTAL_CENTER);
        expect($sheet->getStyle('A1')->getAlignment()->getHorizontal())->toBe(Alignment::HORIZONTAL_CENTER);
        expect($sheet->getStyle('A2')->getAlignment()->getHorizontal())->toBe(Alignment::HORIZONTAL_CENTER);
        expect($sheet->getCell('B1')->getValue())->toBe('Nama');
        expect($sheet->getCell('C1')->getValue())->toBe('Jabatan');
        expect($sheet->getCell('D1')->getValue())->toBe('OPD');
        expect($sheet->getCell('E1')->getValue())->toBe('Bulan');
        expect($sheet->getCell('F1')->getValue())->toBe('Harga Satuan');
        expect($sheet->getCell('G1')->getValue())->toBe('Jumlah');
        expect($sheet->getCell('H1')->getValue())->toBe('Pajak');
        expect($sheet->getCell('I1')->getValue())->toBe('Jumlah Pajak');
        expect($sheet->getCell('J1')->getValue())->toBe('Total');
        expect($sheet->getCell('K1')->getValue())->toBe('TTD');

        // Row 2: si A
        expect($sheet->getCell('B2')->getValue())->toBe('si A');
        expect($sheet->getCell('E2')->getFormattedValue())->toBe('2 Bulan');
        expect($sheet->getCell('F2')->getFormattedValue())->toStartWith('Rp ');
        expect($sheet->getCell('G2')->getFormattedValue())->toStartWith('Rp ');
        expect($sheet->getCell('H2')->getFormattedValue())->toBe('5%');
        expect($sheet->getCell('I2')->getFormattedValue())->toStartWith('Rp ');
        expect($sheet->getCell('J2')->getFormattedValue())->toStartWith('Rp ');
        expect((float) $sheet->getCell('G2')->getCalculatedValue())->toBe(1000000.0);
        expect((float) $sheet->getCell('I2')->getCalculatedValue())->toBe(50000.0);
        expect((float) $sheet->getCell('J2')->getCalculatedValue())->toBe(950000.0);

        // Row 3: si B
        expect($sheet->getCell('B3')->getValue())->toBe('si B');
        expect($sheet->getCell('E3')->getFormattedValue())->toBe('3 Bulan');
        expect((float) $sheet->getCell('G3')->getCalculatedValue())->toBe(1500000.0);
        expect((float) $sheet->getCell('I3')->getCalculatedValue())->toBe(75000.0);
        expect((float) $sheet->getCell('J3')->getCalculatedValue())->toBe(1425000.0);
    } finally {
        @unlink($tempFile);
    }

    // Delete verification
    $component->call('confirmDelete', $amprah->id)
        ->assertSet('showDeleteModal', true)
        ->call('deleteAmprah')
        ->assertSet('showDeleteModal', false);

    expect(Amprah::count())->toBe(0);
});

test('non super admin cannot download or delete amprah belonging to another OPD', function () {
    $opdA = Opd::create(['name' => 'OPD A', 'singkatan' => 'OPDA']);
    $opdB = Opd::create(['name' => 'OPD B', 'singkatan' => 'OPDB']);

    $roleOpd = Role::firstOrCreate(['name' => 'admin-opd', 'guard_name' => 'web']);
    $userOpdA = User::factory()->create();
    $userOpdA->assignRole($roleOpd);
    $userOpdA->givePermissionTo('amprah-lihat');
    $opdA->users()->attach($userOpdA->id);

    $amprahOpdB = Amprah::create([
        'judul' => 'Amprah OPD B',
        'start_month' => '2026-01-01',
        'end_month' => '2026-01-01',
        'opd_id' => $opdB->id,
        'harga_satuan' => 500000,
        'pajak_persen' => 5,
    ]);

    $this->actingAs($userOpdA)
        ->get(route('amprah.export-excel', $amprahOpdB))
        ->assertForbidden();

    Livewire::actingAs($userOpdA)
        ->test('admin::amprah')
        ->call('confirmDelete', $amprahOpdB->id)
        ->assertForbidden();
});
