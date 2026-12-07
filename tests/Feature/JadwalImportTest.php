<?php

use App\Imports\JadwalImport;
use App\Models\Absensi;
use App\Models\Jadwal;
use App\Models\Opd;
use App\Models\Personnel;
use App\Models\Shift;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

beforeEach(function () {
    Storage::fake('public');

    $perm = Permission::firstOrCreate(['name' => 'manajemen-jadwal-import', 'group' => 'Jadwal']);
    $role = Role::firstOrCreate(['name' => 'super-admin', 'color' => '#ef4444']);
    $role->givePermissionTo($perm);
});

test('user without permission cannot access jadwal import', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('jadwal.import'))
        ->assertForbidden();
});

test('super admin can access jadwal import page', function () {
    $user = User::factory()->create();
    $user->assignRole('super-admin');

    $this->actingAs($user)
        ->get(route('jadwal.import'))
        ->assertSuccessful()
        ->assertSee('Import Jadwal');
});

test('uploading excel file auto-detects target period and updates month and year properties', function () {
    $user = User::factory()->create();
    $user->assignRole('super-admin');

    $excelPath = file_exists('/Users/macprom4/Herd/absensi-trc/template_jadwal_2026_11 OK.xlsx')
        ? '/Users/macprom4/Herd/absensi-trc/template_jadwal_2026_11 OK.xlsx'
        : '/Users/macprom4/Herd/absensi-trc/template_jadwal_2026_10.xlsx';
    if (! file_exists($excelPath)) {
        $this->markTestSkipped('Sample template excel file not found');
    }

    $file = UploadedFile::fake()->createWithContent(
        basename($excelPath),
        file_get_contents($excelPath)
    );

    // Initialized with September 2026 (09)
    $component = Livewire::actingAs($user)
        ->withQueryParams(['month' => '09', 'year' => '2026'])
        ->test('admin::jadwal-import')
        ->assertSet('month', '09')
        ->assertSet('year', '2026')
        ->set('file', $file);

    // After uploading November file, month must automatically switch to 11
    $component->assertSet('month', '11')
        ->assertSet('year', '2026')
        ->assertSet('detectedMonth', '11')
        ->assertSet('detectedYear', '2026')
        ->assertSet('detectedPeriod', 'November 2026')
        ->assertSet('detectedDays', 30)
        ->assertSee('Target Periode Impor')
        ->assertSee('November 2026')
        ->assertSee('Terdeteksi Otomatis');

    $html = $component->html();
    preg_match('/<button type="submit"[^>]*>/s', $html, $m);
    // Button must NOT have the HTML attribute "disabled"
    expect(str_contains($m[0], ' disabled'))->toBeFalse();
});

test('safety guard blocks import if period was manually mismatched', function () {
    $user = User::factory()->create();
    $user->assignRole('super-admin');

    $excelPath = '/Users/macprom4/Herd/absensi-trc/template_jadwal_2026_10.xlsx';
    if (! file_exists($excelPath)) {
        $this->markTestSkipped('Sample template excel file not found');
    }

    $file = UploadedFile::fake()->createWithContent(
        'template_jadwal_2026_10.xlsx',
        file_get_contents($excelPath)
    );

    Livewire::actingAs($user)
        ->test('admin::jadwal-import')
        ->set('file', $file)
        ->set('month', '09') // force mismatch back to September
        ->call('import')
        ->assertHasErrors(['file']);
});

test('import executes queued import with correctly detected month and year', function () {
    Excel::fake();

    $user = User::factory()->create();
    $user->assignRole('super-admin');

    $excelPath = '/Users/macprom4/Herd/absensi-trc/template_jadwal_2026_10.xlsx';
    if (! file_exists($excelPath)) {
        $this->markTestSkipped('Sample template excel file not found');
    }

    $file = UploadedFile::fake()->createWithContent(
        'template_jadwal_2026_10.xlsx',
        file_get_contents($excelPath)
    );

    Livewire::actingAs($user)
        ->withQueryParams(['month' => '09', 'year' => '2026'])
        ->test('admin::jadwal-import')
        ->set('file', $file)
        ->call('import');

    Excel::matchByRegex();
    Excel::assertQueued('/^imports\/.+/', function (JadwalImport $import) {
        $ref = new ReflectionClass($import);
        $monthProp = $ref->getProperty('month');
        $monthProp->setAccessible(true);
        $yearProp = $ref->getProperty('year');
        $yearProp->setAccessible(true);

        return $monthProp->getValue($import) === '10' && $yearProp->getValue($import) === '2026';
    });
});

