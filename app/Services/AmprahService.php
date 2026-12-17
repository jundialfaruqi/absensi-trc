<?php

namespace App\Services;

use App\Models\Absensi;
use App\Models\Amprah;
use App\Models\AmprahItem;
use App\Models\Jadwal;
use App\Models\Personnel;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class AmprahService
{
    /** @var list<string> */
    public const COUNTED_STATUSES = ['HADIR', 'SAKIT', 'IZIN', 'CUTI'];

    public const MIN_FULL_MONTH_SCHEDULE_DAYS = 7;

    /**
     * Generate and persist an Amprah snapshot based on monthly schedules and eligible attendance statuses.
     */
    public function generate(
        string $startMonthYm,
        string $endMonthYm,
        ?int $opdId,
        float $hargaSatuan,
        float $pajakPersen,
        ?int $createdByUserId = null,
        ?string $judul = null,
        ?string $kegiatan = null,
        ?string $subKegiatan = null,
        ?string $noRekeningBelanja = null,
        ?string $acara = null,
        ?string $bulanLabel = null,
        float $minPersenKehadiran = 50.0,
        ?string $cutoffDate = null
    ): Amprah {
        $minPersen = round(max(0.0, min(100.0, $minPersenKehadiran)), 2);
        $cutoff = trim((string) $cutoffDate) !== ''
            ? Carbon::parse($cutoffDate)->format('Y-m-d')
            : Carbon::today()->format('Y-m-d');
        $start = Carbon::createFromFormat('Y-m', $startMonthYm)->startOfMonth();
        $end = Carbon::createFromFormat('Y-m', $endMonthYm)->startOfMonth();

        if ($start->gt($end)) {
            [$start, $end] = [$end, $start];
        }

        $months = [];
        $cursor = $start->copy();
        while ($cursor->lte($end)) {
            $months[] = $cursor->copy();
            $cursor->addMonth();
        }

        $rangeStart = $start->copy()->startOfMonth()->format('Y-m-d');
        $rangeEnd = min($end->copy()->endOfMonth()->format('Y-m-d'), $cutoff);

        $personnels = Personnel::query()
            ->with(['opd', 'penugasan'])
            ->leftJoin('opds', 'personnels.opd_id', '=', 'opds.id')
            ->select('personnels.*')
            ->when($opdId, fn ($q) => $q->where('personnels.opd_id', $opdId))
            ->orderBy('opds.name')
            ->orderBy('personnels.name')
            ->get();

        $personnelIds = $personnels->pluck('id')->all();

        $workingDatesByPersonnel = [];
        $hadirDatesByPersonnel = [];

        if (! empty($personnelIds) && $rangeEnd >= $rangeStart) {
            $jadwals = Jadwal::with('shift')
                ->whereIn('personnel_id', $personnelIds)
                ->whereDate('tanggal', '>=', $rangeStart)
                ->whereDate('tanggal', '<=', $rangeEnd)
                ->get();

            foreach ($jadwals as $jadwal) {
                $isWorkingShift = ($jadwal->shift && $jadwal->shift->type === 'shift')
                    || (! $jadwal->shift && strtoupper((string) $jadwal->status) === 'SHIFT');

                if (! $isWorkingShift) {
                    continue;
                }

                $ym = $jadwal->tanggal->format('Y-m');
                $ymd = $jadwal->tanggal->format('Y-m-d');
                $workingDatesByPersonnel[$jadwal->personnel_id][$ym][$ymd] = true;
            }

            $absensis = Absensi::query()
                ->whereIn('personnel_id', $personnelIds)
                ->whereIn('status', self::COUNTED_STATUSES)
                ->whereDate('tanggal', '>=', $rangeStart)
                ->whereDate('tanggal', '<=', $rangeEnd)
                ->get();

            foreach ($absensis as $absensi) {
                $ym = $absensi->tanggal->format('Y-m');
                $ymd = $absensi->tanggal->format('Y-m-d');
                $hadirDatesByPersonnel[$absensi->personnel_id][$ym][$ymd] = true;
            }
        }

        $resolvedJudul = trim((string) $judul);
        if ($resolvedJudul === '') {
            $resolvedJudul = 'AMPRA HONORARIUM NARASUMBER';
        }

        $resolvedBulanLabel = trim((string) $bulanLabel);
        if ($resolvedBulanLabel === '') {
            $startId = $start->copy()->locale('id');
            $endId = $end->copy()->locale('id');

            if ($start->equalTo($end)) {
                $resolvedBulanLabel = strtoupper($startId->translatedFormat('F'));
            } elseif ($start->year === $end->year) {
                $resolvedBulanLabel = strtoupper($startId->translatedFormat('F').' - '.$endId->translatedFormat('F'));
            } else {
                $resolvedBulanLabel = strtoupper($startId->translatedFormat('F Y').' - '.$endId->translatedFormat('F Y'));
            }
        }

        return DB::transaction(function () use (
            $resolvedJudul,
            $kegiatan,
            $subKegiatan,
            $noRekeningBelanja,
            $acara,
            $resolvedBulanLabel,
            $start,
            $end,
            $opdId,
            $hargaSatuan,
            $pajakPersen,
            $minPersen,
            $cutoff,
            $createdByUserId,
            $personnels,
            $months,
            $workingDatesByPersonnel,
            $hadirDatesByPersonnel
        ) {
            $grandJumlah = 0.0;
            $grandPajak = 0.0;
            $grandTotal = 0.0;
            $itemsPayload = [];

            foreach ($personnels as $personnel) {
                $bulanCount = 0;
                $detailBulan = [];
                $isEligibleType = $personnel->attendance_type !== 'FLEXIBLE';

                foreach ($months as $monthDate) {
                    $ym = $monthDate->format('Y-m');
                    $monthEndYmd = $monthDate->copy()->endOfMonth()->format('Y-m-d');
                    $isFullMonth = $monthEndYmd <= $cutoff;

                    $jadwalCount = $isEligibleType ? count($workingDatesByPersonnel[$personnel->id][$ym] ?? []) : 0;
                    $hadirCount = $isEligibleType ? count($hadirDatesByPersonnel[$personnel->id][$ym] ?? []) : 0;
                    $meetsMinSchedule = $isFullMonth
                        ? $jadwalCount > self::MIN_FULL_MONTH_SCHEDULE_DAYS
                        : $jadwalCount > 0;
                    $meetsThreshold = $minPersen >= 100
                        ? $hadirCount >= $jadwalCount
                        : ($hadirCount * 100) > ($jadwalCount * $minPersen);
                    $lolos = $isEligibleType && $meetsMinSchedule && $hadirCount > 0 && $meetsThreshold;

                    if ($lolos) {
                        $bulanCount++;
                    }

                    $detailBulan[] = [
                        'month' => $ym,
                        'label' => $monthDate->translatedFormat('M Y'),
                        'jadwal' => $jadwalCount,
                        'hadir' => $hadirCount,
                        'lolos' => $lolos,
                    ];
                }

                $jumlah = round($bulanCount * $hargaSatuan, 2);
                $jumlahPajak = round($jumlah * ($pajakPersen / 100), 2);
                $total = round($jumlah - $jumlahPajak, 2);

                $grandJumlah += $jumlah;
                $grandPajak += $jumlahPajak;
                $grandTotal += $total;

                $itemsPayload[] = [
                    'personnel_id' => $personnel->id,
                    'nama' => $personnel->name,
                    'nik' => $personnel->nik,
                    'jabatan' => $personnel->penugasan?->name ?? '-',
                    'opd_nama' => $personnel->opd?->singkatan ?: ($personnel->opd?->name ?? '-'),
                    'bulan_count' => $bulanCount,
                    'harga_satuan' => $hargaSatuan,
                    'jumlah' => $jumlah,
                    'pajak_persen' => $pajakPersen,
                    'jumlah_pajak' => $jumlahPajak,
                    'total' => $total,
                    'detail_bulan' => json_encode($detailBulan),
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }

            $amprah = Amprah::create([
                'judul' => $resolvedJudul,
                'kegiatan' => trim((string) $kegiatan) ?: null,
                'sub_kegiatan' => trim((string) $subKegiatan) ?: null,
                'no_rekening_belanja' => trim((string) $noRekeningBelanja) ?: null,
                'acara' => trim((string) $acara) ?: null,
                'bulan_label' => $resolvedBulanLabel,
                'start_month' => $start->format('Y-m-d'),
                'end_month' => $end->format('Y-m-d'),
                'opd_id' => $opdId,
                'harga_satuan' => $hargaSatuan,
                'pajak_persen' => $pajakPersen,
                'min_persen_kehadiran' => $minPersen,
                'cutoff_date' => $cutoff,
                'total_personnels' => count($itemsPayload),
                'grand_total_jumlah' => round($grandJumlah, 2),
                'grand_total_pajak' => round($grandPajak, 2),
                'grand_total_bersih' => round($grandTotal, 2),
                'created_by_user_id' => $createdByUserId,
            ]);

            if (! empty($itemsPayload)) {
                $rows = array_map(fn (array $item) => array_merge($item, ['amprah_id' => $amprah->id]), $itemsPayload);
                AmprahItem::insert($rows);
            }

            return $amprah->load(['items', 'opd', 'creator']);
        });
    }
}
