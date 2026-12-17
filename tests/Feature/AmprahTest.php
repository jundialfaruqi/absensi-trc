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
use App\Services\AmprahService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

beforeEach(function () {
    Permission::firstOrCreate(['name' => 'amprah-lihat', 'guard_name' => 'web'], ['group' => 'Dokumentasi']);
    Permission::firstOrCreate(['name' => 'lihat-dokumentasi-konsumsi', 'guard_name' => 'web'], ['group' => 'Dokumentasi']);
    Permission::firstOrCreate(['name' => 'ampra-persen-min-kehadiran-edit', 'guard_name' => 'web'], ['group' => 'Dokumentasi']);
    $superAdmin = Role::firstOrCreate(['name' => 'super-admin', 'guard_name' => 'web'], ['color' => '#ef4444']);
    $superAdmin->givePermissionTo(['amprah-lihat', 'lihat-dokumentasi-konsumsi']);
    $devRole = Role::firstOrCreate(['name' => 'dev', 'guard_name' => 'web'], ['color' => '#8b5cf6']);
    $devRole->givePermissionTo(['amprah-lihat', 'ampra-persen-min-kehadiran-edit']);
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
        ->assertSee('Ampra');

    expect(route('amprah'))->toEndWith('/page/ampra');

    $this->actingAs($superAdmin)
        ->get(route('amprah'))
        ->assertSuccessful()
        ->assertSee('Buat Ampra Baru')
        ->assertSee('active bg-base-300 text-base-content font-medium', false);
});