test('getImportProgress returns cached progress reliably', function () {
    $user = User::factory()->create();
    $user->assignRole('super-admin');

    $importId = 'test-uuid-123';
    Cache::put("import_progress_{$importId}", [
        'total' => 100,
        'processed' => 50,
        'status' => 'processing',
        'percentage' => 50,
    ], 3600);

    Livewire::actingAs($user)
        ->test('admin::jadwal-import')
        ->set('importId', $importId)
        ->call('getImportProgress')
        ->assertReturned([
            'total' => 100,
            'processed' => 50,
            'status' => 'processing',
            'percentage' => 50,
        ]);
});

test('dispatchProgress handles broadcasting error gracefully without throwing exception', function () {
    $import = new JadwalImport('10', '2026', null, false, 'test-resilient-id');
    $ref = new ReflectionClass($import);
    $method = $ref->getMethod('dispatchProgress');
    $method->setAccessible(true);

    // Call with valid progress array — should not throw even if reverb/pusher is offline
    $method->invoke($import, [
        'total' => 10,
        'processed' => 10,
        'status' => 'completed',
        'percentage' => 100,
    ]);

    $cached = Cache::get('import_progress_test-resilient-id');
    expect($cached['status'])->toBe('completed');
    expect($cached['percentage'])->toBe(100);
});

function createPartialScheduleExcel(array $rows): string
{
    $spreadsheet = new Spreadsheet;
    $sheet = $spreadsheet->getActiveSheet();
    $sheet->setTitle('Satuan Polisi Pamong Praja');
    $sheet->setCellValue('A1', 'TEMPLATE IMPORT JADWAL SHIFT - SATUAN POLISI PAMONG PRAJA');
    $sheet->setCellValue('A2', 'Periode:');
    $sheet->setCellValue('B2', 'DESEMBER');
    $sheet->setCellValue('A5', 'ID Personnel');
    $sheet->setCellValue('B5', 'Nama Personnel');
    $sheet->setCellValue('C6', '1');
    $sheet->setCellValue('D6', '2');
    $sheet->setCellValue('E6', '3');

    $rowNum = 7;
    foreach ($rows as $row) {
        $sheet->setCellValue("A{$rowNum}", $row['id']);
        $sheet->setCellValue("B{$rowNum}", $row['name']);
        foreach ($row['days'] as $col => $shiftValue) {
            $sheet->setCellValue("{$col}{$rowNum}", $shiftValue);
        }
        $rowNum++;
    }

    $rowNum++;
    $sheet->setCellValue("A{$rowNum}", 'DAFTAR REFERENSI NAMA SHIFT');
    $sheet->setCellValue('A'.($rowNum + 1), '999999');

    $tempPath = tempnam(sys_get_temp_dir(), 'jadwal_test_').'.xlsx';
    (new Xlsx($spreadsheet))->save($tempPath);

    return $tempPath;
}

