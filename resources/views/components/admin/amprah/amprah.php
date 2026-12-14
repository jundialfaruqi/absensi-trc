<?php

use App\Models\Amprah;
use App\Models\Opd;
use App\Services\AmprahService;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

new #[Title('Ampra')] #[Layout('layouts::admin.app')] class extends Component
{
    use WithPagination;

    public int $perPage = 10;

    public string $search = '';

    public string $filterOpd = '';

    // Modal state
    public bool $showCreateModal = false;

    public bool $showDetailModal = false;

    public bool $showDeleteModal = false;

    // Create form state
    public string $judul = '';

    public string $kegiatan = '';

    public string $subKegiatan = '';

    public string $noRekeningBelanja = '';

    public string $acara = '';

    public string $startMonth = '';

    public string $endMonth = '';

    public string $selectedOpdId = '';

    public $hargaSatuan = 500000;

    public $pajakPersen = 5;

    public $minPersenKehadiran = 50;

    public string $cutoffDate = '';

    // Detail & Delete state
    public ?int $detailAmprahId = null;

    public ?int $deleteId = null;

    public string $deleteJudul = '';

    public function mount(): void
    {
        $this->resetCreateForm();
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingFilterOpd(): void
    {
        $this->resetPage();
    }

    public function updatingPerPage(): void
    {
        $this->resetPage();
    }

    protected function isSuperAdminOrDev(): bool
    {
        return Auth::user()?->hasAnyRole(['super-admin', 'dev']) ?? false;
    }

    protected function canEditMinPersenKehadiran(): bool
    {
        return Auth::user()?->can('ampra-persen-min-kehadiran-edit') ?? false;
    }

    protected function resetCreateForm(): void
    {
        $now = Carbon::now();
        $this->judul = 'AMPRA HONORARIUM NARASUMBER';
        $this->kegiatan = '';
        $this->subKegiatan = '';
        $this->noRekeningBelanja = '';
        $this->acara = '';
        $this->startMonth = $now->copy()->startOfMonth()->format('Y-m');
        $this->endMonth = $now->format('Y-m');
        $this->selectedOpdId = $this->isSuperAdminOrDev()
            ? ''
            : (string) (Auth::user()?->opd()?->id ?? '');
        $this->hargaSatuan = 500000;
        $this->pajakPersen = 5;
        $this->minPersenKehadiran = 50;
        $this->cutoffDate = $now->format('Y-m-d');
        $this->resetValidation();
    }

    #[Computed]
    public function opds()
    {
        return Opd::orderBy('name')->get();
    }

    #[Computed]
    public function metadataPresets(): array
    {
        $user = Auth::user();
        $isSuperAdmin = $this->isSuperAdminOrDev();
        $userOpdId = $user?->opd()?->id;

        $baseQuery = Amprah::query()
            ->when(! $isSuperAdmin, function ($q) use ($userOpdId) {
                if ($userOpdId) {
                    $q->where('opd_id', $userOpdId);
                } else {
                    $q->whereRaw('1 = 0');
                }
            });

        $fields = [
            'kegiatan' => 'kegiatan',
            'subKegiatan' => 'sub_kegiatan',
            'noRekeningBelanja' => 'no_rekening_belanja',
            'acara' => 'acara',
        ];

        $presets = [];
        foreach ($fields as $prop => $column) {
            $presets[$prop] = (clone $baseQuery)
                ->whereNotNull($column)
                ->where($column, '!=', '')
                ->orderByDesc('id')
                ->limit(50)
                ->pluck($column)
                ->unique()
                ->values()
                ->all();
        }

        return $presets;
    }

    #[Computed]
    public function amprahs()
    {
        $user = Auth::user();
        $isSuperAdmin = $this->isSuperAdminOrDev();
        $userOpdId = $user?->opd()?->id;

        return Amprah::query()
            ->with(['opd', 'creator'])
            ->when(! $isSuperAdmin, function ($q) use ($userOpdId) {
                if ($userOpdId) {
                    $q->where('opd_id', $userOpdId);
                } else {
                    $q->whereRaw('1 = 0');
                }
            })
            ->when($isSuperAdmin && $this->filterOpd !== '', function ($q) {
                if ($this->filterOpd === 'all_opd') {
                    $q->whereNull('opd_id');
                } else {
                    $q->where('opd_id', (int) $this->filterOpd);
                }
            })
            ->when(trim($this->search) !== '', function ($q) {
                $term = '%'.trim($this->search).'%';
                $q->where(function ($sub) use ($term) {
                    $sub->where('judul', 'like', $term)
                        ->orWhereHas('opd', fn ($oq) => $oq->where('name', 'like', $term)->orWhere('singkatan', 'like', $term));
                });
            })
            ->latest()
            ->paginate($this->perPage);
    }

    #[Computed]
    public function detailAmprah(): ?Amprah
    {
        if (! $this->detailAmprahId) {
            return null;
        }

        $amprah = Amprah::with(['items', 'opd', 'creator'])->find($this->detailAmprahId);
        if (! $amprah) {
            return null;
        }

        if (! $this->canAccessAmprah($amprah)) {
            return null;
        }

        return $amprah;
    }

    protected function canAccessAmprah(Amprah $amprah): bool
    {
        if ($this->isSuperAdminOrDev()) {
            return true;
        }

        $userOpdId = Auth::user()?->opd()?->id;

        return $userOpdId && (int) $amprah->opd_id === (int) $userOpdId;
    }

    public function openCreateModal(): void
    {
        $this->resetCreateForm();
        $this->showCreateModal = true;
    }

    public function generateAndSave(AmprahService $amprahService): void
    {
        $canEditMinPersen = $this->canEditMinPersenKehadiran();

        $rules = [
            'judul' => 'nullable|string|max:150',
            'kegiatan' => 'nullable|string|max:500',
            'subKegiatan' => 'nullable|string|max:500',
            'noRekeningBelanja' => 'nullable|string|max:500',
            'acara' => 'nullable|string|max:500',
            'startMonth' => 'required|date_format:Y-m',
            'endMonth' => 'required|date_format:Y-m|after_or_equal:startMonth',
            'hargaSatuan' => 'required|numeric|min:0',
            'pajakPersen' => 'required|numeric|min:0|max:100',
        ];

        $messages = [
            'startMonth.required' => 'Bulan awal wajib dipilih.',
            'endMonth.required' => 'Bulan akhir wajib dipilih.',
            'endMonth.after_or_equal' => 'Bulan akhir tidak boleh lebih kecil dari bulan awal.',
            'hargaSatuan.required' => 'Harga satuan wajib diisi.',
            'hargaSatuan.min' => 'Harga satuan minimal 0.',
            'pajakPersen.required' => 'Persentase pajak wajib diisi.',
            'pajakPersen.min' => 'Pajak minimal 0%.',
            'pajakPersen.max' => 'Pajak maksimal 100%.',
        ];

        if ($canEditMinPersen) {
            $rules['minPersenKehadiran'] = 'required|numeric|min:0|max:100';
            $rules['cutoffDate'] = 'required|date';
            $messages['minPersenKehadiran.required'] = 'Persentase minimal kehadiran wajib diisi.';
            $messages['minPersenKehadiran.numeric'] = 'Persentase minimal kehadiran harus berupa angka.';
            $messages['minPersenKehadiran.min'] = 'Persentase minimal kehadiran minimal 0%.';
            $messages['minPersenKehadiran.max'] = 'Persentase minimal kehadiran maksimal 100%.';
            $messages['cutoffDate.required'] = 'Tanggal cut-off wajib diisi.';
            $messages['cutoffDate.date'] = 'Format tanggal cut-off tidak valid.';
        }

        $validated = $this->validate($rules, $messages);

        $minPersen = $canEditMinPersen
            ? (float) $validated['minPersenKehadiran']
            : 50.0;
        $cutoffDate = $canEditMinPersen
            ? Carbon::parse($validated['cutoffDate'])->format('Y-m-d')
            : Carbon::today()->format('Y-m-d');

        $opdId = $this->isSuperAdminOrDev()
            ? ($this->selectedOpdId !== '' ? (int) $this->selectedOpdId : null)
            : Auth::user()?->opd()?->id;

        if (! $this->isSuperAdminOrDev() && ! $opdId) {
            $this->addError('selectedOpdId', 'Akun Anda tidak terhubung dengan OPD.');

            return;
        }

        $amprah = $amprahService->generate(
            startMonthYm: $validated['startMonth'],
            endMonthYm: $validated['endMonth'],
            opdId: $opdId,
            hargaSatuan: (float) $validated['hargaSatuan'],
            pajakPersen: (float) $validated['pajakPersen'],
            createdByUserId: Auth::id(),
            judul: $validated['judul'] ?? null,
            kegiatan: $validated['kegiatan'] ?? null,
            subKegiatan: $validated['subKegiatan'] ?? null,
            noRekeningBelanja: $validated['noRekeningBelanja'] ?? null,
            acara: $validated['acara'] ?? null,
            minPersenKehadiran: $minPersen,
            cutoffDate: $cutoffDate
        );

        $this->showCreateModal = false;
        $this->resetPage();
        unset($this->amprahs, $this->metadataPresets);

        $this->dispatch('toast', type: 'success', title: 'Berhasil', message: 'Data ampra berhasil dibuat dan file Excel sedang diunduh.');
        $this->dispatch('amprah-generated', url: route('amprah.export-excel', $amprah));
    }

    public function openDetailModal(int $id): void
    {
        $amprah = Amprah::findOrFail($id);
        if (! $this->canAccessAmprah($amprah)) {
            abort(403);
        }

        $this->detailAmprahId = $id;
        unset($this->detailAmprah);
        $this->showDetailModal = true;
    }

    public function confirmDelete(int $id): void
    {
        $amprah = Amprah::findOrFail($id);
        if (! $this->canAccessAmprah($amprah)) {
            abort(403);
        }

        $this->deleteId = $amprah->id;
        $this->deleteJudul = $amprah->judul;
        $this->showDeleteModal = true;
    }

    public function deleteAmprah(): void
    {
        if (! $this->deleteId) {
            return;
        }

        $amprah = Amprah::findOrFail($this->deleteId);
        if (! $this->canAccessAmprah($amprah)) {
            abort(403);
        }

        $amprah->delete();

        $this->showDeleteModal = false;
        $this->deleteId = null;
        $this->deleteJudul = '';
        unset($this->amprahs, $this->metadataPresets);

        $this->dispatch('toast', type: 'success', title: 'Terhapus', message: 'Data ampra berhasil dihapus.');
    }
};
