<div x-data
    x-on:amprah-generated.window="
        const link = document.createElement('a');
        link.href = $event.detail.url;
        link.download = '';
        document.body.appendChild(link);
        link.click();
        link.remove();
    ">
    <style>
        .cally {
            font-size: 0.75rem;
            color: var(--color-base-content);
        }

        .cally::part(container) {
            user-select: none;
            padding: 0.75rem 1rem;
        }

        .cally::part(header) {
            direction: ltr;
        }

        .cally::part(button) {
            color: var(--color-base-content);
            background: var(--color-base-200);
            border: 1px solid var(--color-base-300);
            border-radius: var(--radius-field, 0.5rem);
            padding: 0.4rem;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }

        .cally::part(button):hover {
            background: var(--color-base-300);
        }

        .cally calendar-month {
            width: 100%;
            color: var(--color-base-content);
        }

        .cally calendar-month::part(th) {
            block-size: auto;
            font-weight: 500;
        }

        .cally calendar-month::part(head) {
            opacity: 0.65;
            font-size: 0.7rem;
            color: var(--color-base-content);
        }

        .cally calendar-month::part(day) {
            border-radius: var(--radius-field, 0.5rem);
            font-size: 0.75rem;
            color: var(--color-base-content);
        }

        .cally calendar-month::part(day):focus {
            outline: none;
        }

        .cally calendar-month::part(day):hover {
            background: var(--color-base-200);
        }

        .cally calendar-month::part(today) {
            background: transparent;
            border: none;
            color: var(--color-base-content);
            font-weight: 600;
            text-decoration: underline;
            text-underline-offset: 3px;
        }

        .cally calendar-month::part(selected) {
            color: var(--color-primary-content);
            background: var(--color-primary);
            border-radius: var(--radius-field, 0.5rem);
            text-decoration: none;
        }

        .cally calendar-month::part(range-inner) {
            border-radius: 0;
            background: color-mix(in oklab, var(--color-primary) 15%, transparent);
            color: var(--color-base-content);
        }

        .cally calendar-month::part(range-start) {
            border-start-end-radius: 0;
            border-end-end-radius: 0;
        }

        .cally calendar-month::part(range-end) {
            border-start-start-radius: 0;
            border-end-start-radius: 0;
        }

        .cally calendar-month::part(range-start range-end) {
            border-radius: var(--radius-field, 0.5rem);
        }

        .amprah-modal-backdrop {
            padding: 1.5rem 1rem;
        }

        .amprah-modal-box {
            max-height: calc(100vh - 4rem);
            overflow-y: auto;
        }
    </style>

    {{-- ─── Page Header ───────────────────────────────────────────────────── --}}
    <div class="flex flex-col md:flex-row md:items-center justify-between mb-6">
        <div>
            <h1 class="text-xl font-black uppercase">Amprah</h1>
            <p class="text-sm text-base-content/60 mt-1">Perhitungan &amp; Generate Data Amprah Kehadiran Personil</p>
        </div>
        <div class="text-sm breadcrumbs text-base-content/60 hidden md:block">
            <ul>
                <li><a href="{{ route('dashboard') }}">{{ config('app.name') }}</a></li>
                <li>Overview</li>
                @can('lihat-dokumentasi-konsumsi')
                    <li><a href="{{ route('dokumentasi-konsumsi') }}" wire:navigate>Dokumentasi Konsumsi</a></li>
                @endcan
                <li><span class="text-base-content font-bold">Amprah</span></li>
            </ul>
        </div>
    </div>

    {{-- ─── Tab Navigation Menu ─────────────────────────────────────────────── --}}
    <div class="border-b border-base-300 mb-6">
        <nav class="-mb-px flex space-x-6 sm:space-x-8 overflow-x-auto" aria-label="Tabs">
            @can('manajemen-absensi')
                <a href="{{ route('absensi') }}" wire:navigate
                    class="inline-flex items-center gap-2 py-3 px-1 border-b-4 text-sm transition-all border-transparent text-base-content/60 hover:text-base-content hover:border-base-300 font-medium cursor-pointer whitespace-nowrap">
                    <svg xmlns="http://www.w3.org/2000/svg" class="size-4.5" fill="none" viewBox="0 0 24 24"
                        stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01" />
                    </svg>
                    <span>Rekap Absensi</span>
                </a>
            @endcan

            @can('lihat-dokumentasi-konsumsi')
                <a href="{{ route('dokumentasi-konsumsi') }}" wire:navigate
                    class="inline-flex items-center gap-2 py-3 px-1 border-b-4 text-sm transition-all border-transparent text-base-content/60 hover:text-base-content hover:border-base-300 font-medium cursor-pointer whitespace-nowrap">
                    <svg xmlns="http://www.w3.org/2000/svg" class="size-4.5" fill="none" viewBox="0 0 24 24"
                        stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z" />
                    </svg>
                    <span>Rekap Dokumentasi Konsumsi</span>
                </a>
            @endcan

            <a href="{{ route('amprah') }}"
                class="inline-flex items-center gap-2 py-3 px-1 border-b-4 text-sm transition-all border-primary text-primary font-bold cursor-pointer whitespace-nowrap">
                <svg xmlns="http://www.w3.org/2000/svg" class="size-4.5" fill="none" viewBox="0 0 24 24"
                    stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round"
                        d="M9 14l6-6m-5.5.5h.01m4.99 5h.01M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16l3.5-2 3.5 2 3.5-2 3.5 2z" />
                </svg>
                <span>Amprah</span>
            </a>
        </nav>
    </div>

    {{-- ─── Toolbar ──────────────────────────────────────────────────────────── --}}
    <div class="flex flex-col lg:flex-row justify-between items-stretch lg:items-center gap-3 mb-6">
        <div class="flex flex-wrap items-center gap-3 shrink-0">
            <button type="button" wire:click="openCreateModal"
                class="btn btn-sm md:btn-md btn-primary text-white gap-2 shadow-sm">
                <svg xmlns="http://www.w3.org/2000/svg" class="size-5" fill="none" viewBox="0 0 24 24"
                    stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                </svg>
                <span>Buat Amprah Baru</span>
            </button>
        </div>

        <div
            class="flex flex-col sm:flex-row items-stretch sm:items-center justify-end gap-3 w-full lg:w-auto lg:flex-1">
            <div class="join shrink-0">
                <span
                    class="btn btn-sm md:btn-md btn-disabled join-item text-base-content pointer-events-none">Show</span>
                <select wire:model.live="perPage" class="select select-bordered select-sm md:select-md join-item w-20">
                    <option value="10">10</option>
                    <option value="25">25</option>
                    <option value="50">50</option>
                </select>
            </div>

            @if (auth()->user()->hasAnyRole(['super-admin', 'dev']))
                <select wire:model.live="filterOpd"
                    class="select select-bordered select-sm md:select-md w-full sm:w-48 shrink-0 bg-base-100">
                    <option value="">Semua Filter OPD</option>
                    <option value="all_opd">Gabungan Semua OPD</option>
                    @foreach ($this->opds as $opd)
                        <option value="{{ $opd->id }}">{{ $opd->name }}</option>
                    @endforeach
                </select>
            @endif

            <div class="relative w-full sm:flex-1 sm:min-w-64 lg:max-w-sm">
                <input type="text" placeholder="Cari judul amprah..." wire:model.live.debounce.300ms="search"
                    class="input input-bordered input-sm md:input-md w-full pl-9 pr-8 bg-base-100" />
                <span class="absolute inset-y-0 left-0 flex items-center pl-3 pointer-events-none">
                    <svg class="w-4 h-4 text-base-content/50" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                    </svg>
                </span>
                @if ($search !== '')
                    <button type="button" wire:click="$set('search', '')"
                        class="absolute inset-y-0 right-0 flex items-center pr-2.5 text-base-content/50 hover:text-base-content"
                        title="Hapus pencarian">&times;</button>
                @endif
            </div>
        </div>
    </div>

    {{-- ─── History Table ────────────────────────────────────────────────────── --}}
    <div class="card bg-base-100 shadow-sm border border-base-200 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="table table-zebra w-full text-sm whitespace-nowrap">
                <thead class="bg-base-200/60 text-xs uppercase text-base-content/70">
                    <tr>
                        <th class="w-12 text-center">No</th>
                        <th>Judul &amp; Rentang Bulan</th>
                        <th>OPD</th>
                        <th class="text-right">Harga Satuan</th>
                        <th class="text-center">Pajak</th>
                        <th class="text-center">Personel</th>
                        <th class="text-right">Total Bersih</th>
                        <th>Dibuat</th>
                        <th class="text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($this->amprahs as $index => $amprah)
                        <tr wire:key="amprah-{{ $amprah->id }}">
                            <td class="text-center font-medium">
                                {{ $this->amprahs->firstItem() + $index }}
                            </td>
                            <td>
                                <div class="font-bold text-base-content">{{ $amprah->judul }}</div>
                                <div class="text-xs text-base-content/60">
                                    {{ $amprah->start_month->translatedFormat('F Y') }}
                                    @if (!$amprah->start_month->isSameMonth($amprah->end_month))
                                        &ndash; {{ $amprah->end_month->translatedFormat('F Y') }}
                                    @endif
                                </div>
                            </td>
                            <td>
                                @if ($amprah->opd)
                                    <span class="badge badge-outline badge-sm font-medium">
                                        {{ $amprah->opd->singkatan ?: $amprah->opd->name }}
                                    </span>
                                @else
                                    <span class="badge badge-neutral badge-sm">Semua OPD</span>
                                @endif
                            </td>
                            <td class="text-right font-mono">
                                Rp {{ number_format($amprah->harga_satuan, 0, ',', '.') }}
                            </td>
                            <td class="text-center">
                                <span class="badge badge-ghost badge-sm font-semibold">
                                    {{ rtrim(rtrim(number_format($amprah->pajak_persen, 2, ',', '.'), '0'), ',') }}%
                                </span>
                            </td>
                            <td class="text-center font-semibold">
                                {{ $amprah->total_personnels }}
                            </td>
                            <td class="text-right font-mono font-bold text-success">
                                Rp {{ number_format($amprah->grand_total_bersih, 0, ',', '.') }}
                            </td>
                            <td>
                                <div class="text-xs font-medium">{{ $amprah->creator?->name ?? '-' }}</div>
                                <div class="text-[11px] text-base-content/50">
                                    {{ $amprah->created_at->translatedFormat('d M Y H:i') }}
                                </div>
                            </td>
                            <td>
                                <div class="flex items-center justify-center gap-1.5">
                                    <button type="button" wire:click="openDetailModal({{ $amprah->id }})"
                                        wire:loading.attr="disabled"
                                        wire:target="openDetailModal({{ $amprah->id }})"
                                        class="btn btn-xs btn-ghost border border-base-300 gap-1"
                                        title="Lihat Detail">
                                        <span wire:loading.remove
                                            wire:target="openDetailModal({{ $amprah->id }})">Detail</span>
                                        <span wire:loading.flex wire:target="openDetailModal({{ $amprah->id }})"
                                            class="items-center gap-1">
                                            <span class="loading loading-spinner loading-xs"></span>
                                            <span>Memproses...</span>
                                        </span>
                                    </button>
                                    <a href="{{ route('amprah.export-excel', $amprah) }}"
                                        class="btn btn-xs btn-success text-white gap-1" title="Download Excel">
                                        <svg xmlns="http://www.w3.org/2000/svg" class="size-3.5" fill="none"
                                            viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5M16.5 12L12 16.5m0 0L7.5 12m4.5 4.5V3" />
                                        </svg>
                                        Excel
                                    </a>
                                    <button type="button" wire:click="confirmDelete({{ $amprah->id }})"
                                        class="btn btn-xs btn-ghost text-error hover:bg-error/10" title="Hapus">
                                        Hapus
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="py-12 text-center text-base-content/50">
                                <div class="flex flex-col items-center gap-2">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="size-10 opacity-30" fill="none"
                                        viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                                            d="M9 14l6-6m-5.5.5h.01m4.99 5h.01M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16l3.5-2 3.5 2 3.5-2 3.5 2z" />
                                    </svg>
                                    <span class="font-medium">Belum ada data amprah yang dibuat.</span>
                                    <span class="text-xs">Klik tombol <b>Buat Amprah Baru</b> untuk menghitung dan
                                        menghasilkan file Excel.</span>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($this->amprahs->hasPages())
            <div class="p-4 border-t border-base-200">
                {{ $this->amprahs->links('components.admin.pagination') }}
            </div>
        @endif
    </div>

    {{-- ─── Modal Buat Amprah Baru ───────────────────────────────────────────── --}}
    @if ($showCreateModal)
        <div x-data="{ closing: false }" x-show="!closing"
            class="modal modal-open amprah-modal-backdrop bg-black/60 backdrop-blur-sm z-99999"
            style="z-index: 99999;">
            <div class="modal-box amprah-modal-box max-w-2xl border border-base-300 shadow-2xl">
                <div class="flex items-center justify-between mb-4">
                    <div>
                        <h3 class="font-bold text-lg">Buat Amprah Baru</h3>
                        <p class="text-xs text-base-content/60">Hitung otomatis kelayakan per bulan dan export ke Excel
                        </p>
                    </div>
                    <button type="button" @click="closing = true; $wire.set('showCreateModal', false)"
                        class="btn btn-sm btn-circle btn-ghost">&times;</button>
                </div>

                <form wire:submit.prevent="generateAndSave" class="space-y-4">
                    <div class="form-control">
                        <label class="label py-1">
                            <span class="label-text text-xs font-semibold">Judul Amprah (Opsional)</span>
                        </label>
                        <input type="text" wire:model="judul" placeholder="AMPRA HONORARIUM NARASUMBER"
                            class="input input-bordered input-sm w-full" />
                        @error('judul')
                            <span class="text-error text-xs mt-1">{{ $message }}</span>
                        @enderror
                    </div>

                    @php
                        $comboFields = [
                            [
                                'model' => 'kegiatan',
                                'label' => 'Kegiatan',
                                'placeholder' => 'Pilih atau ketik kegiatan baru...',
                            ],
                            [
                                'model' => 'subKegiatan',
                                'label' => 'Sub Kegiatan',
                                'placeholder' => 'Pilih atau ketik sub kegiatan baru...',
                            ],
                            [
                                'model' => 'noRekeningBelanja',
                                'label' => 'No. Rekening Belanja',
                                'placeholder' => 'Pilih atau ketik no rekening belanja baru...',
                            ],
                            [
                                'model' => 'acara',
                                'label' => 'Acara',
                                'placeholder' => 'Pilih atau ketik acara baru...',
                            ],
                        ];
                    @endphp

                    @foreach ($comboFields as $field)
                        @php $options = $this->metadataPresets[$field['model']] ?? []; @endphp
                        <div class="form-control relative" x-data="amprahCombobox($wire, '{{ $field['model'] }}', @js($options))" @click.outside="open = false">
                            <label class="label py-1 flex items-center justify-between">
                                <span class="label-text text-xs font-semibold">{{ $field['label'] }}</span>
                                @if (count($options) > 0)
                                    <span class="text-[10px] text-base-content/50">Ketik baru atau pilih
                                        ({{ count($options) }} tersimpan)</span>
                                @endif
                            </label>

                            <div class="relative flex items-center">
                                <input type="text" x-model="query" @focus="onFocus()" @input="onInput()"
                                    @keydown.escape="open = false" placeholder="{{ $field['placeholder'] }}"
                                    class="input input-bordered input-sm w-full {{ count($options) > 0 ? 'pr-14' : 'pr-8' }}" />

                                <div class="absolute right-1.5 flex items-center gap-0.5">
                                    <button type="button" x-show="query !== ''" @click="clearValue()"
                                        class="btn btn-ghost btn-xs px-1 text-base-content/50 hover:text-error"
                                        title="Hapus teks">&times;</button>
                                    @if (count($options) > 0)
                                        <button type="button" @click="toggleDropdown()"
                                            class="btn btn-ghost btn-xs px-1 text-base-content/60"
                                            title="Pilih dari daftar tersimpan">
                                            <svg xmlns="http://www.w3.org/2000/svg"
                                                class="size-3.5 transition-transform" :class="open ? 'rotate-180' : ''"
                                                fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                                stroke-width="2">
                                                <path stroke-linecap="round" stroke-linejoin="round"
                                                    d="m19.5 8.25-7.5 7.5-7.5-7.5" />
                                            </svg>
                                        </button>
                                    @endif
                                </div>
                            </div>

                            @if (count($options) > 0)
                                <div x-show="open" x-transition x-cloak
                                    class="absolute left-0 right-0 top-full mt-1 z-50 bg-base-100 border border-base-300 rounded-box shadow-xl max-h-44 overflow-y-auto">
                                    <template x-if="filteredOptions().length === 0">
                                        <div class="px-3 py-2 text-xs text-base-content/60 italic">
                                            Tidak ada di riwayat — nilai ini akan disimpan sebagai input baru.
                                        </div>
                                    </template>
                                    <template x-for="(opt, idx) in filteredOptions()" :key="idx">
                                        <button type="button" @click="selectOption(opt)"
                                            class="w-full text-left px-3 py-2 text-xs hover:bg-base-200 transition-colors border-b border-base-200/60 last:border-b-0 flex items-center justify-between gap-2"
                                            :class="query === opt ? 'bg-primary/10 font-semibold text-primary' : ''">
                                            <span class="whitespace-normal wrap-break-word" x-text="opt"></span>
                                        </button>
                                    </template>
                                </div>
                            @endif

                            @error($field['model'])
                                <span class="text-error text-xs mt-1">{{ $message }}</span>
                            @enderror
                        </div>
                    @endforeach

                    <div class="form-control" x-data="amprahDateRangePicker($wire)">
                        <div class="flex items-center justify-between gap-2 py-1">
                            <span class="label-text text-xs font-semibold">Rentang Tanggal / Bulan <span
                                    class="text-error">*</span></span>
                            <div class="flex items-center gap-2">
                                <span class="text-xs font-medium text-base-content/80"
                                    x-text="formattedRange()"></span>
                                <span class="badge badge-primary badge-xs font-semibold"
                                    x-text="monthSummary()"></span>
                            </div>
                        </div>

                        <div class="space-y-2 mt-1">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div class="flex flex-wrap gap-1.5">
                                    <button type="button" @click="applyPreset(1)"
                                        class="btn btn-xs btn-outline border-base-300">Bulan Ini</button>
                                    <button type="button" @click="applyPreset(3)"
                                        class="btn btn-xs btn-outline border-base-300">3 Bulan Terakhir</button>
                                    <button type="button" @click="applyPresetYear()"
                                        class="btn btn-xs btn-outline border-base-300">Tahun Ini</button>
                                </div>
                                <span class="text-[11px] text-base-content/60">Klik tanggal awal lalu tanggal
                                    akhir</span>
                            </div>

                            <div wire:ignore>
                                <calendar-range x-ref="calendar"
                                    class="cally bg-base-100 border border-base-300 shadow-sm rounded-box w-full"
                                    months="2" locale="id-ID" :value="rangeValue"
                                    x-on:change="handleRangeChange($event.target.value)">
                                    <svg aria-label="Previous" class="size-4 text-base-content" slot="previous"
                                        xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"
                                        stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round"
                                            d="M15.75 19.5 8.25 12l7.5-7.5" />
                                    </svg>
                                    <svg aria-label="Next" class="size-4 text-base-content" slot="next"
                                        xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"
                                        stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round"
                                            d="m8.25 4.5 7.5 7.5-7.5 7.5" />
                                    </svg>
                                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                        <calendar-month></calendar-month>
                                        <calendar-month offset="1"></calendar-month>
                                    </div>
                                </calendar-range>
                            </div>
                        </div>

                        @error('startMonth')
                            <span class="text-error text-xs mt-1">{{ $message }}</span>
                        @enderror
                        @error('endMonth')
                            <span class="text-error text-xs mt-1">{{ $message }}</span>
                        @enderror
                    </div>

                    <div class="form-control">
                        <label class="label py-1">
                            <span class="label-text text-xs font-semibold">OPD</span>
                        </label>
                        @if (auth()->user()->hasAnyRole(['super-admin', 'dev']))
                            <select wire:model="selectedOpdId" class="select select-bordered select-sm w-full">
                                <option value="">Semua OPD</option>
                                @foreach ($this->opds as $opd)
                                    <option value="{{ $opd->id }}">{{ $opd->name }}</option>
                                @endforeach
                            </select>
                        @else
                            <input type="text" readonly
                                value="{{ auth()->user()->opd()?->name ?? 'OPD Tidak Terdaftar' }}"
                                class="input input-bordered input-sm w-full bg-base-200 cursor-not-allowed" />
                        @endif
                        @error('selectedOpdId')
                            <span class="text-error text-xs mt-1">{{ $message }}</span>
                        @enderror
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div class="form-control" x-data="amprahCurrencyInput($wire)">
                            <label class="label py-1">
                                <span class="label-text text-xs font-semibold">Harga Satuan <span
                                        class="text-error">*</span></span>
                            </label>
                            <div wire:ignore>
                                <label
                                    class="input input-bordered input-sm w-full flex items-center gap-2 focus-within:outline-none focus-within:border-primary">
                                    <span class="text-xs font-bold text-base-content/60 select-none">Rp</span>
                                    <input type="text" inputmode="numeric" autocomplete="off"
                                        :value="displayValue" @keydown="blockNonDigits($event)"
                                        @input="onInput($event)" placeholder="500.000"
                                        class="grow bg-transparent border-0 outline-none p-0 text-sm font-mono" />
                                </label>
                            </div>
                            @error('hargaSatuan')
                                <span class="text-error text-xs mt-1">{{ $message }}</span>
                            @enderror
                        </div>
                        <div class="form-control">
                            <label class="label py-1">
                                <span class="label-text text-xs font-semibold">Pajak (%) <span
                                        class="text-error">*</span></span>
                            </label>
                            <input type="number" min="0" max="100" step="0.1"
                                wire:model="pajakPersen" placeholder="5"
                                class="input input-bordered input-sm w-full" />
                            @error('pajakPersen')
                                <span class="text-error text-xs mt-1">{{ $message }}</span>
                            @enderror
                        </div>
                    </div>

                    <div class="alert alert-info bg-info/10 border-info/30 text-xs py-3 rounded-xl">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"
                            class="stroke-info shrink-0 w-5 h-5">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                        <div>
                            <b>Aturan Perhitungan:</b> Status absen yang dihitung hanya <b>HADIR</b>. Dalam 1 bulan,
                            personel dihitung <b>1 Bulan</b> penuh jika jumlah hadirnya <b>lebih dari setengah</b>
                            jumlah jadwal kerjanya di bulan tersebut (jika tidak melebihi setengah, bulan itu tidak
                            dihitung).
                        </div>
                    </div>

                    <div class="modal-action mt-4">
                        <button type="button" @click="closing = true; $wire.set('showCreateModal', false)"
                            class="btn btn-sm btn-ghost">Batal</button>
                        <button type="submit" wire:loading.attr="disabled" wire:target="generateAndSave"
                            class="btn btn-sm btn-primary text-white gap-2">
                            <span wire:loading wire:target="generateAndSave"
                                class="loading loading-spinner loading-xs"></span>
                            <span>Simpan &amp; Generate Amprah</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    {{-- ─── Modal Detail Amprah ──────────────────────────────────────────────── --}}
    @if ($showDetailModal && $this->detailAmprah)
        <div x-data="{ closing: false }" x-show="!closing"
            class="modal modal-open amprah-modal-backdrop bg-black/60 backdrop-blur-sm z-99999"
            style="z-index: 99999;">
            <div class="modal-box amprah-modal-box max-w-6xl w-11/12 border border-base-300 shadow-2xl">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 mb-4">
                    <div>
                        <h3 class="font-bold text-lg">{{ $this->detailAmprah->judul }}</h3>
                        <p class="text-xs text-base-content/60">
                            Periode: {{ $this->detailAmprah->start_month->translatedFormat('F Y') }}
                            @if (!$this->detailAmprah->start_month->isSameMonth($this->detailAmprah->end_month))
                                &ndash; {{ $this->detailAmprah->end_month->translatedFormat('F Y') }}
                            @endif
                            &bull; Harga Satuan: Rp {{ number_format($this->detailAmprah->harga_satuan, 0, ',', '.') }}
                            &bull; PPH:
                            {{ rtrim(rtrim(number_format($this->detailAmprah->pajak_persen, 2, ',', '.'), '0'), ',') }}%
                        </p>
                    </div>
                    <button type="button" @click="closing = true; $wire.set('showDetailModal', false)"
                        class="btn btn-sm btn-circle btn-ghost self-end sm:self-auto">&times;</button>
                </div>

                @if (
                    $this->detailAmprah->kegiatan ||
                        $this->detailAmprah->sub_kegiatan ||
                        $this->detailAmprah->no_rekening_belanja ||
                        $this->detailAmprah->acara)
                    <div class="bg-base-200/50 border border-base-200 rounded-xl p-3 mb-4 text-xs space-y-1">
                        @if ($this->detailAmprah->kegiatan)
                            <div><span class="font-semibold text-base-content/70 inline-block w-40">KEGIATAN</span>:
                                {{ $this->detailAmprah->kegiatan }}</div>
                        @endif
                        @if ($this->detailAmprah->sub_kegiatan)
                            <div><span class="font-semibold text-base-content/70 inline-block w-40">SUBKEGIATAN</span>:
                                {{ $this->detailAmprah->sub_kegiatan }}</div>
                        @endif
                        @if ($this->detailAmprah->no_rekening_belanja)
                            <div><span class="font-semibold text-base-content/70 inline-block w-40">NO. REKENING
                                    BELANJA</span>: {{ $this->detailAmprah->no_rekening_belanja }}</div>
                        @endif
                        @if ($this->detailAmprah->acara)
                            <div><span class="font-semibold text-base-content/70 inline-block w-40">ACARA</span>:
                                {{ $this->detailAmprah->acara }}</div>
                        @endif
                    </div>
                @endif

                <div class="overflow-x-auto max-h-[60vh] border border-base-200 rounded-xl">
                    <table class="table table-xs md:table-sm w-full whitespace-nowrap">
                        <thead class="bg-base-200 sticky top-0 z-10">
                            <tr>
                                <th class="text-center">No</th>
                                <th>Nama</th>
                                <th>Jabatan</th>
                                <th>OPD</th>
                                <th class="text-center">Bulan</th>
                                <th>Rincian Hadir / Jadwal</th>
                                <th class="text-right">Harga Satuan</th>
                                <th class="text-right">Jumlah</th>
                                <th class="text-center">Pajak</th>
                                <th class="text-right">Jumlah Pajak</th>
                                <th class="text-right">Total</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($this->detailAmprah->items as $idx => $item)
                                <tr>
                                    <td class="text-center">{{ $idx + 1 }}</td>
                                    <td class="font-medium">{{ $item->nama }}</td>
                                    <td>{{ $item->jabatan ?: '-' }}</td>
                                    <td>{{ $item->opd_nama ?: '-' }}</td>
                                    <td class="text-center font-bold">{{ $item->bulan_count }} Bulan</td>
                                    <td>
                                        <div class="flex flex-nowrap gap-1">
                                            @foreach ($item->detail_bulan ?? [] as $m)
                                                <span
                                                    class="badge badge-xs {{ !empty($m['lolos']) ? 'badge-success text-white' : 'badge-ghost' }}">
                                                    {{ $m['label'] ?? $m['month'] }}:
                                                    {{ $m['hadir'] ?? 0 }}/{{ $m['jadwal'] ?? 0 }}
                                                </span>
                                            @endforeach
                                        </div>
                                    </td>
                                    <td class="text-right font-mono">
                                        {{ number_format($item->harga_satuan, 0, ',', '.') }}</td>
                                    <td class="text-right font-mono">{{ number_format($item->jumlah, 0, ',', '.') }}
                                    </td>
                                    <td class="text-center">
                                        {{ rtrim(rtrim(number_format($item->pajak_persen, 2, ',', '.'), '0'), ',') }}%
                                    </td>
                                    <td class="text-right font-mono">
                                        {{ number_format($item->jumlah_pajak, 0, ',', '.') }}</td>
                                    <td class="text-right font-mono font-bold">
                                        {{ number_format($item->total, 0, ',', '.') }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot class="bg-base-200/70 font-bold">
                            <tr>
                                <td colspan="7" class="text-right">TOTAL</td>
                                <td class="text-right font-mono">
                                    {{ number_format($this->detailAmprah->grand_total_jumlah, 0, ',', '.') }}
                                </td>
                                <td></td>
                                <td class="text-right font-mono">
                                    {{ number_format($this->detailAmprah->grand_total_pajak, 0, ',', '.') }}
                                </td>
                                <td class="text-right font-mono text-success">
                                    {{ number_format($this->detailAmprah->grand_total_bersih, 0, ',', '.') }}
                                </td>
                            </tr>
                        </tfoot>
                    </table>
                </div>

                <div class="modal-action mt-4">
                    <button type="button" @click="closing = true; $wire.set('showDetailModal', false)"
                        class="btn btn-sm btn-ghost">Tutup</button>
                    <a href="{{ route('amprah.export-excel', $this->detailAmprah) }}"
                        class="btn btn-sm btn-success text-white gap-1.5">
                        <svg xmlns="http://www.w3.org/2000/svg" class="size-4" fill="none" viewBox="0 0 24 24"
                            stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5M16.5 12L12 16.5m0 0L7.5 12m4.5 4.5V3" />
                        </svg>
                        Download Excel
                    </a>
                </div>
            </div>
        </div>
    @endif

    {{-- ─── Modal Konfirmasi Hapus ───────────────────────────────────────────── --}}
    @if ($showDeleteModal)
        <div class="modal modal-open bg-black/60 backdrop-blur-sm z-99999" style="z-index: 99999;">
            <div class="modal-box max-w-md border border-error/20 shadow-2xl">
                <h3 class="font-bold text-lg text-error">Hapus Data Amprah?</h3>
                <p class="py-3 text-sm">
                    Apakah Anda yakin ingin menghapus <b>{{ $deleteJudul }}</b>? Data yang dihapus tidak dapat
                    dikembalikan.
                </p>
                <div class="modal-action">
                    <button type="button" wire:click="$set('showDeleteModal', false)"
                        class="btn btn-sm btn-ghost">Batal</button>
                    <button type="button" wire:click="deleteAmprah" class="btn btn-sm btn-error text-white">
                        Ya, Hapus
                    </button>
                </div>
            </div>
        </div>
    @endif

    <script>
        if (!window._callyLoaded && !customElements.get('calendar-range')) {
            window._callyLoaded = true;
            const callyScript = document.createElement('script');
            callyScript.type = 'module';
            callyScript.src = 'https://unpkg.com/cally';
            document.head.appendChild(callyScript);
        }

        function amprahDateRangePicker($wire) {
            const endOfMonth = (ym) => {
                const [y, m] = (ym || '').split('-').map(Number);
                if (!y || !m) return '';
                const lastDay = new Date(y, m, 0).getDate();
                return `${y}-${String(m).padStart(2, '0')}-${String(lastDay).padStart(2, '0')}`;
            };

            const formatDateId = (iso) => {
                if (!iso) return '-';
                const [y, m, d] = iso.split('-').map(Number);
                return new Date(y, m - 1, d).toLocaleDateString('id-ID', {
                    day: '2-digit',
                    month: 'short',
                    year: 'numeric',
                });
            };

            const initialStart = ($wire.startMonth || '') ? `${$wire.startMonth}-01` : '';
            const initialEnd = ($wire.endMonth || '') ? endOfMonth($wire.endMonth) : '';

            return {
                rangeStart: initialStart,
                rangeEnd: initialEnd,
                get rangeValue() {
                    return this.rangeStart && this.rangeEnd ? `${this.rangeStart}/${this.rangeEnd}` : '';
                },
                handleRangeChange(val) {
                    if (!val || !val.includes('/')) return;
                    const [start, end] = val.split('/');
                    if (!start || !end) return;

                    this.rangeStart = start;
                    this.rangeEnd = end;
                    const startYm = start.slice(0, 7);
                    const endYm = end.slice(0, 7);
                    $wire.set('startMonth', startYm, false);
                    $wire.set('endMonth', endYm, false);

                    const formatMonthUpper = (ym) => {
                        const [y, m] = ym.split('-').map(Number);
                        return new Date(y, m - 1, 1).toLocaleDateString('id-ID', {
                            month: 'long'
                        }).toUpperCase();
                    };
                    const autoBulan = startYm === endYm ?
                        formatMonthUpper(startYm) :
                        `${formatMonthUpper(startYm)} - ${formatMonthUpper(endYm)}`;
                    $wire.set('bulanLabel', autoBulan, false);
                },
                applyPreset(monthsBack) {
                    const now = new Date();
                    const startDate = new Date(now.getFullYear(), now.getMonth() - (monthsBack - 1), 1);
                    const endDate = new Date(now.getFullYear(), now.getMonth() + 1, 0);
                    const toIso = (dt) =>
                        `${dt.getFullYear()}-${String(dt.getMonth() + 1).padStart(2, '0')}-${String(dt.getDate()).padStart(2, '0')}`;
                    this.handleRangeChange(`${toIso(startDate)}/${toIso(endDate)}`);
                },
                applyPresetYear() {
                    const y = new Date().getFullYear();
                    this.handleRangeChange(`${y}-01-01/${y}-12-31`);
                },
                formattedRange() {
                    if (!this.rangeStart || !this.rangeEnd) return 'Pilih rentang tanggal...';
                    return `${formatDateId(this.rangeStart)} – ${formatDateId(this.rangeEnd)}`;
                },
                monthSummary() {
                    if (!this.rangeStart || !this.rangeEnd) return '0 Bulan';
                    const [sy, sm] = this.rangeStart.split('-').map(Number);
                    const [ey, em] = this.rangeEnd.split('-').map(Number);
                    const count = Math.max(1, ((ey - sy) * 12) + (em - sm) + 1);
                    return `${count} Bulan`;
                },
            };
        }

        function amprahCurrencyInput($wire) {
            const formatDots = (digits) => {
                const clean = String(digits ?? '').replace(/\D/g, '');
                if (!clean) return '';
                return clean.replace(/\B(?=(\d{3})+(?!\d))/g, '.');
            };

            return {
                displayValue: formatDots($wire.hargaSatuan),
                blockNonDigits(e) {
                    if (e.ctrlKey || e.metaKey || e.altKey) return;
                    const allowed = ['Backspace', 'Delete', 'Tab', 'Escape', 'Enter', 'ArrowLeft', 'ArrowRight', 'Home',
                        'End'
                    ];
                    if (allowed.includes(e.key)) return;
                    if (!/^\d$/.test(e.key)) {
                        e.preventDefault();
                    }
                },
                onInput(e) {
                    const digits = e.target.value.replace(/\D/g, '');
                    const formatted = formatDots(digits);
                    this.displayValue = formatted;
                    e.target.value = formatted;
                    $wire.set('hargaSatuan', digits ? Number(digits) : '', false);
                },
            };
        }

        function amprahCombobox($wire, prop, options) {
            return {
                open: false,
                filterOnType: false,
                query: $wire[prop] || '',
                options: Array.isArray(options) ? options : [],
                onFocus() {
                    this.filterOnType = false;
                    if (this.options.length > 0) {
                        this.open = true;
                    }
                },
                onInput() {
                    this.filterOnType = true;
                    $wire.set(prop, this.query, false);
                    if (this.options.length > 0) {
                        this.open = true;
                    }
                },
                toggleDropdown() {
                    this.filterOnType = false;
                    this.open = !this.open;
                },
                selectOption(val) {
                    this.query = val;
                    this.filterOnType = false;
                    $wire.set(prop, val, false);
                    this.open = false;
                },
                clearValue() {
                    this.query = '';
                    this.filterOnType = false;
                    $wire.set(prop, '', false);
                    if (this.options.length > 0) {
                        this.open = true;
                    }
                },
                filteredOptions() {
                    if (!this.filterOnType || !this.query.trim()) {
                        return this.options;
                    }
                    const term = this.query.trim().toLowerCase();
                    return this.options.filter((item) => item.toLowerCase().includes(term));
                },
            };
        }
    </script>
</div>