test('importing partial personnel excel skips confirm modal when only other personnel have schedules', function () {
    Excel::fake();

    $user = User::factory()->create();
    $user->assignRole('super-admin');

    $opdSatpol = Opd::create(['name' => 'Satuan Polisi Pamong Praja', 'singkatan' => 'SATPOL']);
    $opdDishub = Opd::create(['name' => 'Dinas Perhubungan', 'singkatan' => 'DISHUB']);

    $shiftPagi = Shift::create([
        'name' => 'P1',
        'type' => 'shift',
        'start_time' => '08:00:00',
        'end_time' => '20:00:00',
        'color' => '#10b981',
    ]);

    $targetPersonnel = Personnel::create([
        'name' => 'Target Satpol',
        'opd_id' => $opdSatpol->id,
        'penugasan_id' => 1,
        'email' => 'target@example.com',
        'password' => bcrypt('password'),
        'attendance_type' => 'SCHEDULED',
    ]);

    $otherSatpol = Personnel::create([
        'name' => 'Other Satpol',
        'opd_id' => $opdSatpol->id,
        'penugasan_id' => 1,
        'email' => 'othersatpol@example.com',
        'password' => bcrypt('password'),
        'attendance_type' => 'SCHEDULED',
    ]);

    $otherOpd = Personnel::create([
        'name' => 'Other OPD',
        'opd_id' => $opdDishub->id,
        'penugasan_id' => 1,
        'email' => 'otheropd@example.com',
        'password' => bcrypt('password'),
        'attendance_type' => 'SCHEDULED',
    ]);

    foreach ([$otherSatpol, $otherOpd] as $existingPerson) {
        $jadwal = Jadwal::create([
            'personnel_id' => $existingPerson->id,
            'shift_id' => $shiftPagi->id,
            'tanggal' => '2026-12-01',
            'status' => 'SHIFT',
            'is_manual' => false,
        ]);

        Absensi::create([
            'personnel_id' => $existingPerson->id,
            'jadwal_id' => $jadwal->id,
            'tanggal' => '2026-12-01',
            'status' => 'ALPA',
            'status_masuk' => 'ALPA',
            'status_pulang' => 'ALPA',
        ]);
    }

    $excelPath = createPartialScheduleExcel([
        ['id' => $targetPersonnel->id, 'name' => $targetPersonnel->name, 'days' => ['C' => 'P1']],
    ]);

    try {
        expect(JadwalImport::extractPersonnelIdsFromFile($excelPath))->toBe([$targetPersonnel->id]);

        $file = UploadedFile::fake()->createWithContent('Revisi Jadwal Satpol Desember.xlsx', file_get_contents($excelPath));

        Livewire::actingAs($user)
            ->withQueryParams(['month' => '12', 'year' => '2026'])
            ->test('admin::jadwal-import')
            ->set('file', $file)
            ->call('import')
            ->assertSet('showConfirmModal', false);

        Excel::matchByRegex();
        Excel::assertQueued('/^imports\/.+/', function (JadwalImport $import) use ($targetPersonnel) {
            $ref = new ReflectionClass($import);
            $shouldResetProp = $ref->getProperty('shouldReset');
            $shouldResetProp->setAccessible(true);
            $personnelIdsProp = $ref->getProperty('personnelIds');
            $personnelIdsProp->setAccessible(true);

            return $shouldResetProp->getValue($import) === false
                && $personnelIdsProp->getValue($import) === [$targetPersonnel->id];
        });
    } finally {
        @unlink($excelPath);
    }
});