function seedScheduleAndAttendance(Personnel $personnel, Shift $workShift, Shift $offShift, string $ym, int $workDays, int $hadirDays, int $offDays = 0, int $telatDays = 0, int $cutiDays = 0, int $sakitDays = 0, int $izinDays = 0, int $dinasDays = 0): void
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
        } elseif ($i < $hadirDays + $telatDays + $cutiDays + $sakitDays) {
            $status = 'SAKIT';
        } elseif ($i < $hadirDays + $telatDays + $cutiDays + $sakitDays + $izinDays) {
            $status = 'IZIN';
        } elseif ($i < $hadirDays + $telatDays + $cutiDays + $sakitDays + $izinDays + $dinasDays) {
            $status = 'DINAS';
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
        'nik' => '1471012304950001',
        'opd_id' => $opd->id,
        'penugasan_id' => $penugasan->id,
        'email' => 'sia@example.com',
        'password' => bcrypt('password'),
        'attendance_type' => 'SCHEDULED',
    ]);

    $siB = Personnel::create([
        'name' => 'si B',
        'nik' => '1471022304950002',
        'opd_id' => $opd->id,
        'penugasan_id' => $penugasan->id,
        'email' => 'sib@example.com',
        'password' => bcrypt('password'),
        'attendance_type' => 'SCHEDULED',
    ]);

    $siNol = Personnel::create([
        'name' => 'Personel Nol',
        'opd_id' => $opd->id,
        'penugasan_id' => $penugasan->id,
        'email' => 'nol@example.com',
        'password' => bcrypt('password'),
        'attendance_type' => 'SCHEDULED',
    ]);

    // si A: Jan (11/20 -> pass), Feb (10/20 HADIR + 3 TELAT -> fail because counted must > 10), Mar (11/21 -> pass) => 2 months
    seedScheduleAndAttendance($siA, $workShift, $offShift, '2026-01', workDays: 20, hadirDays: 11, offDays: 5);
    seedScheduleAndAttendance($siA, $workShift, $offShift, '2026-02', workDays: 20, hadirDays: 10, offDays: 0, telatDays: 3);
    seedScheduleAndAttendance($siA, $workShift, $offShift, '2026-03', workDays: 21, hadirDays: 11, offDays: 2);

    // si B: passes all 3 months => 3 months -> 1.500.000, tax 75.000, net 1.425.000
    seedScheduleAndAttendance($siB, $workShift, $offShift, '2026-01', workDays: 20, hadirDays: 15);
    seedScheduleAndAttendance($siB, $workShift, $offShift, '2026-02', workDays: 20, hadirDays: 12);
    seedScheduleAndAttendance($siB, $workShift, $offShift, '2026-03', workDays: 20, hadirDays: 11);

    // Personel Nol: fails every month => 0 months (jumlah = 0, must be hidden from Detail & Excel)
    seedScheduleAndAttendance($siNol, $workShift, $offShift, '2026-01', workDays: 20, hadirDays: 10);
    seedScheduleAndAttendance($siNol, $workShift, $offShift, '2026-02', workDays: 20, hadirDays: 5);
    seedScheduleAndAttendance($siNol, $workShift, $offShift, '2026-03', workDays: 20, hadirDays: 0);

    $component = Livewire::actingAs($superAdmin)
        ->test('admin::amprah')
        ->call('openCreateModal')
        ->assertSee('ampra-month-grid', false)
        ->assertSee('amprahMonthRangePicker', false)
        ->set('judul', 'AMPRA HONORARIUM NARASUMBER')
        ->set('kegiatan', '2.16.03.2.02. Pengelolaan E-Government di Lingkup Pemerintah Daerah Kabupaten / Kota')
        ->set('subKegiatan', '2.16.03.2.02.0033. Penyelenggaraan Pusat Kendali Pemerintah Daerah')
        ->set('noRekeningBelanja', '5.1.02.02.001.00003. Honorarium Narasumber atau Pembahas, Moderator, Pembawa Acara dan Panitia')
        ->set('acara', 'FGD Pengelolaan dan Operasional Tim Reaksi Cepat Pekanbaru Aman 112')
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

    expect($amprah->kegiatan)->toBe('2.16.03.2.02. Pengelolaan E-Government di Lingkup Pemerintah Daerah Kabupaten / Kota');
    expect($amprah->sub_kegiatan)->toBe('2.16.03.2.02.0033. Penyelenggaraan Pusat Kendali Pemerintah Daerah');
    expect($amprah->no_rekening_belanja)->toBe('5.1.02.02.001.00003. Honorarium Narasumber atau Pembahas, Moderator, Pembawa Acara dan Panitia');
    expect($amprah->acara)->toBe('FGD Pengelolaan dan Operasional Tim Reaksi Cepat Pekanbaru Aman 112');
    expect($amprah->bulan_label)->toBe('JANUARI - MARET');
    expect($amprah->total_personnels)->toBe(3);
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

    // Detail & Excel route verification (zero-amount Personel Nol must be hidden in both)
    $component->call('openDetailModal', $amprah->id)
        ->assertSet('showDetailModal', true)
        ->assertSee('si A')
        ->assertSee('si B')
        ->assertDontSee('Personel Nol')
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

        // Title & metadata block
        expect($sheet->getCell('A2')->getValue())->toBe('AMPRA HONORARIUM NARASUMBER');
        expect($sheet->getCell('A4')->getValue())->toBe('KEGIATAN');
        expect($sheet->getCell('C4')->getValue())->toBe(': 2.16.03.2.02. Pengelolaan E-Government di Lingkup Pemerintah Daerah Kabupaten / Kota');
        expect($sheet->getCell('A5')->getValue())->toBe('SUBKEGIATAN');
        expect($sheet->getCell('C5')->getValue())->toBe(': 2.16.03.2.02.0033. Penyelenggaraan Pusat Kendali Pemerintah Daerah');
        expect($sheet->getCell('A6')->getValue())->toBe('NO. REKENING BELANJA');
        expect($sheet->getCell('C6')->getValue())->toBe(': 5.1.02.02.001.00003. Honorarium Narasumber atau Pembahas, Moderator, Pembawa Acara dan Panitia');
        expect($sheet->getCell('A7')->getValue())->toBe('ACARA');
        expect($sheet->getCell('C7')->getValue())->toBe(': FGD Pengelolaan dan Operasional Tim Reaksi Cepat Pekanbaru Aman 112');
        expect($sheet->getCell('A8')->getValue())->toBe('BULAN');
        expect($sheet->getCell('C8')->getValue())->toBe(': JANUARI - MARET');

        // Row 10 headings & row 11 numbers
        expect($sheet->getCell('A10')->getValue())->toBe('No.');
        expect($sheet->getStyle('A10')->getAlignment()->getHorizontal())->toBe(Alignment::HORIZONTAL_CENTER);
        expect($sheet->getCell('B10')->getValue())->toBe('NAMA');
        expect($sheet->getCell('D10')->getValue())->toBe('NIK');
        expect($sheet->getCell('E10')->getValue())->toBe('JABATAN DALAM TIM');
        expect($sheet->getCell('F10')->getValue())->toBe('INSTANSI');
        expect($sheet->getCell('G10')->getValue())->toBe('SATUAN');
        expect($sheet->getCell('H10')->getValue())->toBe('KEGIATAN');
        expect($sheet->getCell('J10')->getValue())->toBe('JUMLAH');
        expect($sheet->getCell('K10')->getValue())->toBe('PPH');
        expect($sheet->getCell('M10')->getValue())->toBe('JUMLAH');
        expect($sheet->getCell('N10')->getValue())->toBe('JUMLAH YANG DIBAYARKAN');
        expect($sheet->getCell('O10')->getValue())->toBe('TANDA TANGAN');
        expect((string) $sheet->getCell('A11')->getValue())->toBe('1');
        expect((string) $sheet->getCell('D11')->getValue())->toBe('3');
        expect((string) $sheet->getCell('O11')->getValue())->toBe('12');

        // Row 12: si A (odd -> signature in O12)
        expect($sheet->getCell('A12')->getValue())->toBe(1);
        expect($sheet->getStyle('A12')->getAlignment()->getHorizontal())->toBe(Alignment::HORIZONTAL_CENTER);
        expect($sheet->getCell('B12')->getValue())->toBe('si A');
        expect($sheet->getCell('D12')->getValue())->toBe('1471012304950001');
        expect($sheet->getCell('D12')->getDataType())->toBe(DataType::TYPE_STRING);
        expect($sheet->getCell('D12')->getIgnoredErrors()->getNumberStoredAsText())->toBeTrue();
        expect($sheet->getCell('E12')->getValue())->toBe('Call Taker');
        expect($sheet->getCell('F12')->getValue())->toBe('DINSOS');
        expect($sheet->getCell('G12')->getFormattedValue())->toStartWith('Rp ');
        expect($sheet->getCell('H12')->getValue())->toBe(2);
        expect($sheet->getCell('I12')->getValue())->toBe('bln');
        expect($sheet->getCell('J12')->getFormattedValue())->toStartWith('Rp ');
        expect((float) $sheet->getCell('K12')->getValue())->toBe(5.0);
        expect($sheet->getCell('L12')->getValue())->toBe('%');
        expect($sheet->getCell('M12')->getFormattedValue())->toStartWith('Rp ');
        expect($sheet->getCell('N12')->getFormattedValue())->toStartWith('Rp ');
        expect((float) $sheet->getCell('J12')->getCalculatedValue())->toBe(1000000.0);
        expect((float) $sheet->getCell('M12')->getCalculatedValue())->toBe(50000.0);
        expect((float) $sheet->getCell('N12')->getCalculatedValue())->toBe(950000.0);
        expect($sheet->getCell('O12')->getValue())->toStartWith('1 ');
        expect($sheet->getCell('P12')->getValue())->toBeEmpty();

        // Row 13: si B (even -> signature in P13)
        expect($sheet->getCell('A13')->getValue())->toBe(2);
        expect($sheet->getCell('B13')->getValue())->toBe('si B');
        expect($sheet->getCell('D13')->getValue())->toBe('1471022304950002');
        expect($sheet->getCell('H13')->getValue())->toBe(3);
        expect($sheet->getCell('I13')->getValue())->toBe('bln');
        expect((float) $sheet->getCell('J13')->getCalculatedValue())->toBe(1500000.0);
        expect((float) $sheet->getCell('M13')->getCalculatedValue())->toBe(75000.0);
        expect((float) $sheet->getCell('N13')->getCalculatedValue())->toBe(1425000.0);
        expect($sheet->getCell('O13')->getValue())->toBeEmpty();
        expect($sheet->getCell('P13')->getValue())->toStartWith('2 ');

        // Row 14: TOTAL (Personel Nol must not add extra row)
        expect($sheet->getHighestRow())->toBe(14);
        expect($sheet->getCell('A14')->getValue())->toBe('TOTAL');
        expect((float) $sheet->getCell('J14')->getCalculatedValue())->toBe(2500000.0);
        expect((float) $sheet->getCell('M14')->getCalculatedValue())->toBe(125000.0);
        expect((float) $sheet->getCell('N14')->getCalculatedValue())->toBe(2375000.0);
    } finally {
        @unlink($tempFile);
    }

    // Opening create modal again should show previously saved values as selectable presets
    $component->call('openCreateModal')
        ->assertSee('2.16.03.2.02. Pengelolaan E-Government di Lingkup Pemerintah Daerah Kabupaten / Kota')
        ->assertSee('2.16.03.2.02.0033. Penyelenggaraan Pusat Kendali Pemerintah Daerah')
        ->assertSee('5.1.02.02.001.00003. Honorarium Narasumber atau Pembahas, Moderator, Pembawa Acara dan Panitia')
        ->assertSee('FGD Pengelolaan dan Operasional Tim Reaksi Cepat Pekanbaru Aman 112');

    // Delete verification
    $component->call('confirmDelete', $amprah->id)
        ->assertSet('showDeleteModal', true)
        ->call('deleteAmprah')
        ->assertSet('showDeleteModal', false);

    expect(Amprah::count())->toBe(0);
});

