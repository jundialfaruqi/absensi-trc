<?php

namespace App\Livewire\Admin\AbsensiInput;

use App\Models\Absensi;
use App\Models\Device;
use App\Models\Jadwal;
use App\Models\Kantor;
use App\Models\Personnel;
use App\Models\Setting;
use App\Models\Shift;
use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;

new #[Title('Input Absen')] #[Layout('layouts::admin.app')] class extends Component
{
    use WithFileUploads;

    public int|string|null $personnelId = null;

    public string $tanggal = '';

    public array $extraDates = [];

    public int|string|null $shiftId = null;

    public string $sesi = 'keduanya'; // masuk | pulang | keduanya

    public string $jamMasuk = '08:00';

    public string $jamPulang = '16:00';

    public string $statusMasuk = 'HADIR'; // HADIR | TELAT

    public string $statusPulang = 'HADIR'; // HADIR | PC

    public int|string|null $kantorId = null;

    public ?string $latMasuk = null;

    public ?string $lngMasuk = null;

    public ?string $latPulang = null;

    public ?string $lngPulang = null;

    public bool $useProfilePhoto = true;

    public $fotoMasuk = null;

    public $fotoPulang = null;

    public array $extraFotoMasuk = [];

    public array $extraFotoPulang = [];

    public int $uploadIteration = 0;

    public ?string $keterangan = null;

    // Context info dari server untuk kombinasi (personnelId, tanggal)
    public string $attendanceType = 'SCHEDULED';

    public bool $needsShiftSelection = false;

    public string $activeJadwalStatus = 'NONE'; // NONE | SHIFT | OFF | FLEXIBLE

    public ?string $activeShiftName = null;

    public ?string $activeShiftStart = null;

    public ?string $activeShiftEnd = null;

    public ?array $existingSummary = null;

    protected bool $isInitialRender = false;

    public function mount(): void
    {
        if (! Auth::user()?->can('absensi-input')) {
            abort(403, 'Anda tidak memiliki akses ke halaman ini.');
        }

        $this->isInitialRender = true;
        $this->tanggal = Carbon::now()->format('Y-m-d');
    }

    #[Computed]
    public function bootstrapConfig(): ?array
    {
        if (! $this->isInitialRender) {
            return null;
        }

        return [
            'personnels' => $this->personnelsData,
            'shifts' => $this->shiftsData,
            'kantors' => $this->kantorsData,
            'toleransiMenit' => $this->toleransiMenit,
        ];
    }

    private function scopedOpdId(): ?int
    {
        $user = Auth::user();
        if (! $user || $user->hasRole('super-admin')) {
            return null;
        }

        return $user->opd()?->id;
    }

    #[Computed]
    public function personnelsData(): array
    {
        $opdId = $this->scopedOpdId();

        return Personnel::query()
            ->with([
                'opd:id,name',
                'kantor:id,name,latitude,longitude,radius_meter',
                'devices' => fn ($q) => $q->orderByDesc('status')->orderByDesc('id'),
            ])
            ->when($opdId, fn ($q) => $q->where('opd_id', $opdId))
            ->orderBy('name')
            ->get()
            ->map(function (Personnel $p) {
                $activeDevice = $p->devices->firstWhere('status', 'active') ?? $p->devices->first();
                $deviceName = $activeDevice
                    ? ($activeDevice->name ?: trim("{$activeDevice->brand} {$activeDevice->model}"))
                    : 'Mobile Personel';

                return [
                    'id' => $p->id,
                    'name' => $p->name,
                    'nik' => $p->nik,
                    'opd_name' => $p->opd?->name ?? '-',
                    'attendance_type' => $p->attendance_type ?? 'SCHEDULED',
                    'kantor_id' => $p->kantor_id,
                    'kantor_name' => $p->kantor?->name,
                    'kantor_lat' => $p->kantor?->latitude !== null ? (string) $p->kantor->latitude : null,
                    'kantor_lng' => $p->kantor?->longitude !== null ? (string) $p->kantor->longitude : null,
                    'kantor_radius' => $p->kantor?->radius_meter !== null ? (int) $p->kantor->radius_meter : 0,
                    'has_foto' => ! empty($p->foto),
                    'foto_url' => $p->foto ? asset('storage/'.$p->foto) : null,
                    'device_name' => $deviceName ?: 'Mobile Personel',
                ];
            })
            ->values()
            ->all();
    }

    #[Computed]
    public function shiftsData(): array
    {
        return Shift::query()
            ->where('type', '!=', 'off')
            ->orderBy('name')
            ->get()
            ->map(fn (Shift $s) => [
                'id' => $s->id,
                'name' => $s->name,
                'keterangan' => $s->keterangan,
                'start_time' => $s->start_time ? Carbon::parse($s->start_time)->format('H:i') : null,
                'end_time' => $s->end_time ? Carbon::parse($s->end_time)->format('H:i') : null,
            ])
            ->values()
            ->all();
    }

    #[Computed]
    public function kantorsData(): array
    {
        $opdId = $this->scopedOpdId();

        return Kantor::query()
            ->where('is_active', true)
            ->when($opdId, fn ($q) => $q->where('opd_id', $opdId))
            ->orderBy('name')
            ->get()
            ->map(fn (Kantor $k) => [
                'id' => $k->id,
                'name' => $k->name,
                'latitude' => (string) $k->latitude,
                'longitude' => (string) $k->longitude,
                'radius_meter' => (int) $k->radius_meter,
            ])
            ->values()
            ->all();
    }

    #[Computed]
    public function toleransiMenit(): int
    {
        return (int) Setting::get('absensi_masuk_toleransi', 30);
    }

    public function selectPersonnel(
        ?int $personnelId,
        ?string $presetLatMasuk = null,
        ?string $presetLngMasuk = null,
        ?string $presetLatPulang = null,
        ?string $presetLngPulang = null
    ): void {
        $this->personnelId = $personnelId;
        $this->resetErrorBag();
        $this->loadTargetContext(
            resetLocation: true,
            presetLatMasuk: $presetLatMasuk,
            presetLngMasuk: $presetLngMasuk,
            presetLatPulang: $presetLatPulang,
            presetLngPulang: $presetLngPulang
        );
    }

    public function updatedTanggal(): void
    {
        $this->resetErrorBag();
        if ($this->personnelId) {
            $this->loadTargetContext(resetLocation: false);
        }
    }

    public function updatedExtraDates(): void
    {
        $this->resetErrorBag();
        $this->refreshShiftRequirement();
    }

    public function addDate(): void
    {
        $this->resetErrorBag();
        $existingDates = collect($this->allTargetDates())->pluck('date')->all();
        $seedDate = ! empty($existingDates) ? end($existingDates) : ($this->tanggal ?: Carbon::now()->format('Y-m-d'));
        $candidate = Carbon::parse($seedDate)->addDay();

        while (in_array($candidate->format('Y-m-d'), $existingDates, true)) {
            $candidate->addDay();
        }

        $this->extraDates[] = $candidate->format('Y-m-d');
        $this->refreshShiftRequirement();
    }

    public function removeExtraDate(int $index): void
    {
        $remainingDates = [];
        $remainingMasuk = [];
        $remainingPulang = [];

        foreach ($this->extraDates as $i => $dateVal) {
            if ($i === $index) {
                continue;
            }
            $remainingDates[] = $dateVal;
            $remainingMasuk[] = $this->extraFotoMasuk[$i] ?? null;
            $remainingPulang[] = $this->extraFotoPulang[$i] ?? null;
        }

        $this->extraDates = $remainingDates;
        $this->extraFotoMasuk = $remainingMasuk;
        $this->extraFotoPulang = $remainingPulang;
        $this->uploadIteration++;
        $this->resetErrorBag();
        $this->refreshShiftRequirement();
        $this->dispatch('absensi-extra-date-removed', index: $index);
    }

    public function removeExtraDatePhotos(int $index): void
    {
        $remainingMasuk = [];
        $remainingPulang = [];
        $maxIndex = max(
            count($this->extraDates),
            empty($this->extraFotoMasuk) ? -1 : max(array_keys($this->extraFotoMasuk)),
            empty($this->extraFotoPulang) ? -1 : max(array_keys($this->extraFotoPulang))
        );

        for ($i = 0; $i <= $maxIndex; $i++) {
            if ($i === $index) {
                continue;
            }
            $newIdx = count($remainingMasuk);
            if (isset($this->extraFotoMasuk[$i])) {
                $remainingMasuk[$newIdx] = $this->extraFotoMasuk[$i];
            }
            if (isset($this->extraFotoPulang[$i])) {
                $remainingPulang[$newIdx] = $this->extraFotoPulang[$i];
            }
        }

        $this->extraFotoMasuk = $remainingMasuk;
        $this->extraFotoPulang = $remainingPulang;
    }

    private function allTargetDates(): array
    {
        $dates = [];
        if ($this->tanggal) {
            try {
                $dates[] = [
                    'date' => Carbon::parse($this->tanggal)->format('Y-m-d'),
                    'extra_index' => null,
                ];
            } catch (\Throwable) {
            }
        }

        foreach ($this->extraDates as $idx => $d) {
            if (! $d) {
                continue;
            }
            try {
                $formatted = Carbon::parse($d)->format('Y-m-d');
            } catch (\Throwable) {
                continue;
            }

            if (! collect($dates)->contains('date', $formatted)) {
                $dates[] = [
                    'date' => $formatted,
                    'extra_index' => $idx,
                ];
            }
        }

        return $dates;
    }

    private function refreshShiftRequirement(): void
    {
        if (! $this->personnelId) {
            return;
        }

        $personnel = Personnel::find($this->personnelId);
        if (! $personnel || ($personnel->attendance_type ?? 'SCHEDULED') === 'FLEXIBLE') {
            $this->needsShiftSelection = false;

            return;
        }

        $targetDates = collect($this->allTargetDates())->pluck('date')->all();
        if (empty($targetDates)) {
            return;
        }

        $workingDates = Jadwal::with('shift')
            ->where('personnel_id', $personnel->id)
            ->whereDate('tanggal', '>=', min($targetDates))
            ->whereDate('tanggal', '<=', max($targetDates))
            ->get()
            ->filter(fn (Jadwal $j) => $j->shift && $j->shift->type !== 'off')
            ->map(fn (Jadwal $j) => Carbon::parse($j->tanggal)->format('Y-m-d'))
            ->unique()
            ->all();

        $this->needsShiftSelection = count(array_diff($targetDates, $workingDates)) > 0;
    }

    public function loadTargetContext(
        bool $resetLocation = false,
        ?string $presetLatMasuk = null,
        ?string $presetLngMasuk = null,
        ?string $presetLatPulang = null,
        ?string $presetLngPulang = null
    ): void {
        if (! $this->personnelId || ! $this->tanggal) {
            $this->needsShiftSelection = false;
            $this->activeJadwalStatus = 'NONE';
            $this->activeShiftName = null;
            $this->activeShiftStart = null;
            $this->activeShiftEnd = null;
            $this->existingSummary = null;
            $this->shiftId = null;

            return;
        }

        $opdId = $this->scopedOpdId();
        $personnel = Personnel::with('kantor')
            ->when($opdId, fn ($q) => $q->where('opd_id', $opdId))
            ->find($this->personnelId);

        if (! $personnel) {
            $this->personnelId = null;

            return;
        }

        $this->attendanceType = $personnel->attendance_type ?? 'SCHEDULED';

        if ($resetLocation) {
            $this->kantorId = $personnel->kantor_id;
            $masukCoords = $this->resolveInitialSessionCoords($personnel->kantor, $presetLatMasuk, $presetLngMasuk);
            $pulangCoords = $this->resolveInitialSessionCoords($personnel->kantor, $presetLatPulang, $presetLngPulang);
            $this->latMasuk = $masukCoords['lat'];
            $this->lngMasuk = $masukCoords['lng'];
            $this->latPulang = $pulangCoords['lat'];
            $this->lngPulang = $pulangCoords['lng'];
        }

        $jadwal = Jadwal::with('shift')
            ->where('personnel_id', $personnel->id)
            ->whereDate('tanggal', $this->tanggal)
            ->first();

        $existing = Absensi::where('personnel_id', $personnel->id)
            ->whereDate('tanggal', $this->tanggal)
            ->first();

        if ($existing) {
            $this->existingSummary = [
                'status' => $existing->status,
                'jam_masuk' => $existing->jam_masuk ? Carbon::parse($existing->jam_masuk)->format('H:i') : null,
                'status_masuk' => $existing->status_masuk,
                'jam_pulang' => $existing->jam_pulang ? Carbon::parse($existing->jam_pulang)->format('H:i') : null,
                'status_pulang' => $existing->status_pulang,
            ];
        } else {
            $this->existingSummary = null;
        }

        $isWorkingJadwal = $jadwal && $jadwal->shift && $jadwal->shift->type !== 'off';

        if ($this->attendanceType === 'FLEXIBLE') {
            $this->needsShiftSelection = false;
            $this->activeJadwalStatus = 'FLEXIBLE';
            $this->shiftId = $isWorkingJadwal ? $jadwal->shift_id : null;
            $this->activeShiftName = $isWorkingJadwal ? $jadwal->shift->name : 'Fleksibel';
            $this->activeShiftStart = $isWorkingJadwal && $jadwal->shift->start_time
                ? Carbon::parse($jadwal->shift->start_time)->format('H:i')
                : null;
            $this->activeShiftEnd = $isWorkingJadwal && $jadwal->shift->end_time
                ? Carbon::parse($jadwal->shift->end_time)->format('H:i')
                : null;
        } elseif ($isWorkingJadwal) {
            $this->needsShiftSelection = false;
            $this->activeJadwalStatus = 'SHIFT';
            $this->shiftId = $jadwal->shift_id;
            $this->activeShiftName = $jadwal->shift->name.($jadwal->shift->keterangan ? " ({$jadwal->shift->keterangan})" : '');
            $this->activeShiftStart = $jadwal->shift->start_time ? Carbon::parse($jadwal->shift->start_time)->format('H:i') : null;
            $this->activeShiftEnd = $jadwal->shift->end_time ? Carbon::parse($jadwal->shift->end_time)->format('H:i') : null;
        } else {
            // SCHEDULED tanpa jadwal atau jadwal OFF/LIBUR -> blokir sampai admin pilih shift
            $this->needsShiftSelection = true;
            $this->activeJadwalStatus = ($jadwal && $jadwal->shift && $jadwal->shift->type === 'off') ? 'OFF' : 'NONE';
            $this->shiftId = null;
            $this->activeShiftName = $jadwal?->shift?->name;
            $this->activeShiftStart = null;
            $this->activeShiftEnd = null;
        }

        // Smart default sesi & jam berdasarkan data absensi eksisting atau shift
        if ($existing && $existing->jam_masuk && ! $existing->jam_pulang) {
            $this->sesi = 'pulang';
        } elseif ($existing && ! $existing->jam_masuk && $existing->jam_pulang) {
            $this->sesi = 'masuk';
        } else {
            $this->sesi = 'keduanya';
        }

        if ($existing && $existing->jam_masuk) {
            $this->jamMasuk = Carbon::parse($existing->jam_masuk)->format('H:i');
            $this->statusMasuk = in_array($existing->status_masuk, ['HADIR', 'TELAT']) ? $existing->status_masuk : 'HADIR';
        } elseif ($this->activeShiftStart) {
            $this->jamMasuk = $this->activeShiftStart;
            $this->statusMasuk = 'HADIR';
        } else {
            $this->jamMasuk = '08:00';
            $this->statusMasuk = 'HADIR';
        }

        if ($existing && $existing->jam_pulang) {
            $this->jamPulang = Carbon::parse($existing->jam_pulang)->format('H:i');
            $this->statusPulang = in_array($existing->status_pulang, ['HADIR', 'PC']) ? $existing->status_pulang : 'HADIR';
        } elseif ($this->activeShiftEnd) {
            $this->jamPulang = $this->activeShiftEnd;
            $this->statusPulang = 'HADIR';
        } else {
            $this->jamPulang = '16:00';
            $this->statusPulang = 'HADIR';
        }

        $this->refreshShiftRequirement();

        $this->dispatch('absensi-context-updated', [
            'sesi' => $this->sesi,
            'shiftId' => $this->shiftId,
            'jamMasuk' => $this->jamMasuk,
            'jamPulang' => $this->jamPulang,
            'statusMasuk' => $this->statusMasuk,
            'statusPulang' => $this->statusPulang,
            'kantorId' => $this->kantorId,
            'latMasuk' => $this->latMasuk,
            'lngMasuk' => $this->lngMasuk,
            'latPulang' => $this->latPulang,
            'lngPulang' => $this->lngPulang,
        ]);
    }

    private function resolveInitialSessionCoords(?Kantor $kantor, ?string $presetLat, ?string $presetLng): array
    {
        if (is_numeric($presetLat) && is_numeric($presetLng)) {
            return ['lat' => (string) $presetLat, 'lng' => (string) $presetLng];
        }

        if ($kantor?->latitude !== null && $kantor?->longitude !== null) {
            return $this->randomPointWithinRadius(
                $kantor->latitude,
                $kantor->longitude,
                $kantor->radius_meter
            );
        }

        return ['lat' => null, 'lng' => null];
    }

    private function resolveSessionCoordinates(?Kantor $kantor, ?string $latInput, ?string $lngInput): array
    {
        $lat = ($latInput !== null && $latInput !== '')
            ? (float) $latInput
            : ($kantor?->latitude !== null ? (float) $kantor->latitude : null);

        $lng = ($lngInput !== null && $lngInput !== '')
            ? (float) $lngInput
            : ($kantor?->longitude !== null ? (float) $kantor->longitude : null);

        $isWithinRadius = null;
        $jarakMeter = null;
        if ($kantor && $lat !== null && $lng !== null) {
            $jarak = $kantor->hitungJarak($lat, $lng);
            $jarakMeter = (int) round($jarak);
            $isWithinRadius = $jarak <= $kantor->radius_meter;
        }

        return [
            'lat' => $lat,
            'lng' => $lng,
            'jarak_meter' => $jarakMeter,
            'is_within_radius' => $isWithinRadius,
        ];
    }

    /**
     * Generate a random coordinate between 1 and 15 meters from the office center.
     */
    private function randomPointWithinRadius(float|string|null $centerLat, float|string|null $centerLng, int|float|null $radiusMeter): array
    {
        if ($centerLat === null || $centerLat === '' || $centerLng === null || $centerLng === '') {
            return ['lat' => null, 'lng' => null];
        }

        $latNum = (float) $centerLat;
        $lngNum = (float) $centerLng;
        $radius = max(0.0, (float) ($radiusMeter ?? 0));
        $maxDist = $radius > 0 ? min(15.0, $radius) : 15.0;
        $minDist = min(1.0, $maxDist);
        $unitRand = mt_rand() / mt_getrandmax();
        $angleRand = mt_rand() / mt_getrandmax();
        $distance = $minDist + ($maxDist - $minDist) * sqrt($unitRand);
        $angle = $angleRand * 2 * M_PI;
        $earthRadius = 6371000.0;

        $dLat = (($distance * cos($angle)) / $earthRadius) * (180 / M_PI);
        $cosLat = max(0.01, cos(deg2rad($latNum)));
        $dLng = (($distance * sin($angle)) / ($earthRadius * $cosLat)) * (180 / M_PI);

        return [
            'lat' => number_format($latNum + $dLat, 8, '.', ''),
            'lng' => number_format($lngNum + $dLng, 8, '.', ''),
        ];
    }

    public function updatedFotoMasuk(): void
    {
        if ($this->fotoMasuk) {
            $this->validateOnly('fotoMasuk', [
                'fotoMasuk' => ['image', 'mimes:jpeg,jpg,png,webp', 'max:512'],
            ], [
                'fotoMasuk.image' => 'File foto masuk harus berupa gambar.',
                'fotoMasuk.mimes' => 'Format foto masuk harus JPEG, JPG, PNG, atau WebP.',
                'fotoMasuk.max' => 'Ukuran foto masuk terkompresi terlalu besar (maks. 512KB).',
            ]);
        }
    }

    public function updatedFotoPulang(): void
    {
        if ($this->fotoPulang) {
            $this->validateOnly('fotoPulang', [
                'fotoPulang' => ['image', 'mimes:jpeg,jpg,png,webp', 'max:512'],
            ], [
                'fotoPulang.image' => 'File foto pulang harus berupa gambar.',
                'fotoPulang.mimes' => 'Format foto pulang harus JPEG, JPG, PNG, atau WebP.',
                'fotoPulang.max' => 'Ukuran foto pulang terkompresi terlalu besar (maks. 512KB).',
            ]);
        }
    }

    public function updatedExtraFotoMasuk($value, $key): void
    {
        if ($value) {
            $this->validateOnly("extraFotoMasuk.{$key}", [
                "extraFotoMasuk.{$key}" => ['image', 'mimes:jpeg,jpg,png,webp', 'max:512'],
            ], [
                "extraFotoMasuk.{$key}.image" => 'File foto masuk harus berupa gambar.',
                "extraFotoMasuk.{$key}.mimes" => 'Format foto masuk harus JPEG, JPG, PNG, atau WebP.',
                "extraFotoMasuk.{$key}.max" => 'Ukuran foto masuk terkompresi terlalu besar (maks. 512KB).',
            ]);
        }
    }

    public function updatedExtraFotoPulang($value, $key): void
    {
        if ($value) {
            $this->validateOnly("extraFotoPulang.{$key}", [
                "extraFotoPulang.{$key}" => ['image', 'mimes:jpeg,jpg,png,webp', 'max:512'],
            ], [
                "extraFotoPulang.{$key}.image" => 'File foto pulang harus berupa gambar.',
                "extraFotoPulang.{$key}.mimes" => 'Format foto pulang harus JPEG, JPG, PNG, atau WebP.',
                "extraFotoPulang.{$key}.max" => 'Ukuran foto pulang terkompresi terlalu besar (maks. 512KB).',
            ]);
        }
    }

    public function removeFoto(string $type, ?int $extraIndex = null): void
    {
        if ($extraIndex === null) {
            if ($type === 'masuk') {
                $this->fotoMasuk = null;
            } elseif ($type === 'pulang') {
                $this->fotoPulang = null;
            }
        } else {
            if ($type === 'masuk') {
                unset($this->extraFotoMasuk[$extraIndex]);
            } elseif ($type === 'pulang') {
                unset($this->extraFotoPulang[$extraIndex]);
            }
        }
        $this->uploadIteration++;
    }

    public function clearUploadedPhotos(): void
    {
        $this->fotoMasuk = null;
        $this->fotoPulang = null;
        $this->extraFotoMasuk = [];
        $this->extraFotoPulang = [];
        $this->uploadIteration++;
    }

    public function resetForm(): void
    {
        $this->personnelId = null;
        $this->tanggal = Carbon::now()->format('Y-m-d');
        $this->extraDates = [];
        $this->shiftId = null;
        $this->sesi = 'keduanya';
        $this->jamMasuk = '08:00';
        $this->jamPulang = '16:00';
        $this->statusMasuk = 'HADIR';
        $this->statusPulang = 'HADIR';
        $this->kantorId = null;
        $this->latMasuk = null;
        $this->lngMasuk = null;
        $this->latPulang = null;
        $this->lngPulang = null;
        $this->useProfilePhoto = true;
        $this->fotoMasuk = null;
        $this->fotoPulang = null;
        $this->extraFotoMasuk = [];
        $this->extraFotoPulang = [];
        $this->keterangan = null;
        $this->attendanceType = 'SCHEDULED';
        $this->needsShiftSelection = false;
        $this->activeJadwalStatus = 'NONE';
        $this->activeShiftName = null;
        $this->activeShiftStart = null;
        $this->activeShiftEnd = null;
        $this->existingSummary = null;
        $this->uploadIteration++;
        $this->resetValidation();
        $this->resetErrorBag();
        $this->dispatch('absensi-input-reset');
    }

    public function save(): void
    {
        if (! Auth::user()?->can('absensi-input')) {
            abort(403, 'Anda tidak memiliki akses untuk melakukan aksi ini.');
        }

        $rules = [
            'personnelId' => ['required', 'integer', 'exists:personnels,id'],
            'tanggal' => ['required', 'date'],
            'extraDates' => ['array'],
            'extraDates.*' => ['required', 'date'],
            'sesi' => ['required', 'in:masuk,pulang,keduanya'],
            'kantorId' => ['nullable', 'integer', 'exists:kantors,id'],
            'latMasuk' => ['nullable', 'numeric', 'between:-90,90'],
            'lngMasuk' => ['nullable', 'numeric', 'between:-180,180'],
            'latPulang' => ['nullable', 'numeric', 'between:-90,90'],
            'lngPulang' => ['nullable', 'numeric', 'between:-180,180'],
            'keterangan' => ['nullable', 'string', 'max:500'],
        ];

        if (in_array($this->sesi, ['masuk', 'keduanya'])) {
            $rules['jamMasuk'] = ['required', 'regex:/^\d{2}:\d{2}(:\d{2})?$/'];
            $rules['statusMasuk'] = ['required', 'in:HADIR,TELAT'];
            $rules['fotoMasuk'] = ['nullable', 'image', 'mimes:jpeg,jpg,png,webp', 'max:512'];
            $rules['extraFotoMasuk.*'] = ['nullable', 'image', 'mimes:jpeg,jpg,png,webp', 'max:512'];
        }

        if (in_array($this->sesi, ['pulang', 'keduanya'])) {
            $rules['jamPulang'] = ['required', 'regex:/^\d{2}:\d{2}(:\d{2})?$/'];
            $rules['statusPulang'] = ['required', 'in:HADIR,PC'];
            $rules['fotoPulang'] = ['nullable', 'image', 'mimes:jpeg,jpg,png,webp', 'max:512'];
            $rules['extraFotoPulang.*'] = ['nullable', 'image', 'mimes:jpeg,jpg,png,webp', 'max:512'];
        }

        $this->validate($rules, [
            'personnelId.required' => 'Personel wajib dipilih.',
            'tanggal.required' => 'Tanggal absensi wajib diisi.',
            'extraDates.*.required' => 'Tanggal tambahan wajib diisi.',
            'extraDates.*.date' => 'Format tanggal tambahan tidak valid.',
            'sesi.required' => 'Sesi absensi wajib dipilih.',
            'jamMasuk.required' => 'Jam masuk wajib diisi.',
            'jamMasuk.regex' => 'Format jam masuk tidak valid.',
            'jamPulang.required' => 'Jam pulang wajib diisi.',
            'jamPulang.regex' => 'Format jam pulang tidak valid.',
        ]);

        $personnel = Personnel::with(['kantor', 'devices'])->findOrFail($this->personnelId);

        $opdId = $this->scopedOpdId();
        if ($opdId && $personnel->opd_id !== $opdId) {
            throw ValidationException::withMessages([
                'personnelId' => 'Anda tidak memiliki akses untuk menginput absensi personel dari OPD lain.',
            ]);
        }

        $targetSlots = $this->allTargetDates();
        $isFlexible = ($personnel->attendance_type ?? 'SCHEDULED') === 'FLEXIBLE';

        // Validasi terlebih dahulu ketersediaan shift untuk seluruh tanggal yang akan disimpan
        $selectedShift = null;
        if (! $isFlexible && $this->shiftId) {
            $selectedShift = Shift::where('id', $this->shiftId)
                ->where('type', '!=', 'off')
                ->first();
        }

        $resolvedPlan = [];
        foreach ($targetSlots as $slot) {
            $targetDate = $slot['date'];
            $jadwal = Jadwal::with('shift')
                ->where('personnel_id', $personnel->id)
                ->whereDate('tanggal', $targetDate)
                ->first();

            $shift = ($jadwal && $jadwal->shift && $jadwal->shift->type !== 'off') ? $jadwal->shift : null;

            if (! $isFlexible && ! $shift) {
                if (! $this->shiftId) {
                    $this->needsShiftSelection = true;
                    $formatted = Carbon::parse($targetDate)->translatedFormat('d F Y');
                    throw ValidationException::withMessages([
                        'shiftId' => "Personel tidak memiliki jadwal shift aktif pada tanggal {$formatted}. Silakan pilih shift terlebih dahulu.",
                    ]);
                }
                if (! $selectedShift) {
                    throw ValidationException::withMessages([
                        'shiftId' => 'Shift yang dipilih tidak valid atau merupakan shift libur.',
                    ]);
                }
            }

            $resolvedPlan[] = [
                'date' => $targetDate,
                'extra_index' => $slot['extra_index'],
                'jadwal' => $jadwal,
                'needs_manual_jadwal' => ! $isFlexible && ! $shift,
            ];
        }

        // Resolusi Lokasi Kantor & Koordinat
        $kantor = $this->kantorId
            ? Kantor::when($opdId, fn ($q) => $q->where('opd_id', $opdId))->find($this->kantorId)
            : $personnel->kantor;

        $primaryMasukCoords = $this->resolveSessionCoordinates($kantor, $this->latMasuk, $this->lngMasuk);
        $primaryPulangCoords = $this->resolveSessionCoordinates($kantor, $this->latPulang, $this->lngPulang);

        // Resolusi Device Terdaftar Personel (sama persis seperti real mobile upload)
        $registeredDevice = Device::where('personnel_id', $personnel->id)
            ->where('status', 'active')
            ->latest()
            ->first()
            ?? Device::where('personnel_id', $personnel->id)->latest()->first();

        $platform = 'android';
        $deviceName = $registeredDevice
            ? ($registeredDevice->name ?: trim("{$registeredDevice->brand} {$registeredDevice->model}"))
            : 'Mobile Personel';
        if (empty($deviceName)) {
            $deviceName = 'Mobile Personel';
        }
        $uniqueDeviceId = $registeredDevice
            ? (string) $registeredDevice->id
            : ('personnel-'.$personnel->id);

        DB::transaction(function () use (
            $personnel,
            $resolvedPlan,
            $selectedShift,
            $kantor,
            $primaryMasukCoords,
            $primaryPulangCoords,
            $platform,
            $deviceName,
            $uniqueDeviceId
        ) {
            foreach ($resolvedPlan as $item) {
                $targetDate = $item['date'];
                $extraIdx = $item['extra_index'];
                $jadwal = $item['jadwal'];

                if ($item['needs_manual_jadwal'] && $selectedShift) {
                    $jadwal = Jadwal::updateOrCreate(
                        ['personnel_id' => $personnel->id, 'tanggal' => $targetDate],
                        [
                            'shift_id' => $selectedShift->id,
                            'status' => 'SHIFT',
                            'is_manual' => true,
                        ]
                    );
                }

                if ($extraIdx === null) {
                    $masukCoords = $primaryMasukCoords;
                    $pulangCoords = $primaryPulangCoords;
                    $rawFotoMasuk = $this->fotoMasuk;
                    $rawFotoPulang = $this->fotoPulang;
                } else {
                    if ($kantor && $kantor->latitude !== null && $kantor->longitude !== null) {
                        $randMasuk = $this->randomPointWithinRadius($kantor->latitude, $kantor->longitude, $kantor->radius_meter);
                        $randPulang = $this->randomPointWithinRadius($kantor->latitude, $kantor->longitude, $kantor->radius_meter);
                        $masukCoords = $this->resolveSessionCoordinates($kantor, $randMasuk['lat'], $randMasuk['lng']);
                        $pulangCoords = $this->resolveSessionCoordinates($kantor, $randPulang['lat'], $randPulang['lng']);
                    } else {
                        $masukCoords = $primaryMasukCoords;
                        $pulangCoords = $primaryPulangCoords;
                    }
                    $rawFotoMasuk = $this->extraFotoMasuk[$extraIdx] ?? null;
                    $rawFotoPulang = $this->extraFotoPulang[$extraIdx] ?? null;
                }

                $absensi = Absensi::where('personnel_id', $personnel->id)
                    ->whereDate('tanggal', $targetDate)
                    ->first();

                if (! $absensi) {
                    $absensi = new Absensi([
                        'personnel_id' => $personnel->id,
                        'tanggal' => $targetDate,
                    ]);
                }

                $absensi->jadwal_id = $jadwal?->id;
                $absensi->status = 'HADIR';
                $absensi->is_location_anomaly = false;
                $absensi->anomaly_reason = null;

                if ($this->keterangan !== null && $this->keterangan !== '') {
                    $absensi->keterangan = $this->keterangan;
                }

                $isExtraDate = $extraIdx !== null;

                if (in_array($this->sesi, ['masuk', 'keduanya'])) {
                    $formattedMasuk = $this->resolveSessionTime($this->jamMasuk, $isExtraDate);
                    $fotoMasukPath = $this->resolveAndStorePhoto($rawFotoMasuk, $personnel, $targetDate, 'in');

                    $absensi->kantor_id = $kantor?->id;
                    $absensi->jam_masuk = $formattedMasuk;
                    $absensi->status_masuk = $this->statusMasuk;
                    if ($fotoMasukPath !== null) {
                        $absensi->foto_masuk = $fotoMasukPath;
                    }
                    $absensi->lat_masuk = $masukCoords['lat'];
                    $absensi->lng_masuk = $masukCoords['lng'];
                    $absensi->is_within_radius = $masukCoords['is_within_radius'];
                    $absensi->jarak_meter = $masukCoords['jarak_meter'];
                    $absensi->platform_masuk = $platform;
                    $absensi->device_name_masuk = $deviceName;
                    $absensi->unique_device_id_masuk = $uniqueDeviceId;

                    // Bersihkan placeholder status_pulang jika sebelumnya hanya placeholder ALPA/LIBUR/OFF tanpa jam pulang
                    if ($this->sesi === 'masuk' && empty($absensi->jam_pulang) && in_array($absensi->status_pulang, ['ALPA', 'LIBUR', 'OFF'])) {
                        $absensi->status_pulang = null;
                    }
                }

                if (in_array($this->sesi, ['pulang', 'keduanya'])) {
                    $formattedPulang = $this->resolveSessionTime($this->jamPulang, $isExtraDate);
                    $fotoPulangPath = $this->resolveAndStorePhoto($rawFotoPulang, $personnel, $targetDate, 'out');

                    // Jika langsung pulang tanpa jam_masuk (direct check-out), tandai status_masuk ALPA seperti mobile
                    if ($this->sesi === 'pulang' && empty($absensi->jam_masuk) && (empty($absensi->status_masuk) || in_array($absensi->status_masuk, ['LIBUR', 'OFF']))) {
                        $absensi->status_masuk = 'ALPA';
                    }

                    $absensi->kantor_id_pulang = $kantor?->id;
                    $absensi->jam_pulang = $formattedPulang;
                    $absensi->status_pulang = $this->statusPulang;
                    if ($fotoPulangPath !== null) {
                        $absensi->foto_pulang = $fotoPulangPath;
                    }
                    $absensi->lat_pulang = $pulangCoords['lat'];
                    $absensi->lng_pulang = $pulangCoords['lng'];
                    $absensi->is_within_radius_pulang = $pulangCoords['is_within_radius'];
                    $absensi->jarak_meter_pulang = $pulangCoords['jarak_meter'];
                    $absensi->platform_pulang = $platform;
                    $absensi->device_name_pulang = $deviceName;
                    $absensi->unique_device_id_pulang = $uniqueDeviceId;
                }

                $absensi->save();
            }
        });

        $savedName = $personnel->name;
        $savedCount = count($resolvedPlan);
        $savedDate = Carbon::parse($resolvedPlan[0]['date'])->translatedFormat('d F Y');

        $this->resetForm();

        $toastMsg = $savedCount > 1
            ? "Absensi {$savedName} untuk {$savedCount} tanggal berhasil disimpan."
            : "Absensi {$savedName} tanggal {$savedDate} berhasil disimpan.";

        $this->dispatch('toast', type: 'success', message: $toastMsg);
    }

    private function resolveSessionTime(string $baseTime, bool $randomizeOffset): string
    {
        $parsed = Carbon::parse($baseTime);
        if ($randomizeOffset) {
            $parsed->addMinutes(random_int(1, 5));
        }

        return $parsed->format('H:i:s');
    }

    private function resolveAndStorePhoto($uploadedFile, Personnel $personnel, string $targetDate, string $prefix): ?string
    {
        $folderPath = 'absensi/'.$targetDate;
        $baseName = $prefix.'_'.$personnel->id.'_'.time().'_'.Str::random(8);

        if (! $this->useProfilePhoto && ($uploadedFile instanceof UploadedFile || (is_object($uploadedFile) && method_exists($uploadedFile, 'storeAs')))) {
            $ext = strtolower($uploadedFile->getClientOriginalExtension() ?: 'webp');
            $stored = $uploadedFile->storeAs($folderPath, "{$baseName}.{$ext}", 'public');

            return $stored ?: null;
        }

        if ($this->useProfilePhoto && ! empty($personnel->foto) && Storage::disk('public')->exists($personnel->foto)) {
            $rawBytes = Storage::disk('public')->get($personnel->foto);
            if (! $rawBytes) {
                return null;
            }

            $gdImg = @imagecreatefromstring($rawBytes);
            if ($gdImg) {
                ob_start();
                imagejpeg($gdImg, null, 80);
                $cleanJpeg = ob_get_clean();
                imagedestroy($gdImg);

                if ($cleanJpeg) {
                    $fileName = "{$folderPath}/{$baseName}.jpg";
                    Storage::disk('public')->put($fileName, $cleanJpeg);

                    return $fileName;
                }
            }

            $origExt = strtolower(pathinfo($personnel->foto, PATHINFO_EXTENSION) ?: 'jpg');
            $fileName = "{$folderPath}/{$baseName}.{$origExt}";
            Storage::disk('public')->put($fileName, $rawBytes);

            return $fileName;
        }

        return null;
    }
};
