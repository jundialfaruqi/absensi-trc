<?php

use App\Models\Absensi;
use App\Models\ApkRelease;
use App\Models\DokumentasiKonsumsi;
use App\Models\LeaveRequest;
use App\Models\Personnel;
use App\Models\Setting;
use App\Models\Shift;
use App\Services\KonsumsiService;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Attributes\On;
use Livewire\Attributes\Renderless;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Dashboard')] #[Layout('layouts::admin.app')] class extends Component
{
    public bool $readyToLoad = false;

    public string $filterShift = 'siang';

    public string $filterTanggal = '';

    public function load()
    {
        $this->readyToLoad = true;
        $this->filterTanggal = Carbon::today()->format('Y-m-d');
    }

    #[Renderless]
    public function openEditAbsensiFromDashboard(int $personnelId, string $tanggal): void
    {
        $this->dispatch('openEditAbsensi', personnelId: $personnelId, tanggal: $tanggal);
    }

    #[On('refreshAbsensi')]
    public function refreshDashboard(): void
    {
        // Re-renders dashboard after edit saved
    }

    public function with()
    {
        $user = Auth::user();
        $isSuperAdmin = $user->can('lihat-dashboard');
        $opdId = $user->opd()?->id;
        $shifts = Shift::where('type', 'shift')->orderBy('name')->get();

        if (! $this->readyToLoad) {
            return [
                'stats' => [
                    'total_personnel' => 0,
                    'total_masuk' => 0,
                    'total_pulang' => 0,
                    'total_terlambat' => 0,
                    'total_alpa' => 0,
                    'total_hadir' => 0,
                    'total_izin' => 0,
                    'total_telat' => 0,
                    'pending_leaves_count' => 0,
                    'total_required' => 0,
                    'hadir_percentage' => 0,
                    'maksimal_konsumsi' => 0,
                    'maksimal_siang' => 0,
                    'maksimal_malam' => 0,
                    'riil_konsumsi' => 0,
                    'riil_siang' => 0,
                    'riil_malam' => 0,
                ],
                'activities' => collect(),
                'pendingLeaves' => collect(),
                'latePersonnel' => collect(),
                'absentPersonnel' => collect(),
                'isSuperAdmin' => $isSuperAdmin,
                'opdName' => ! $isSuperAdmin ? $user->opd()?->name : 'Semua OPD',
                'shifts' => $shifts,
                'apkInfo' => [
                    'version' => '',
                    'description' => '',
                    'whats_new' => '',
                    'optional_message' => '',
                ],
            ];
        }

        $today = $this->filterTanggal ?: Carbon::today()->format('Y-m-d');

        // Base query for attendance today
        $absensiBase = Absensi::whereDate('tanggal', $today)
            ->where(function ($q) {
                // Count records that are NOT 'LIBUR'
                $q->whereHas('jadwal.shift', fn ($sq) => $sq->where('type', 'shift'))
                    ->orWhereHas('personnel', fn ($pq) => $pq->where('attendance_type', 'FLEXIBLE'));
            })
            ->when(! $isSuperAdmin, function ($q) use ($opdId) {
                $q->whereHas('personnel', fn ($pq) => $pq->where('opd_id', $opdId));
            })
            ->when($this->filterShift, function ($q) {
                if (is_numeric($this->filterShift)) {
                    $q->whereHas('jadwal.shift', fn ($sq) => $sq->where('id', $this->filterShift));
                } elseif ($this->filterShift === 'flexible') {
                    $q->whereHas('personnel', fn ($pq) => $pq->where('attendance_type', 'FLEXIBLE'));
                } else {
                    $filter = strtolower($this->filterShift);
                    $siangMulai = Setting::get('konsumsi_siang_mulai', '06:00');
                    $siangSelesai = Setting::get('konsumsi_siang_selesai', '15:59');
                    $malamMulai = Setting::get('konsumsi_malam_mulai', '16:00');
                    $malamSelesai = Setting::get('konsumsi_malam_selesai', '05:59');

                    $q->where(function ($sub) use ($filter, $siangMulai, $siangSelesai, $malamMulai, $malamSelesai) {
                        // 1. Shift Terjadwal dengan konsumsi terkait
                        $sub->whereHas('jadwal.shift.konsumsis', fn ($sq) => $sq->where('nama', $filter));

                        // 2. Personel Fleksibel yang hadir pada rentang jam terkait
                        $sub->orWhere(function ($flexQ) use ($filter, $siangMulai, $siangSelesai, $malamMulai, $malamSelesai) {
                            $flexQ->whereHas('personnel', fn ($pq) => $pq->where('attendance_type', 'FLEXIBLE'))
                                ->where(function ($timeQ) use ($filter, $siangMulai, $siangSelesai, $malamMulai, $malamSelesai) {
                                    if ($filter === 'siang') {
                                        $timeQ->where(function ($inQ) use ($siangMulai, $siangSelesai) {
                                            $inQ->whereTime('jam_masuk', '>=', $siangMulai)
                                                ->whereTime('jam_masuk', '<=', $siangSelesai);
                                        })->orWhere(function ($outQ) use ($siangSelesai) {
                                            $outQ->whereTime('jam_pulang', '>=', '11:30')
                                                ->whereTime('jam_pulang', '<=', $siangSelesai);
                                        });
                                    } elseif ($filter === 'malam') {
                                        $timeQ->where(function ($inQ) use ($malamMulai, $malamSelesai) {
                                            $inQ->whereTime('jam_masuk', '>=', $malamMulai)
                                                ->orWhereTime('jam_masuk', '<=', $malamSelesai);
                                        })->orWhere(function ($outQ) use ($malamSelesai) {
                                            $outQ->whereTime('jam_pulang', '>=', '19:00')
                                                ->orWhereTime('jam_pulang', '<=', $malamSelesai);
                                        });
                                    }
                                });
                        });
                    });
                }
            });

        // Detailed Stats
        $statsSummary = (clone $absensiBase)
            ->selectRaw("
                COUNT(*) as total_required,
                COUNT(CASE WHEN absensis.status = 'HADIR' THEN 1 END) as total_hadir,
                COUNT(CASE WHEN absensis.status = 'ALPA' THEN 1 END) as total_alpa,
                COUNT(CASE WHEN absensis.status IN ('CUTI', 'IZIN', 'SAKIT') THEN 1 END) as total_izin,
                COUNT(CASE WHEN absensis.jam_masuk IS NOT NULL THEN 1 END) as total_masuk,
                COUNT(CASE WHEN absensis.jam_pulang IS NOT NULL THEN 1 END) as total_pulang,
                COUNT(CASE WHEN absensis.status_masuk = 'TELAT' THEN 1 END) as total_telat
            ")
            ->first();

        $totalRequired = (int) ($statsSummary->total_required ?? 0);
        $totalHadir = (int) ($statsSummary->total_hadir ?? 0);
        $totalAlpa = (int) ($statsSummary->total_alpa ?? 0);
        $totalIzin = (int) ($statsSummary->total_izin ?? 0);
        $totalMasuk = (int) ($statsSummary->total_masuk ?? 0);
        $totalPulang = (int) ($statsSummary->total_pulang ?? 0);
        $totalTelat = (int) ($statsSummary->total_telat ?? 0);

        $hadirPercentage = $totalRequired > 0
            ? round((($totalHadir + $totalIzin) / $totalRequired) * 100)
            : 0;

        // Activities
        $activities = (clone $absensiBase)
            ->join('personnels', 'absensis.personnel_id', '=', 'personnels.id')
            ->join('opds', 'personnels.opd_id', '=', 'opds.id')
            ->select('absensis.*')
            ->with(['personnel.opd', 'personnel.penugasan', 'jadwal.shift.konsumsis'])
            ->orderBy('opds.singkatan')
            ->latest('absensis.updated_at')
            ->get();

        // Consumption Stats aligned with Dokumentasi Konsumsi:
        // - Maksimal Konsumsi: auto-calculated portions from attending personnel (matching Auto / Maks quota)
        // - Riil Konsumsi: actual recorded portions from dokumentasi_konsumsis table
        $maksimalSiang = 0;
        $maksimalMalam = 0;

        foreach ($activities as $activity) {
            $attendanceType = $activity->personnel?->attendance_type;
            $cell = KonsumsiService::resolveCellKonsumsi($activity, $activity->jadwal, $attendanceType);

            if ($cell['has_siang']) {
                $maksimalSiang++;
            }
            if ($cell['has_malam']) {
                $maksimalMalam++;
            }
        }

        $dokQuery = DokumentasiKonsumsi::whereDate('tanggal', $today)
            ->when(! $isSuperAdmin, fn ($q) => $q->where('opd_id', $opdId));

        $riilSiang = (int) (clone $dokQuery)->sum('jumlah_siang');
        $riilMalam = (int) (clone $dokQuery)->sum('jumlah_malam');

        $activeShiftFilter = strtolower((string) $this->filterShift);
        if ($activeShiftFilter === 'siang') {
            $maksimalKonsumsi = $maksimalSiang;
            $riilKonsumsi = $riilSiang;
            $konsumsiSublabel = 'Sesi Siang';
        } elseif ($activeShiftFilter === 'malam') {
            $maksimalKonsumsi = $maksimalMalam;
            $riilKonsumsi = $riilMalam;
            $konsumsiSublabel = 'Sesi Malam';
        } else {
            $maksimalKonsumsi = $maksimalSiang + $maksimalMalam;
            $riilKonsumsi = $riilSiang + $riilMalam;
            $konsumsiSublabel = null;
        }

        // Pending Leave Requests
        $pendingLeaves = LeaveRequest::where('status', 'PENDING')
            ->when(! $isSuperAdmin, function ($q) use ($opdId) {
                $q->whereHas('personnel', fn ($pq) => $pq->where('opd_id', $opdId));
            })
            ->with(['personnel.opd', 'cuti'])
            ->latest()
            ->take(5)
            ->get();

        // --- Monitoring lists ---
        $latePersonnel = (clone $absensiBase)->where('status_masuk', 'TELAT')->with(['personnel.opd'])->latest('jam_masuk')->get();
        $absentPersonnel = (clone $absensiBase)->where('status', 'ALPA')->with(['personnel.opd', 'jadwal.shift'])->get();

        // Total Registered Personnel (All in DB, filtered by OPD)
        $totalRegistered = Personnel::when(! $isSuperAdmin, fn ($q) => $q->where('opd_id', $opdId))->count();

        // APK Info from latest release
        $latestApk = ApkRelease::latestRelease();

        return [
            'stats' => [
                'total_personnel' => $totalRegistered,
                'total_masuk' => $totalMasuk,
                'total_pulang' => $totalPulang,
                'total_terlambat' => $totalTelat,
                'total_alpa' => $totalAlpa,
                'total_hadir' => $totalHadir,
                'total_izin' => $totalIzin,
                'total_telat' => $totalTelat,
                'pending_leaves_count' => LeaveRequest::where('status', 'PENDING')->when(! $isSuperAdmin, fn ($q) => $q->whereHas('personnel', fn ($pq) => $pq->where('opd_id', $opdId)))->count(),
                'total_required' => $totalRequired,
                'hadir_percentage' => $hadirPercentage,
                'maksimal_konsumsi' => $maksimalKonsumsi,
                'maksimal_siang' => $maksimalSiang,
                'maksimal_malam' => $maksimalMalam,
                'riil_konsumsi' => $riilKonsumsi,
                'riil_siang' => $riilSiang,
                'riil_malam' => $riilMalam,
                'konsumsi_sublabel' => $konsumsiSublabel,
            ],
            'activities' => $activities,
            'pendingLeaves' => $pendingLeaves,
            'latePersonnel' => $latePersonnel,
            'absentPersonnel' => $absentPersonnel,
            'isSuperAdmin' => $isSuperAdmin,
            'opdName' => ! $isSuperAdmin ? $user->opd()?->name : 'Semua OPD',
            'shifts' => $shifts,
            'apkInfo' => [
                'version' => $latestApk?->version ?? 'v1.2.0',
                'description' => $latestApk?->description ?? 'Rilis terbaru dengan penguatan sistem keamanan perangkat.',
                'whats_new' => $latestApk?->whats_new ?? [],
                'optional_message' => $latestApk?->optional_message ?? '',
                'release_date' => $latestApk?->release_date?->format('d/m/Y'),
            ],
        ];
    }

    public function approveLeave($id)
    {
        $request = LeaveRequest::findOrFail($id);
        $user = Auth::user();

        // Security check
        if (! $user->can('lihat-dashboard') && $request->personnel->opd_id !== $user->opd()?->id) {
            $this->dispatch('toast', type: 'error', message: 'Anda tidak memiliki akses.');

            return;
        }

        $request->update([
            'status' => 'APPROVED',
            'processed_by_user_id' => $user->id,
            'processed_at' => now(),
            'admin_note' => 'Disetujui',
        ]);

        // Sync to Absensi table
        $period = CarbonPeriod::create($request->tanggal_mulai, $request->tanggal_selesai);
        foreach ($period as $date) {
            $dateStr = $date->format('Y-m-d');

            $existing = Absensi::where('personnel_id', $request->personnel_id)
                ->whereDate('tanggal', $dateStr)
                ->first();

            $originalMasuk = $existing ? ($existing->original_status_masuk ?? $existing->status_masuk) : 'ALPA';
            $originalPulang = $existing ? ($existing->original_status_pulang ?? $existing->status_pulang) : 'ALPA';

            Absensi::updateOrCreate(
                ['personnel_id' => $request->personnel_id, 'tanggal' => $dateStr],
                [
                    'status' => 'CUTI',
                    'status_masuk' => 'CUTI',
                    'status_pulang' => 'CUTI',
                    'cuti_id' => $request->cuti_id,
                    'keterangan' => $request->alasan,
                    'alasan_edit' => 'Cuti Disetujui (Dashboard)',
                    'edited_by_user_id' => $user->id,
                    'edited_at' => now(),
                    'original_status_masuk' => $originalMasuk,
                    'original_status_pulang' => $originalPulang,
                ]
            );
        }

        $this->dispatch('toast', type: 'success', message: 'Permohonan cuti disetujui.');
    }

    public function rejectLeave($id)
    {
        $request = LeaveRequest::findOrFail($id);
        $user = Auth::user();

        if (! $user->can('lihat-dashboard') && $request->personnel->opd_id !== $user->opd()?->id) {
            $this->dispatch('toast', type: 'error', message: 'Anda tidak memiliki akses.');

            return;
        }

        $request->update([
            'status' => 'REJECTED',
            'processed_by_user_id' => $user->id,
            'processed_at' => now(),
            'admin_note' => 'Ditolak',
        ]);

        $this->dispatch('toast', type: 'success', message: 'Permohonan cuti ditolak.');
    }
};