test('amprah counts HADIR, SAKIT, IZIN, and CUTI statuses while excluding TELAT, DINAS, and ALPA', function () {
    $superAdmin = User::factory()->create();
    $superAdmin->assignRole('super-admin');

    $opd = Opd::create(['name' => 'Dinas Kesehatan', 'singkatan' => 'DINKES']);
    $penugasan = Penugasan::create(['name' => 'Medis']);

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

    $eligible = Personnel::create([
        'name' => 'Personel Sakit Izin Cuti',
        'opd_id' => $opd->id,
        'penugasan_id' => $penugasan->id,
        'email' => 'sic@example.com',
        'password' => bcrypt('password'),
        'attendance_type' => 'SCHEDULED',
    ]);

    $ineligible = Personnel::create([
        'name' => 'Personel Telat Dinas',
        'opd_id' => $opd->id,
        'penugasan_id' => $penugasan->id,
        'email' => 'td@example.com',
        'password' => bcrypt('password'),
        'attendance_type' => 'SCHEDULED',
    ]);

    // 8 HADIR + 1 SAKIT + 1 IZIN + 1 CUTI = 11 / 20 -> lolos (> 10), meskipun ada TELAT/DINAS
    seedScheduleAndAttendance(
        $eligible,
        $workShift,
        $offShift,
        '2026-05',
        workDays: 20,
        hadirDays: 8,
        telatDays: 2,
        cutiDays: 1,
        sakitDays: 1,
        izinDays: 1,
        dinasDays: 2
    );

    // 9 HADIR + 2 TELAT + 2 DINAS = 9 / 20 -> tidak lolos (TELAT dan DINAS tidak dihitung)
    seedScheduleAndAttendance(
        $ineligible,
        $workShift,
        $offShift,
        '2026-05',
        workDays: 20,
        hadirDays: 9,
        telatDays: 2,
        dinasDays: 2
    );

    $service = app(AmprahService::class);
    $amprah = $service->generate('2026-05', '2026-05', $opd->id, 500000, 5, $superAdmin->id);

    $itemEligible = $amprah->items->firstWhere('personnel_id', $eligible->id);
    expect($itemEligible->bulan_count)->toBe(1);
    expect($itemEligible->detail_bulan[0]['hadir'])->toBe(11);
    expect($itemEligible->detail_bulan[0]['jadwal'])->toBe(20);
    expect($itemEligible->detail_bulan[0]['lolos'])->toBeTrue();

    $itemIneligible = $amprah->items->firstWhere('personnel_id', $ineligible->id);
    expect($itemIneligible->bulan_count)->toBe(0);
    expect($itemIneligible->detail_bulan[0]['hadir'])->toBe(9);
    expect($itemIneligible->detail_bulan[0]['lolos'])->toBeFalse();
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
        'judul' => 'Ampra OPD B',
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

test('only users with ampra-persen-min-kehadiran-edit permission can view or override minimal kehadiran threshold', function () {
    $superAdmin = User::factory()->create();
    $superAdmin->assignRole('super-admin');

    $devUser = User::factory()->create();
    $devUser->assignRole('dev');

    $opd = Opd::create(['name' => 'Dinas Perhubungan', 'singkatan' => 'DISHUB']);
    $penugasan = Penugasan::create(['name' => 'Operator']);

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

    $p = Personnel::create([
        'name' => 'Personel 10 Persen',
        'opd_id' => $opd->id,
        'penugasan_id' => $penugasan->id,
        'email' => 'p10@example.com',
        'password' => bcrypt('password'),
        'attendance_type' => 'SCHEDULED',
    ]);
    seedScheduleAndAttendance($p, $workShift, $offShift, '2026-12', workDays: 20, hadirDays: 2);

    // Super admin tanpa permission khusus tidak melihat input & override dipaksa balik ke 50% + hari ini
    Livewire::actingAs($superAdmin)
        ->test('admin::amprah')
        ->call('openCreateModal')
        ->assertDontSee('Minimal Kehadiran (%)')
        ->assertDontSee('Tanggal Akhir (Cut-off)')
        ->set('startMonth', '2026-12')
        ->set('endMonth', '2026-12')
        ->set('selectedOpdId', (string) $opd->id)
        ->set('minPersenKehadiran', 0)
        ->set('cutoffDate', '2026-12-31')
        ->call('generateAndSave')
        ->assertHasNoErrors();

    $amprahDefault = Amprah::with('items')->latest('id')->firstOrFail();
    expect($amprahDefault->min_persen_kehadiran)->toBe(50.0);
    expect($amprahDefault->cutoff_date->format('Y-m-d'))->toBe(Carbon::today()->format('Y-m-d'));
    expect($amprahDefault->items->firstWhere('personnel_id', $p->id)->bulan_count)->toBe(0);

    // Role dev memiliki permission ampra-persen-min-kehadiran-edit dan melihat field dengan default 50 & hari ini
    Livewire::actingAs($devUser)
        ->test('admin::amprah')
        ->call('openCreateModal')
        ->assertSee('Minimal Kehadiran (%)')
        ->assertSee('Tanggal Akhir (Cut-off)')
        ->assertSet('minPersenKehadiran', 50)
        ->assertSet('cutoffDate', Carbon::today()->format('Y-m-d'));
});

test('dev setting min threshold to 0 passes scheduled personnel with >= 1 attendance while excluding 0 attendance and flexible personnel', function () {
    $devUser = User::factory()->create();
    $devUser->assignRole('dev');

    $opd = Opd::create(['name' => 'Satpol PP', 'singkatan' => 'SATPOLPP']);
    $penugasan = Penugasan::create(['name' => 'Patroli']);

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

    $scheduledOneHadir = Personnel::create([
        'name' => 'Scheduled 1 Hadir',
        'opd_id' => $opd->id,
        'penugasan_id' => $penugasan->id,
        'email' => 's1@example.com',
        'password' => bcrypt('password'),
        'attendance_type' => 'SCHEDULED',
    ]);
    $scheduledZeroHadir = Personnel::create([
        'name' => 'Scheduled 0 Hadir',
        'opd_id' => $opd->id,
        'penugasan_id' => $penugasan->id,
        'email' => 's0@example.com',
        'password' => bcrypt('password'),
        'attendance_type' => 'SCHEDULED',
    ]);
    $flexiblePersonnel = Personnel::create([
        'name' => 'Personel Fleksibel',
        'opd_id' => $opd->id,
        'penugasan_id' => $penugasan->id,
        'email' => 'flex@example.com',
        'password' => bcrypt('password'),
        'attendance_type' => 'FLEXIBLE',
    ]);

    seedScheduleAndAttendance($scheduledOneHadir, $workShift, $offShift, '2026-12', workDays: 20, hadirDays: 1);
    seedScheduleAndAttendance($scheduledZeroHadir, $workShift, $offShift, '2026-12', workDays: 20, hadirDays: 0);
    seedScheduleAndAttendance($flexiblePersonnel, $workShift, $offShift, '2026-12', workDays: 20, hadirDays: 20);

    $component = Livewire::actingAs($devUser)
        ->test('admin::amprah')
        ->call('openCreateModal')
        ->set('startMonth', '2026-12')
        ->set('endMonth', '2026-12')
        ->set('selectedOpdId', (string) $opd->id)
        ->set('hargaSatuan', 500000)
        ->set('pajakPersen', 5)
        ->set('minPersenKehadiran', 0)
        ->call('generateAndSave')
        ->assertHasNoErrors();

    $amprah = Amprah::with('items')->latest('id')->firstOrFail();
    expect($amprah->min_persen_kehadiran)->toBe(0.0);
    expect($amprah->items->firstWhere('personnel_id', $scheduledOneHadir->id)->bulan_count)->toBe(1);
    expect($amprah->items->firstWhere('personnel_id', $scheduledZeroHadir->id)->bulan_count)->toBe(0);
    expect($amprah->items->firstWhere('personnel_id', $flexiblePersonnel->id)->bulan_count)->toBe(0);
    expect($amprah->grand_total_jumlah)->toBe(500000.0);

    $component->call('openDetailModal', $amprah->id)
        ->assertSee('Scheduled 1 Hadir')
        ->assertDontSee('Scheduled 0 Hadir')
        ->assertDontSee('Personel Fleksibel')
        ->assertDontSee('Min. Hadir:');
});

test('running month amprah uses cutoff date today by default for all users while keeping past months full', function () {
    Carbon::setTestNow(Carbon::create(2026, 12, 14, 18, 0, 0));

    try {
        $superAdmin = User::factory()->create();
        $superAdmin->assignRole('super-admin');

        $devUser = User::factory()->create();
        $devUser->assignRole('dev');

        $opd = Opd::create(['name' => 'BPBD', 'singkatan' => 'BPBD']);
        $penugasan = Penugasan::create(['name' => 'TRC']);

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

        $personel = Personnel::create([
            'name' => 'Andi Des Berjalan',
            'opd_id' => $opd->id,
            'penugasan_id' => $penugasan->id,
            'email' => 'andi.des@example.com',
            'password' => bcrypt('password'),
            'attendance_type' => 'SCHEDULED',
        ]);

        // November penuh: 11 hadir dari 20 jadwal (lolos)
        seedScheduleAndAttendance($personel, $workShift, $offShift, '2026-11', workDays: 20, hadirDays: 11);

        // Desember jadwal penuh 20 hari: 6 hari di tgl 1..14 (tgl 1,3,5,7,10,12 -> 5 hadir, 1 alpa), sisanya 14 hari di tgl 15..28 (belum dijalani -> ALPA)
        $workDaysBeforeCutoff = ['2026-12-01', '2026-12-03', '2026-12-05', '2026-12-07', '2026-12-10', '2026-12-12'];
        foreach ($workDaysBeforeCutoff as $idx => $tgl) {
            $jad = Jadwal::create([
                'personnel_id' => $personel->id,
                'shift_id' => $workShift->id,
                'tanggal' => $tgl,
                'status' => 'SHIFT',
                'is_manual' => false,
            ]);
            $st = $idx < 5 ? 'HADIR' : 'ALPA';
            Absensi::create([
                'personnel_id' => $personel->id,
                'jadwal_id' => $jad->id,
                'tanggal' => $tgl,
                'status' => $st,
                'status_masuk' => $st,
                'status_pulang' => $st,
            ]);
        }
        for ($d = 15; $d <= 28; $d++) {
            $tgl = sprintf('2026-12-%02d', $d);
            $jad = Jadwal::create([
                'personnel_id' => $personel->id,
                'shift_id' => $workShift->id,
                'tanggal' => $tgl,
                'status' => 'SHIFT',
                'is_manual' => false,
            ]);
            Absensi::create([
                'personnel_id' => $personel->id,
                'jadwal_id' => $jad->id,
                'tanggal' => $tgl,
                'status' => 'ALPA',
                'status_masuk' => 'ALPA',
                'status_pulang' => 'ALPA',
            ]);
        }

        // User biasa tanpa permission tetap otomatis memakai cut-off hari ini (2026-12-14):
        // Nov = 11/20 (lolos), Des = 5/6 (lolos) => 2 bulan
        Livewire::actingAs($superAdmin)
            ->test('admin::amprah')
            ->call('openCreateModal')
            ->set('startMonth', '2026-11')
            ->set('endMonth', '2026-12')
            ->set('selectedOpdId', (string) $opd->id)
            ->call('generateAndSave')
            ->assertHasNoErrors();

        $amprahAutoCutoff = Amprah::with('items')->latest('id')->firstOrFail();
        $item = $amprahAutoCutoff->items->firstWhere('personnel_id', $personel->id);
        expect($amprahAutoCutoff->cutoff_date->format('Y-m-d'))->toBe('2026-12-14');
        expect($item->bulan_count)->toBe(2);
        expect($item->detail_bulan[0]['hadir'])->toBe(11);
        expect($item->detail_bulan[0]['jadwal'])->toBe(20);
        expect($item->detail_bulan[1]['hadir'])->toBe(5);
        expect($item->detail_bulan[1]['jadwal'])->toBe(6);
        expect($item->detail_bulan[1]['lolos'])->toBeTrue();

        // Dev mengubah cut-off ke akhir bulan (2026-12-31): Des menjadi 5/20 => gagal
        Livewire::actingAs($devUser)
            ->test('admin::amprah')
            ->call('openCreateModal')
            ->set('startMonth', '2026-12')
            ->set('endMonth', '2026-12')
            ->set('selectedOpdId', (string) $opd->id)
            ->set('cutoffDate', '2026-12-31')
            ->call('generateAndSave')
            ->assertHasNoErrors();

        $amprahFullMonth = Amprah::with('items')->latest('id')->firstOrFail();
        $itemFull = $amprahFullMonth->items->firstWhere('personnel_id', $personel->id);
        expect($amprahFullMonth->cutoff_date->format('Y-m-d'))->toBe('2026-12-31');
        expect($itemFull->detail_bulan[0]['hadir'])->toBe(5);
        expect($itemFull->detail_bulan[0]['jadwal'])->toBe(20);
        expect($itemFull->detail_bulan[0]['lolos'])->toBeFalse();
        expect($itemFull->bulan_count)->toBe(0);
    } finally {
        Carbon::setTestNow();
    }
});

test('full month excludes personnel with <= 7 scheduled days even at 100% attendance while cut-off month remains eligible', function () {
    Carbon::setTestNow(Carbon::create(2026, 12, 14, 18, 0, 0));

    try {
        $devUser = User::factory()->create();
        $devUser->assignRole('dev');

        $opd = Opd::create(['name' => 'BPBD', 'singkatan' => 'BPBD']);
        $penugasan = Penugasan::create(['name' => 'TRC']);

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

        // Tepat 7 hari jadwal di Nov penuh (7/7) dan 5/5 di 1-14 Des (tanpa jadwal lagi 15-31 Des)
        $pSeven = Personnel::create([
            'name' => 'Jadwal 7 Hari',
            'opd_id' => $opd->id,
            'penugasan_id' => $penugasan->id,
            'email' => 'j7@example.com',
            'password' => bcrypt('password'),
            'attendance_type' => 'SCHEDULED',
        ]);
        seedScheduleAndAttendance($pSeven, $workShift, $offShift, '2026-11', workDays: 7, hadirDays: 7);
        seedScheduleAndAttendance($pSeven, $workShift, $offShift, '2026-12', workDays: 5, hadirDays: 5);

        // 8 hari jadwal di Nov penuh (8/8) dan 1/1 di Nov? cek 8/8 lolos
        $pEight = Personnel::create([
            'name' => 'Jadwal 8 Hari',
            'opd_id' => $opd->id,
            'penugasan_id' => $penugasan->id,
            'email' => 'j8@example.com',
            'password' => bcrypt('password'),
            'attendance_type' => 'SCHEDULED',
        ]);
        seedScheduleAndAttendance($pEight, $workShift, $offShift, '2026-11', workDays: 8, hadirDays: 8);

        $service = app(AmprahService::class);

        // Cutoff 2026-12-14: Nov adalah bulan penuh (7/7 GAGAL, 8/8 LOLOS), Des terpotong cutoff (5/5 LOLOS)
        $amprahCutoff = $service->generate('2026-11', '2026-12', $opd->id, 500000, 5, $devUser->id, minPersenKehadiran: 0.0, cutoffDate: '2026-12-14');

        $itemSeven = $amprahCutoff->items->firstWhere('personnel_id', $pSeven->id);
        expect($itemSeven->detail_bulan[0]['jadwal'])->toBe(7);
        expect($itemSeven->detail_bulan[0]['lolos'])->toBeFalse();
        expect($itemSeven->detail_bulan[1]['jadwal'])->toBe(5);
        expect($itemSeven->detail_bulan[1]['lolos'])->toBeTrue();
        expect($itemSeven->bulan_count)->toBe(1);

        $itemEight = $amprahCutoff->items->firstWhere('personnel_id', $pEight->id);
        expect($itemEight->detail_bulan[0]['jadwal'])->toBe(8);
        expect($itemEight->detail_bulan[0]['lolos'])->toBeTrue();
        expect($itemEight->bulan_count)->toBe(1);

        // Cutoff 2026-12-31: Des menjadi bulan penuh sehingga 5/5 (<= 7) juga GAGAL
        $amprahFull = $service->generate('2026-12', '2026-12', $opd->id, 500000, 5, $devUser->id, minPersenKehadiran: 0.0, cutoffDate: '2026-12-31');
        expect($amprahFull->items->firstWhere('personnel_id', $pSeven->id)->bulan_count)->toBe(0);
    } finally {
        Carbon::setTestNow();
    }
});