test('super admin confirmImport updates and resets only personnel listed in excel without touching others', function () {
    Storage::fake('local');
    config(['queue.default' => 'sync']);

    $user = User::factory()->create();
    $user->assignRole('super-admin');

    $opdSatpol = Opd::create(['name' => 'Satuan Polisi Pamong Praja', 'singkatan' => 'SATPOL']);
    $opdDishub = Opd::create(['name' => 'Dinas Perhubungan', 'singkatan' => 'DISHUB']);

    $shiftPagi = Shift::create([
        'name' => 'P1',
        'type' => 'shift',
        'start_time' => '08:00:00',
        'end_time' => '20:00:00',
        'color' => '#10b981',
    ]);

    $shiftMalam = Shift::create([
        'name' => 'M1',
        'type' => 'shift',
        'start_time' => '20:00:00',
        'end_time' => '08:00:00',
        'color' => '#3b82f6',
    ]);

    $targetPersonnel = Personnel::create([
        'name' => 'Target Satpol',
        'opd_id' => $opdSatpol->id,
        'penugasan_id' => 1,
        'email' => 'target-reset@example.com',
        'password' => bcrypt('password'),
        'attendance_type' => 'SCHEDULED',
    ]);

    $sameOpdUntouched = Personnel::create([
        'name' => 'Untouched Same OPD',
        'opd_id' => $opdSatpol->id,
        'penugasan_id' => 1,
        'email' => 'untouched-same@example.com',
        'password' => bcrypt('password'),
        'attendance_type' => 'SCHEDULED',
    ]);

    $otherOpdUntouched = Personnel::create([
        'name' => 'Untouched Other OPD',
        'opd_id' => $opdDishub->id,
        'penugasan_id' => 1,
        'email' => 'untouched-other@example.com',
        'password' => bcrypt('password'),
        'attendance_type' => 'SCHEDULED',
    ]);

    // Seed target personnel schedules: Dec 1 (unfilled), Dec 2 (unfilled), Dec 3 (filled attendance)
    foreach (['2026-12-01', '2026-12-02'] as $date) {
        $j = Jadwal::create([
            'personnel_id' => $targetPersonnel->id,
            'shift_id' => $shiftPagi->id,
            'tanggal' => $date,
            'status' => 'SHIFT',
            'is_manual' => false,
        ]);

        Absensi::create([
            'personnel_id' => $targetPersonnel->id,
            'jadwal_id' => $j->id,
            'tanggal' => $date,
            'status' => 'ALPA',
            'status_masuk' => 'ALPA',
            'status_pulang' => 'ALPA',
        ]);
    }

    $filledJadwal = Jadwal::create([
        'personnel_id' => $targetPersonnel->id,
        'shift_id' => $shiftPagi->id,
        'tanggal' => '2026-12-03',
        'status' => 'SHIFT',
        'is_manual' => false,
    ]);

    Absensi::create([
        'personnel_id' => $targetPersonnel->id,
        'jadwal_id' => $filledJadwal->id,
        'tanggal' => '2026-12-03',
        'status' => 'HADIR',
        'status_masuk' => 'HADIR',
        'status_pulang' => 'HADIR',
        'jam_masuk' => '2026-12-03 08:01:00',
    ]);

    // Seed untouched personnel in same OPD and other OPD
    foreach ([$sameOpdUntouched, $otherOpdUntouched] as $otherPerson) {
        $j = Jadwal::create([
            'personnel_id' => $otherPerson->id,
            'shift_id' => $shiftPagi->id,
            'tanggal' => '2026-12-01',
            'status' => 'SHIFT',
            'is_manual' => false,
        ]);

        Absensi::create([
            'personnel_id' => $otherPerson->id,
            'jadwal_id' => $j->id,
            'tanggal' => '2026-12-01',
            'status' => 'ALPA',
            'status_masuk' => 'ALPA',
            'status_pulang' => 'ALPA',
        ]);
    }

    // Excel revises ONLY $targetPersonnel: Dec 1 -> M1, Dec 2 -> blank, Dec 3 -> M1 (should skip because already attended)
    $excelPath = createPartialScheduleExcel([
        ['id' => $targetPersonnel->id, 'name' => $targetPersonnel->name, 'days' => ['C' => 'M1', 'E' => 'M1']],
    ]);

    try {
        $file = UploadedFile::fake()->createWithContent('Revisi Jadwal Satpol Desember.xlsx', file_get_contents($excelPath));

        $component = Livewire::actingAs($user)
            ->withQueryParams(['month' => '12', 'year' => '2026'])
            ->test('admin::jadwal-import')
            ->set('file', $file)
            ->call('import')
            ->assertSet('showConfirmModal', true)
            ->assertSet('affectedPersonnelCount', 1)
            ->assertSee('1 personel');

        $component->call('confirmImport')
            ->assertHasNoErrors()
            ->assertSet('showConfirmModal', false);

        $importId = $component->get('importId');
        expect(Cache::get("import_progress_{$importId}"))->toMatchArray([
            'status' => 'completed',
        ]);

        // Target Dec 1 updated to M1
        expect(
            Jadwal::where('personnel_id', $targetPersonnel->id)
                ->whereDate('tanggal', '2026-12-01')
                ->value('shift_id')
        )->toBe($shiftMalam->id);

        // Target Dec 2 reset because blank in revised file
        expect(
            Jadwal::where('personnel_id', $targetPersonnel->id)
                ->whereDate('tanggal', '2026-12-02')
                ->exists()
        )->toBeFalse();

        // Target Dec 3 preserved with original P1 because attendance was already filled
        expect(
            Jadwal::where('personnel_id', $targetPersonnel->id)
                ->whereDate('tanggal', '2026-12-03')
                ->value('shift_id')
        )->toBe($shiftPagi->id);

        // Other personnel in same OPD and other OPD untouched
        expect(
            Jadwal::where('personnel_id', $sameOpdUntouched->id)
                ->whereDate('tanggal', '2026-12-01')
                ->value('shift_id')
        )->toBe($shiftPagi->id);

        expect(
            Jadwal::where('personnel_id', $otherOpdUntouched->id)
                ->whereDate('tanggal', '2026-12-01')
                ->value('shift_id')
        )->toBe($shiftPagi->id);
    } finally {
        @unlink($excelPath);
    }
});
