<div class="space-y-8" wire:init="load">
    <style>
        .dashboard-stats-grid {
            display: none;
            gap: 1rem;
        }

        @media (min-width: 768px) {
            .dashboard-stats-grid {
                display: grid;
                grid-template-columns: repeat(3, minmax(0, 1fr));
            }
        }

        @media (min-width: 1024px) {
            .dashboard-stats-grid {
                grid-template-columns: repeat(6, minmax(0, 1fr));
            }
        }
    </style>

    {{-- Header Section --}}
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <h1 class="text-xl font-black text-base-content uppercase">Dashboard TRC</h1>
            <p class="text-xs font-bold text-base-content/50">
                {{ $opdName }} • {{ \Carbon\Carbon::now()->translatedFormat('d F Y') }}
            </p>
        </div>
    </div>

    {{-- Stats Grid --}}
    <div class="dashboard-stats-grid">
        @if (!$readyToLoad)
            @for ($i = 0; $i < 6; $i++)
                <div class="stats shadow bg-base-100 border border-base-200">
                    <div class="stat">
                        <div class="stat-figure text-base-content/10">
                            <div class="skeleton w-10 h-10 rounded-full"></div>
                        </div>
                        <div class="stat-title">
                            <div class="skeleton h-3 w-20"></div>
                        </div>
                        <div class="stat-value">
                            <div class="skeleton h-10 w-16 mt-2"></div>
                        </div>
                        <div class="stat-desc mt-2">
                            <div class="skeleton h-2 w-24"></div>
                        </div>
                    </div>
                </div>
            @endfor
        @else
            {{-- Total Personnel --}}
            <div
                class="stats shadow bg-base-100 border border-base-200 group hover:border-primary/30 transition-all duration-300">
                <div class="stat">
                    <div
                        class="stat-figure text-primary opacity-20 group-hover:opacity-100 group-hover:scale-110 transition-all duration-500">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5"
                            stroke="currentColor" class="w-10 h-10">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="M15 19.128a9.38 9.38 0 002.625.372 9.337 9.337 0 004.121-.952 4.125 4.125 0 00-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 018.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0111.964-3.07M12 6.375a3.375 3.375 0 11-6.75 0 3.375 3.375 0 016.75 0zm8.25 2.25a2.625 2.625 0 11-5.25 0 2.625 2.625 0 015.25 0z" />
                        </svg>
                    </div>
                    <div class="stat-title text-[10px] font-black uppercase tracking-widest text-base-content/50">Total
                    </div>
                    <div class="stat-value text-primary">{{ $stats['total_required'] }}</div>
                    <div class="stat-desc font-bold text-[9px] uppercase tracking-tighter mt-1">Personnel</div>
                </div>
            </div>

            {{-- Status Kehadiran --}}
            <div
                class="stats shadow bg-base-100 border border-base-200 group hover:border-success/30 transition-all duration-300">
                <div class="stat">
                    <div
                        class="stat-figure text-success opacity-20 group-hover:opacity-100 group-hover:scale-110 transition-all duration-500">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5"
                            stroke="currentColor" class="w-10 h-10">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="M11.5 21l-5.5-2V7l5.5 2V21zM11.5 21l5.5-2V7l-5.5 2V21zM9.5 13H13.5M11.5 11V15" />
                        </svg>
                    </div>
                    <div class="stat-title text-[10px] font-black uppercase tracking-widest text-base-content/50">
                        Hadir</div>
                    <div class="stat-value text-success">{{ number_format($stats['total_hadir']) }}</div>
                    <div class="stat-desc font-bold text-[9px] uppercase tracking-tighter mt-1">
                        {{ $stats['hadir_percentage'] }}% dari total personel</div>
                </div>
            </div>

            {{-- Alpa (tidak hadir) --}}
            <div
                class="stats shadow bg-base-100 border border-base-200 group hover:border-error/30 transition-all duration-300">
                <div class="stat">
                    <div
                        class="stat-figure text-error opacity-20 group-hover:opacity-100 group-hover:scale-110 transition-all duration-500">
                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24"
                            fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"
                            stroke-linejoin="round"
                            class="icon icon-tabler icons-tabler-outline icon-tabler-user-x w-10 h-10">
                            <path stroke="none" d="M0 0h24v24H0z" fill="none" />
                            <path d="M8 7a4 4 0 1 0 8 0a4 4 0 0 0 -8 0" />
                            <path d="M6 21v-2a4 4 0 0 1 4 -4h3.5" />
                            <path d="M22 22l-5 -5" />
                            <path d="M17 22l5 -5" />
                        </svg>
                    </div>
                    <div class="stat-title text-[10px] font-black uppercase tracking-widest text-base-content/50">
                        Tidak Hadir</div>
                    <div class="stat-value text-error">{{ number_format($stats['total_alpa']) }}</div>
                    <div class="stat-desc font-bold text-[9px] uppercase tracking-tighter mt-1">ALPA
                    </div>
                </div>
            </div>

            {{-- Sakit / Izin / Cuti --}}
            <div
                class="stats shadow bg-base-100 border border-base-200 group hover:border-info/30 transition-all duration-300">
                <div class="stat">
                    <div
                        class="stat-figure text-info opacity-20 group-hover:opacity-100 group-hover:scale-110 transition-all duration-500">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5"
                            stroke="currentColor" class="w-10 h-10">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="M10.125 2.25h-4.5c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125v-9M10.125 2.25h.375a9 9 0 0 1 9 9v.375M10.125 2.25A3.375 3.375 0 0 1 13.5 5.625v1.5c0 .621.504 1.125 1.125 1.125h1.5a3.375 3.375 0 0 1 3.375 3.375M9 15h2.25M9 18h6M9 12h2.25" />
                        </svg>
                    </div>
                    <div class="stat-title text-[10px] font-black uppercase tracking-widest text-base-content/50">
                        IZIN / SAKIT / CUTI
                    </div>
                    <div class="stat-value text-info">{{ number_format($stats['total_izin']) }}</div>
                    <div class="stat-desc font-bold text-[9px] uppercase tracking-tighter mt-1 text-info">Personel
                    </div>
                </div>
            </div>

            {{-- Maksimal Konsumsi --}}
            <div
                class="stats shadow bg-base-100 border border-base-200 group hover:border-secondary/30 transition-all duration-300">
                <div class="stat">
                    <div
                        class="stat-figure text-secondary opacity-20 group-hover:opacity-100 group-hover:scale-110 transition-all duration-500">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5"
                            stroke="currentColor" class="w-10 h-10">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="M9 12h3.75M9 15h3.75M9 18h3.75m3 .75H18a2.25 2.25 0 002.25-2.25V6.108c0-1.135-.845-2.098-1.976-2.192a48.424 48.424 0 00-1.123-.08m-5.801 0c-.065.21-.1.433-.1.664 0 .414.336.75.75.75h4.5a.75.75 0 00.75-.75 2.25 2.25 0 00-.1-.664m-5.8 0A2.251 2.251 0 0113.5 2.25H15c1.012 0 1.867.668 2.15 1.586m-5.8 0c-.376.023-.75.05-1.124.08C9.095 4.01 8.25 4.973 8.25 6.108V8.25m0 0H4.875c-.621 0-1.125.504-1.125 1.125v11.25c0 .621.504 1.125 1.125 1.125h9.75c.621 0 1.125-.504 1.125-1.125V9.375c0-.621-.504-1.125-1.125-1.125H8.25z" />
                        </svg>
                    </div>
                    <div class="stat-title text-[10px] font-black uppercase tracking-widest text-base-content/50">
                        Maks. Konsumsi
                    </div>
                    <div class="stat-value text-secondary">{{ number_format($stats['maksimal_konsumsi']) }}</div>
                    <div class="stat-desc font-bold text-[9px] uppercase tracking-tighter mt-1 text-secondary">
                        {{ $stats['konsumsi_sublabel'] ?? ('S: ' . $stats['maksimal_siang'] . ' • M: ' . $stats['maksimal_malam']) }}
                    </div>
                </div>
            </div>

            {{-- Riil Konsumsi --}}
            <div
                class="stats shadow bg-base-100 border border-base-200 group hover:border-warning/30 transition-all duration-300">
                <div class="stat">
                    <div
                        class="stat-figure text-warning opacity-20 group-hover:opacity-100 group-hover:scale-110 transition-all duration-500">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5"
                            stroke="currentColor" class="w-10 h-10">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                    </div>
                    <div class="stat-title text-[10px] font-black uppercase tracking-widest text-base-content/50">
                        Riil Konsumsi
                    </div>
                    <div class="stat-value text-warning">{{ number_format($stats['riil_konsumsi']) }}</div>
                    <div class="stat-desc font-bold text-[9px] uppercase tracking-tighter mt-1 text-warning">
                        {{ $stats['konsumsi_sublabel'] ?? ('S: ' . $stats['riil_siang'] . ' • M: ' . $stats['riil_malam']) }}
                    </div>
                </div>
            </div>
        @endif
    </div>

    {{-- Main Dashboard Grid --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

        {{-- Left Column (Main Content) --}}
        <div class="lg:col-span-2 space-y-8">

            {{-- Log Aktifitas --}}
            <div class="space-y-4">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 px-2">
                    <div class="flex items-center gap-2">
                        <div class="h-8 w-1 bg-primary rounded-full"></div>
                        <h2 class="text-lg font-black text-base-content uppercase">Log Aktifitas Hari Ini</h2>
                    </div>
                    <div class="flex flex-col sm:flex-row items-center gap-2 w-full sm:w-auto">
                        <div class="flex flex-row gap-2 w-full sm:w-auto">
                            <div class="relative flex-1 sm:flex-none w-full sm:w-auto">
                                <input type="date" wire:model.live="filterTanggal"
                                    class="input input-bordered input-sm pl-4 text-xs font-bold uppercase w-full sm:w-auto text-base-content scheme-light dark:text-base-content"
                                    onclick="this.showPicker()" />
                            </div>

                            <div class="flex-1 sm:flex-none w-full sm:w-auto">
                                <select wire:model.live="filterShift"
                                    class="select select-bordered select-sm text-xs font-bold uppercase min-w-30 w-full sm:w-auto">
                                    <option value="">Semua Shift</option>
                                    <optgroup label="Tipe Konsumsi">
                                        <option value="siang">Siang</option>
                                        <option value="malam">Malam</option>
                                        <option value="flexible">Jadwal Bebas (Flex)</option>
                                    </optgroup>
                                    <optgroup label="Data Shift">
                                        @foreach ($shifts as $shift)
                                            <option value="{{ $shift->id }}">{{ $shift->name }} -
                                                {{ $shift->keterangan }}</option>
                                        @endforeach
                                    </optgroup>
                                </select>
                            </div>
                        </div>

                        <button wire:click="$refresh" wire:loading.attr="disabled" wire:target="$refresh"
                            class="btn btn-ghost btn-sm gap-2 text-base-content/40 hover:text-primary disabled:bg-transparent w-full sm:w-auto justify-center sm:justify-start">
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"
                                stroke-width="2" stroke="currentColor" class="w-4 h-4"
                                wire:loading.class="animate-spin" wire:target="$refresh">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0l3.181 3.183a8.25 8.25 0 0013.803-3.7M4.031 9.865a8.25 8.25 0 0113.803-3.7l3.181 3.182m0-4.991v4.99" />
                            </svg>
                            <span wire:loading.remove wire:target="$refresh">Refresh</span>
                            <span wire:loading wire:target="$refresh">Memperbarui...</span>
                        </button>
                    </div>
                </div>
                <div class="card bg-base-100 border border-base-200 overflow-hidden">
                    {{-- Skeleton View --}}
                    <div class="overflow-x-auto"
                        @if ($readyToLoad) wire:loading wire:target="$refresh, filterTanggal, filterShift" @endif>
                        <table class="table table-md">
                            <thead>
                                <tr class="bg-base-100/50">
                                    <th class="text-[10px] font-black uppercase tracking-widest">Personel</th>
                                    <th class="text-[10px] font-black uppercase tracking-widest">Shift</th>
                                    <th class="text-[10px] font-black uppercase tracking-widest">Status</th>
                                    <th class="text-[10px] font-black uppercase tracking-widest text-center">Masuk</th>
                                    <th class="text-[10px] font-black uppercase tracking-widest text-center">Pulang
                                    </th>
                                </tr>
                            </thead>
                            <tbody>
                                @for ($i = 0; $i < 5; $i++)
                                    <tr class="animate-pulse">
                                        <td>
                                            <div class="flex items-center gap-3">
                                                <div class="skeleton w-10 h-10 mask mask-squircle"></div>
                                                <div class="flex flex-col gap-2">
                                                    <div class="skeleton h-3 w-28"></div>
                                                    <div class="skeleton h-2 w-20"></div>
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            <div class="flex flex-col gap-2">
                                                <div class="skeleton h-3 w-12"></div>
                                                <div class="skeleton h-2 w-20"></div>
                                            </div>
                                        </td>
                                        <td>
                                            <div class="skeleton h-5 w-12 rounded-full"></div>
                                        </td>
                                        <td class="text-center">
                                            <div class="flex flex-col items-center gap-1">
                                                <div class="skeleton h-4 w-12 rounded-full"></div>
                                                <div class="skeleton h-3 w-10"></div>
                                            </div>
                                        </td>
                                        <td class="text-center">
                                            <div class="flex flex-col items-center gap-1">
                                                <div class="skeleton h-4 w-12 rounded-full"></div>
                                                <div class="skeleton h-3 w-10"></div>
                                            </div>
                                        </td>
                                    </tr>
                                @endfor
                            </tbody>
                        </table>
                    </div>

                    {{-- Real View --}}
                    @if ($readyToLoad)
                        <div class="overflow-x-auto overflow-y-auto max-h-[70vh]" wire:loading.remove
                            wire:target="$refresh, filterTanggal, filterShift">
                            <table class="table table-md">
                                <thead>
                                    <tr class="sticky top-0 z-10 bg-base-100">
                                        <th class="text-[10px] font-black uppercase tracking-widest">Personel</th>
                                        <th class="text-[10px] font-black uppercase tracking-widest">Shift</th>
                                        <th class="text-[10px] font-black uppercase tracking-widest">Status</th>
                                        <th class="text-[10px] font-black uppercase tracking-widest text-center">Masuk
                                        </th>
                                        <th class="text-[10px] font-black uppercase tracking-widest text-center">Pulang
                                        </th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @php $currentOpd = null; @endphp
                                    @forelse($activities as $log)
                                        @if ($isSuperAdmin && $currentOpd !== $log->personnel->opd_id)
                                            <tr class="sticky top-10 z-20 bg-base-200">
                                                <td colspan="5" class="py-2 px-4">
                                                    <div class="flex items-center gap-2">
                                                        <div class="w-1.5 h-3 bg-base-content"></div>
                                                        <span
                                                            class="text-[10px] font-black uppercase tracking-[0.2em] text-base-content">
                                                            {{ $log->personnel->opd->singkatan }}
                                                        </span>
                                                    </div>
                                                </td>
                                            </tr>
                                            @php $currentOpd = $log->personnel->opd_id; @endphp
                                        @endif
                                        <tr @click="$dispatch('open-modal', { id: 'edit-absensi-modal' }); $dispatch('openEditAbsensi', { personnelId: {{ $log->personnel->id }}, tanggal: '{{ \Carbon\Carbon::parse($log->tanggal)->format('Y-m-d') }}' })"
                                            class="hover:bg-base-200/30 transition-colors border-b border-base-200/50 last:border-0 group cursor-pointer">
                                            <td>
                                                <div class="flex items-center gap-3">
                                                    <div class="avatar">
                                                        <div
                                                            class="mask mask-squircle w-10 h-10 bg-base-200 flex items-center justify-center">
                                                            <div class="w-full h-full">
                                                                @if ($log->personnel->foto)
                                                                    <img src="{{ asset('storage/' . $log->personnel->foto) }}"
                                                                        alt="Avatar"
                                                                        class="w-full h-full object-cover" />
                                                                @else
                                                                    <div
                                                                        class="flex items-center justify-center h-full text-base-content/20 bg-base-100">
                                                                        <svg xmlns="http://www.w3.org/2000/svg"
                                                                            fill="none" viewBox="0 0 24 24"
                                                                            stroke-width="1.5" stroke="currentColor"
                                                                            class="w-6 h-6">
                                                                            <path stroke-linecap="round"
                                                                                stroke-linejoin="round"
                                                                                d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.501 20.118a7.5 7.5 0 0114.998 0A17.933 17.933 0 0112 21.75c-2.676 0-5.216-.584-7.499-1.632z" />
                                                                        </svg>
                                                                    </div>
                                                                @endif
                                                            </div>
                                                        </div>
                                                    </div>
                                                    <div class="flex flex-col">
                                                        <span
                                                            class="text-xs font-bold text-base-content tracking-tight">{{ $log->personnel->name }}</span>
                                                        <span
                                                            class="text-[9px] font-bold text-base-content/40 uppercase">{{ $log->personnel->penugasan?->name ?? '-' }}</span>
                                                    </div>
                                                </div>
                                            </td>
                                            <td>
                                                @if ($log->jadwal?->shift)
                                                    <div class="flex flex-col">
                                                        <span
                                                            class="text-xs font-black text-base-content uppercase">{{ $log->jadwal->shift->name }}</span>
                                                        <span
                                                            class="text-[9px] font-bold text-base-content/40 uppercase">
                                                            {{ \Carbon\Carbon::parse($log->jadwal->shift->start_time)->format('H:i') }}
                                                            -
                                                            {{ \Carbon\Carbon::parse($log->jadwal->shift->end_time)->format('H:i') }}
                                                        </span>
                                                    </div>
                                                @else
                                                    <span class="text-[9px] font-bold text-base-content/20">FLEX /
                                                        BEBAS</span>
                                                @endif
                                            </td>
                                            <td>
                                                <div class="flex flex-col gap-1">
                                                    @php
                                                        $badgeColor = match ($log->status) {
                                                            'HADIR' => 'success',
                                                            'ALPA' => 'error',
                                                            'LIBUR' => 'neutral',
                                                            'CUTI', 'IZIN', 'SAKIT' => 'primary',
                                                            default => 'ghost',
                                                        };
                                                    @endphp
                                                    <span
                                                        class="badge badge-{{ $badgeColor }} badge-sm font-black text-[9px] text-white tracking-widest uppercase">{{ $log->status }}</span>
                                                </div>
                                            </td>
                                            <td class="text-center">
                                                <div class="flex flex-col items-center gap-1">
                                                    @if ($log->status_masuk)
                                                        @php
                                                            $masukColor = match ($log->status_masuk) {
                                                                'HADIR', 'TEPAT WAKTU' => 'success',
                                                                'TELAT' => 'warning',
                                                                'ALPA' => 'error',
                                                                default => 'ghost',
                                                            };
                                                        @endphp
                                                        <span
                                                            class="badge badge-{{ $masukColor }} badge-xs font-black text-[8px] text-white tracking-widest px-1.5 uppercase">{{ $log->status_masuk }}</span>
                                                    @else
                                                        <span
                                                            class="text-[9px] font-bold text-base-content/20">-</span>
                                                    @endif

                                                    @if ($log->jam_masuk)
                                                        <div class="flex items-center gap-1">
                                                            @if (!is_null($log->is_within_radius))
                                                                <div class="tooltip tooltip-top"
                                                                    data-tip="{{ $log->is_within_radius ? 'Dalam Radius' : 'Luar Radius' }} ({{ number_format($log->jarak_meter, 0) }}m)">
                                                                    @if ($log->is_within_radius)
                                                                        <svg xmlns="http://www.w3.org/2000/svg"
                                                                            class="w-3.5 h-3.5 text-primary"
                                                                            viewBox="0 0 24 24" fill="none"
                                                                            stroke="currentColor" stroke-width="2"
                                                                            stroke-linecap="round"
                                                                            stroke-linejoin="round">
                                                                            <path stroke="none" d="M0 0h24v24H0z"
                                                                                fill="none" />
                                                                            <path
                                                                                d="M9 11a3 3 0 1 0 6 0a3 3 0 0 0 -6 0" />
                                                                            <path
                                                                                d="M17.657 16.657l-4.243 4.243a2 2 0 0 1 -2.827 0l-4.244 -4.243a8 8 0 1 1 11.314 0" />
                                                                        </svg>
                                                                    @else
                                                                        <svg xmlns="http://www.w3.org/2000/svg"
                                                                            class="w-3.5 h-3.5 text-error"
                                                                            viewBox="0 0 24 24" fill="none"
                                                                            stroke="currentColor" stroke-width="2"
                                                                            stroke-linecap="round"
                                                                            stroke-linejoin="round">
                                                                            <path stroke="none" d="M0 0h24v24H0z"
                                                                                fill="none" />
                                                                            <path
                                                                                d="M9.442 9.432a3 3 0 0 0 4.113 4.134m1.445 -2.566a3 3 0 0 0 -3 -3" />
                                                                            <path
                                                                                d="M17.152 17.162l-3.738 3.738a2 2 0 0 1 -2.827 0l-4.244 -4.243a8 8 0 0 1 -.476 -10.794m2.18 -1.82a8.003 8.003 0 0 1 10.91 10.912" />
                                                                            <path d="M3 3l18 18" />
                                                                        </svg>
                                                                    @endif
                                                                </div>
                                                            @endif
                                                            <span
                                                                class="text-[10px] font-black text-base-content/60">{{ \Carbon\Carbon::parse($log->jam_masuk)->format('H:i') }}</span>
                                                        </div>
                                                    @else
                                                        <span
                                                            class="text-[10px] font-black text-base-content/20">--:--</span>
                                                    @endif
                                                </div>
                                            </td>
                                            <td class="text-center">
                                                <div class="flex flex-col items-center gap-1">
                                                    @if ($log->status_pulang)
                                                        @php
                                                            $pulangColor = match ($log->status_pulang) {
                                                                'HADIR' => 'success',
                                                                'PC' => 'warning',
                                                                'ALPA' => 'error',
                                                                default => 'ghost',
                                                            };
                                                        @endphp
                                                        <span
                                                            class="badge badge-{{ $pulangColor }} badge-xs font-black text-[8px] text-white tracking-widest uppercase px-1.5">{{ $log->status_pulang }}</span>
                                                    @else
                                                        <span
                                                            class="text-[9px] font-bold text-base-content/20">-</span>
                                                    @endif

                                                    @if ($log->jam_pulang)
                                                        <div class="flex items-center gap-1">
                                                            @if (!is_null($log->is_within_radius_pulang))
                                                                <div class="tooltip tooltip-top"
                                                                    data-tip="{{ $log->is_within_radius_pulang ? 'Dalam Radius' : 'Luar Radius' }} ({{ number_format($log->jarak_meter_pulang, 0) }}m)">
                                                                    @if ($log->is_within_radius_pulang)
                                                                        <svg xmlns="http://www.w3.org/2000/svg"
                                                                            class="w-3.5 h-3.5 text-primary"
                                                                            viewBox="0 0 24 24" fill="none"
                                                                            stroke="currentColor" stroke-width="2"
                                                                            stroke-linecap="round"
                                                                            stroke-linejoin="round">
                                                                            <path stroke="none" d="M0 0h24v24H0z"
                                                                                fill="none" />
                                                                            <path
                                                                                d="M9 11a3 3 0 1 0 6 0a3 3 0 0 0 -6 0" />
                                                                            <path
                                                                                d="M17.657 16.657l-4.243 4.243a2 2 0 0 1 -2.827 0l-4.244 -4.243a8 8 0 1 1 11.314 0" />
                                                                        </svg>
                                                                    @else
                                                                        <svg xmlns="http://www.w3.org/2000/svg"
                                                                            class="w-3.5 h-3.5 text-error"
                                                                            viewBox="0 0 24 24" fill="none"
                                                                            stroke="currentColor" stroke-width="2"
                                                                            stroke-linecap="round"
                                                                            stroke-linejoin="round">
                                                                            <path stroke="none" d="M0 0h24v24H0z"
                                                                                fill="none" />
                                                                            <path
                                                                                d="M9.442 9.432a3 3 0 0 0 4.113 4.134m1.445 -2.566a3 3 0 0 0 -3 -3" />
                                                                            <path
                                                                                d="M17.152 17.162l-3.738 3.738a2 2 0 0 1 -2.827 0l-4.244 -4.243a8 8 0 0 1 -.476 -10.794m2.18 -1.82a8.003 8.003 0 0 1 10.91 10.912" />
                                                                            <path d="M3 3l18 18" />
                                                                        </svg>
                                                                    @endif
                                                                </div>
                                                            @endif
                                                            <span
                                                                class="text-[10px] font-black text-base-content/60">{{ \Carbon\Carbon::parse($log->jam_pulang)->format('H:i') }}</span>
                                                        </div>
                                                    @else
                                                        <span
                                                            class="text-[10px] font-black text-base-content/20">--:--</span>
                                                    @endif
                                                </div>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="5" class="py-12 text-center">
                                                <div class="flex flex-col items-center opacity-20">
                                                    <svg xmlns="http://www.w3.org/2000/svg" fill="none"
                                                        viewBox="0 0 24 24" stroke-width="1" stroke="currentColor"
                                                        class="w-16 h-16 mb-2">
                                                        <path stroke-linecap="round" stroke-linejoin="round"
                                                            d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z" />
                                                    </svg>
                                                    <p class="text-sm font-black uppercase tracking-widest">Belum ada
                                                        aktifitas hari ini</p>
                                                </div>
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>

                        @if ($activities->count() > 0)
                            <div class="p-4 bg-base-200/30 border-t border-base-200/50 space-y-4" wire:loading.remove
                                wire:target="$refresh, filterTanggal, filterShift">
                                <div class="flex flex-wrap items-center justify-center gap-x-5 gap-y-3 px-2">
                                    <div class="flex items-center gap-2">
                                        <div class="w-2 h-2 rounded-full bg-primary/30"></div>
                                        <span
                                            class="text-[9px] md:text-[10px] font-black uppercase tracking-widest opacity-40">TOTAL:</span>
                                        <span
                                            class="text-[10px] md:text-[10px] font-black text-base-content">{{ $stats['total_required'] }}</span>
                                    </div>
                                    <div class="flex items-center gap-2">
                                        <div class="w-2 h-2 rounded-full bg-success"></div>
                                        <span
                                            class="text-[9px] md:text-[10px] font-black uppercase tracking-widest opacity-40">HADIR:</span>
                                        <span
                                            class="text-[10px] md:text-[10px] font-black text-success">{{ $stats['total_hadir'] }}</span>
                                    </div>
                                    <div class="flex items-center gap-2">
                                        <div class="w-2 h-2 rounded-full bg-error"></div>
                                        <span
                                            class="text-[9px] md:text-[10px] font-black uppercase tracking-widest opacity-40">ALPA:</span>
                                        <span
                                            class="text-[10px] md:text-[10px] font-black text-error">{{ $stats['total_alpa'] }}</span>
                                    </div>
                                    <div class="flex items-center gap-2">
                                        <div class="w-2 h-2 rounded-full bg-primary"></div>
                                        <span
                                            class="text-[9px] md:text-[10px] font-black uppercase tracking-widest opacity-40">IZIN
                                            / SAKIT / CUTI</span>
                                        <span
                                            class="text-[10px] md:text-[10px] font-black text-primary">{{ $stats['total_izin'] }}</span>
                                    </div>
                                    <div class="flex items-center gap-2">
                                        <div class="w-2 h-2 rounded-full bg-warning"></div>
                                        <span
                                            class="text-[9px] md:text-[10px] font-black uppercase tracking-widest opacity-40">TELAT:</span>
                                        <span
                                            class="text-[10px] md:text-[10px] font-black text-warning">{{ $stats['total_telat'] }}</span>
                                    </div>
                                    <div class="flex items-center gap-2">
                                        <div class="w-2 h-2 rounded-full bg-secondary"></div>
                                        <span
                                            class="text-[9px] md:text-[10px] font-black uppercase tracking-widest opacity-40">MAKS. KONSUMSI:</span>
                                        <span class="text-[10px] md:text-[10px] font-black text-secondary">
                                            {{ $stats['maksimal_konsumsi'] }}
                                            @if (!$stats['konsumsi_sublabel'])
                                                <span class="opacity-60 font-bold">(S:{{ $stats['maksimal_siang'] }} M:{{ $stats['maksimal_malam'] }})</span>
                                            @endif
                                        </span>
                                    </div>
                                    <div class="flex items-center gap-2">
                                        <div class="w-2 h-2 rounded-full bg-accent"></div>
                                        <span
                                            class="text-[9px] md:text-[10px] font-black uppercase tracking-widest opacity-40">RIIL KONSUMSI:</span>
                                        <span class="text-[10px] md:text-[10px] font-black text-accent">
                                            {{ $stats['riil_konsumsi'] }}
                                            @if (!$stats['konsumsi_sublabel'])
                                                <span class="opacity-60 font-bold">(S:{{ $stats['riil_siang'] }} M:{{ $stats['riil_malam'] }})</span>
                                            @endif
                                        </span>
                                    </div>
                                </div>
                                <a href="{{ route('absensi') }}"
                                    class="btn btn-sm btn-neutral btn-block text-[10px] font-black uppercase tracking-widest gap-2">
                                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"
                                        stroke-width="2" stroke="currentColor" class="size-3">
                                        <path stroke-linecap="round" stroke-linejoin="round"
                                            d="M2.036 12.322a1.012 1.012 0 010-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178z" />
                                        <path stroke-linecap="round" stroke-linejoin="round"
                                            d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                    </svg>
                                    Lihat Semua Data Monitoring
                                </a>
                            </div>
                        @endif
                    @endif
                </div>
            </div>

            {{-- Monitoring Hub: Late & Absent --}}
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                {{-- Pegawai Terlambat --}}
                <div class="card bg-base-100 border border-base-200 overflow-hidden">
                    <div class="p-4 bg-warning/5 border-b border-base-200 flex items-center justify-between">
                        <div class="flex items-center gap-2 text-warning">
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"
                                stroke-width="2" stroke="currentColor" class="w-4 h-4">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                            <h3 class="text-xs font-black uppercase tracking-widest">Terlambat Hari Ini</h3>
                        </div>
                        <span
                            class="badge badge-warning badge-sm font-black text-white text-[10px]">{{ $latePersonnel->count() }}</span>
                    </div>
                    <div class="max-h-100 overflow-y-auto divide-y divide-base-200">
                        @forelse($latePersonnel as $late)
                            <div class="flex items-center gap-4 p-4 hover:bg-base-200/30 transition-colors">
                                <div class="avatar">
                                    <div class="mask mask-squircle w-12 h-12">
                                        @if ($late->personnel->foto)
                                            <img src="{{ asset('storage/' . $late->personnel->foto) }}" alt="{{ $late->personnel->name }}" class="w-full h-full object-cover" />
                                        @else
                                            <div class="w-full h-full bg-warning/20 text-warning flex items-center justify-center font-black text-xs uppercase select-none">
                                                {{ strtoupper(substr(trim($late->personnel->name ?? 'TR'), 0, 2)) }}
                                            </div>
                                        @endif
                                    </div>
                                </div>
                                <div class="flex-1 min-w-0">
                                    <div class="text-[11px] font-bold text-base-content truncate">
                                        {{ $late->personnel->name }}</div>
                                    <div
                                        class="text-[9px] font-bold text-base-content/40 uppercase truncate tracking-tighter">
                                        {{ $late->personnel->opd->singkatan }}</div>
                                </div>
                                <div class="flex-none text-right">
                                    <div class="text-xs font-black text-warning uppercase">
                                        {{ $late->jam_masuk?->format('H:i') }}</div>
                                    <div class="text-[8px] font-bold text-base-content/30 uppercase tracking-widest">
                                        Jam Masuk</div>
                                </div>
                            </div>
                        @empty
                            <div class="p-12 text-center">
                                <div class="opacity-20 text-xs uppercase font-black tracking-widest mb-1">Tidak
                                    Ada Keterlambatan</div>
                                <div class="text-[9px] font-bold text-base-content/30 uppercase">Semua staff hadir
                                    tepat waktu</div>
                            </div>
                        @endforelse
                    </div>
                </div>

                {{-- Belum Absen --}}
                <div class="card bg-base-100 border border-base-200 overflow-hidden">
                    <div class="p-4 bg-error/5 border-b border-base-200 flex items-center justify-between">
                        <div class="flex items-center gap-2 text-error">
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"
                                stroke-width="2" stroke="currentColor" class="w-4 h-4">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z" />
                            </svg>
                            <h3 class="text-xs font-black uppercase tracking-widest">Belum Absen Masuk</h3>
                        </div>
                        <span
                            class="badge badge-error badge-sm font-black text-white text-[10px]">{{ $absentPersonnel->count() }}</span>
                    </div>
                    <div class="max-h-100 overflow-y-auto divide-y divide-base-200">
                        @forelse($absentPersonnel as $absent)
                            <div class="flex items-center gap-4 p-4 hover:bg-base-200/30 transition-colors">
                                <div class="avatar">
                                    <div class="mask mask-squircle w-12 h-12">
                                        @if ($absent->personnel->foto)
                                            <img src="{{ asset('storage/' . $absent->personnel->foto) }}" alt="{{ $absent->personnel->name }}" class="w-full h-full object-cover" />
                                        @else
                                            <div class="w-full h-full bg-error/20 text-error flex items-center justify-center font-black text-xs uppercase select-none">
                                                {{ strtoupper(substr(trim($absent->personnel->name ?? 'TR'), 0, 2)) }}
                                            </div>
                                        @endif
                                    </div>
                                </div>
                                <div class="flex-1 min-w-0">
                                    <div class="text-[11px] font-bold text-base-content truncate">
                                        {{ $absent->personnel->name }}</div>
                                    <div
                                        class="text-[9px] font-bold text-base-content/40 uppercase truncate tracking-tighter">
                                        {{ $absent->personnel->opd->singkatan }}</div>
                                </div>
                                <div class="flex-none">
                                    <span
                                        class="badge badge-error badge-outline text-[8px] font-black uppercase px-2">{{ $absent->jadwal?->shift?->name ?? 'N/A' }}</span>
                                </div>
                            </div>
                        @empty
                            <div class="p-12 text-center">
                                <div class="opacity-20 text-xs uppercase font-black tracking-widest mb-1">Semua
                                    Telah Absen</div>
                                <div class="text-[9px] font-bold text-base-content/30 uppercase">Monitoring kehadiran
                                    lengkap</div>
                            </div>
                        @endforelse
                    </div>
                </div>
            </div>

        </div>

        {{-- Side Column (Right) --}}
        <div class="space-y-8">
            {{-- Quick Actions: Leave Approval --}}
            <div class="card bg-base-100 border border-base-200 overflow-hidden">
                <div class="p-4 bg-base-200/50 border-b border-base-200 flex items-center justify-between">
                    <h3 class="text-xs font-black text-base-content/70 uppercase tracking-widest">Aksi Cepat:
                        Cuti</h3>
                    @if ($stats['pending_leaves_count'] > 0)
                        <span
                            class="badge badge-error badge-xs font-black text-[8px]">{{ $stats['pending_leaves_count'] }}</span>
                    @endif
                </div>
                <div class="p-4 space-y-3">
                    @forelse($pendingLeaves as $leave)
                        <div class="flex flex-col p-3 rounded-xl bg-base-200/30 border border-base-200 group relative">
                            <div class="flex items-center justify-between mb-2">
                                <div class="flex flex-col">
                                    <span
                                        class="text-[11px] font-black text-base-content uppercase tracking-tight">{{ $leave->personnel->name }}</span>
                                    <span
                                        class="text-[9px] font-bold text-primary uppercase">{{ $leave->cuti->name }}</span>
                                </div>
                                <div class="flex items-center gap-1">
                                    <button wire:click="approveLeave({{ $leave->id }})"
                                        wire:target="approveLeave({{ $leave->id }})" wire:loading.attr="disabled"
                                        class="btn btn-square btn-xs btn-success rounded-lg hover:scale-110 transition-transform shadow-sm"
                                        title="Setujui">
                                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20"
                                            fill="currentColor" class="w-3 h-3">
                                            <path fill-rule="evenodd"
                                                d="M16.704 4.153a.75.75 0 01.143 1.052l-8 10.5a.75.75 0 01-1.127.075l-4.5-4.5a.75.75 0 011.06-1.06l3.894 3.893 7.48-9.817a.75.75 0 011.05-.143z"
                                                clip-rule="evenodd" />
                                        </svg>
                                    </button>
                                    <button wire:click="rejectLeave({{ $leave->id }})"
                                        wire:target="rejectLeave({{ $leave->id }})" wire:loading.attr="disabled"
                                        class="btn btn-square btn-xs btn-error rounded-lg hover:scale-110 transition-transform shadow-sm"
                                        title="Tolak">
                                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20"
                                            fill="currentColor" class="w-3 h-3">
                                            <path
                                                d="M6.28 5.22a.75.75 0 00-1.06 1.06L8.94 10l-3.72 3.72a.75.75 0 101.06 1.06L10 11.06l3.72 3.72a.75.75 0 101.06-1.06L11.06 10l3.72-3.72a.75.75 0 00-1.06-1.06L10 8.94 6.28 5.22z" />
                                        </svg>
                                    </button>
                                </div>
                            </div>
                            <div class="flex items-center gap-2 text-[9px] font-bold text-base-content/40 uppercase">
                                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"
                                    stroke-width="2" stroke="currentColor" class="w-3 h-3">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                        d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 012.25-2.25h13.5A2.25 2.25 0 0121 7.5v11.25m-18 0A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75m-18 0v-7.5A2.25 2.25 0 015.25 9h13.5A2.25 2.25 0 0121 11.25v7.5" />
                                </svg>
                                {{ $leave->tanggal_mulai->format('d/m') }} -
                                {{ $leave->tanggal_selesai->format('d/m') }}
                                <span>({{ $leave->tanggal_mulai->diffInDays($leave->tanggal_selesai) + 1 }}
                                    Hari)</span>
                            </div>
                        </div>
                    @empty
                        <div class="py-6 text-center">
                            <div
                                class="w-10 h-10 rounded-full bg-base-200 flex items-center justify-center mx-auto mb-2 opacity-20">
                                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"
                                    stroke-width="1.5" stroke="currentColor" class="w-5 h-5">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                        d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                            </div>
                            <p class="text-[10px] font-black text-base-content/20 uppercase tracking-widest">Antrian
                                Kosong</p>
                        </div>
                    @endforelse
                </div>
                @if ($stats['pending_leaves_count'] > 0)
                    <div class="p-3 bg-base-200/50 border-t border-base-200">
                        <a href="{{ route('permohonan-cuti') }}"
                            class="btn btn-ghost btn-xs btn-block text-[9px] font-black uppercase tracking-widest opacity-60 hover:opacity-100">
                            Kelola Semua Permohonan
                        </a>
                    </div>
                @endif
            </div>

            {{-- Kinerja Analytics --}}
            <div class="card bg-base-100 border border-base-200 p-6 space-y-4">
                <h3 class="text-xs font-black text-base-content/50 uppercase tracking-widest">Kinerja Attendance
                </h3>
                <div class="flex items-center justify-between">
                    <span class="text-xs font-bold text-base-content/70">Kehadiran Hari Ini</span>
                    <span class="text-sm font-black text-primary">{{ $stats['hadir_percentage'] }}%</span>
                </div>
                <progress class="progress progress-primary w-full h-1.5" value="{{ $stats['hadir_percentage'] }}"
                    max="100"></progress>

                <div class="grid grid-cols-3 gap-3 pt-2">
                    <div class="p-3 bg-base-200/50 rounded-xl border border-base-200 flex flex-col justify-between">
                        <span
                            class="block text-[8px] font-black text-base-content/40 uppercase tracking-widest mb-0.5">Hadir</span>
                        <span class="text-lg font-black text-success">{{ $stats['total_hadir'] }}</span>
                    </div>
                    <div class="p-3 bg-base-200/50 rounded-xl border border-base-200 flex flex-col justify-between">
                        <span
                            class="block text-[8px] font-black text-base-content/40 uppercase tracking-widest mb-0.5">Alpa</span>
                        <span class="text-lg font-black text-error">{{ $stats['total_alpa'] }}</span>
                    </div>
                    <div class="p-3 bg-base-200/50 rounded-xl border border-base-200 flex flex-col justify-between">
                        <span
                            class="block text-[8px] font-black text-base-content/40 uppercase tracking-widest mb-0.5">IZIN
                            / SAKIT / CUTI</span>
                        <span class="text-lg font-black text-info">{{ $stats['total_izin'] }}</span>
                    </div>
                </div>
            </div>

            {{-- APK Info Card --}}
            <div class="card bg-primary text-primary-content p-6 relative overflow-hidden group">
                <div
                    class="absolute -right-4 -bottom-4 opacity-10 group-hover:scale-110 transition-transform duration-700">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5"
                        stroke="currentColor" class="w-32 h-32">
                        <rect x="5" y="2" width="14" height="20" rx="2" ry="2" />
                        <line x1="12" y1="18" x2="12.01" y2="18" />
                    </svg>
                </div>
                <div class="relative z-10 flex flex-col h-full">
                    <div class="flex items-center gap-2 mb-3">
                        <span
                            class="badge badge-white/20 text-base-content border-none text-[10px] font-black uppercase">{{ $apkInfo['version'] }}</span>
                        <span class="text-[10px] font-bold uppercase tracking-widest opacity-70">
                            {{ $apkInfo['release_date'] ?? 'Update Tersedia' }}
                        </span>
                    </div>

                    <h3 class="text-lg font-black uppercase tracking-tighter leading-tight mb-2">
                        {{ $apkInfo['description'] }}
                    </h3>

                    @if ($apkInfo['whats_new'])
                        @php
                            $whats_new = is_string($apkInfo['whats_new'])
                                ? json_decode($apkInfo['whats_new'], true)
                                : $apkInfo['whats_new'];
                        @endphp
                        @if (is_array($whats_new))
                            <div class="space-y-1.5 mb-4">
                                @foreach ($whats_new as $line)
                                    @if (trim($line))
                                        <div class="flex items-start gap-2 opacity-80">
                                            <svg xmlns="http://www.w3.org/2000/svg" class="size-3 shrink-0 mt-0.5"
                                                viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                                stroke-width="3" stroke-linecap="round" stroke-linejoin="round">
                                                <polyline points="20 6 9 17 4 12" />
                                            </svg>
                                            <p class="text-[10px] font-medium uppercase leading-tight">
                                                {{ trim($line) }}</p>
                                        </div>
                                    @endif
                                @endforeach
                            </div>
                        @endif
                    @endif

                    @if ($apkInfo['optional_message'])
                        <p class="text-[10px] font-medium opacity-70 italic mb-4 leading-relaxed">
                            "{{ $apkInfo['optional_message'] }}"
                        </p>
                    @endif

                    <div class="mt-auto">
                        @can('download-apk')
                            <a href="{{ route('pengaturan.download-apk') }}" target="_blank"
                                class="btn btn-sm bg-white text-primary hover:bg-white/90 border-none text-[10px] font-black uppercase tracking-widest">
                                <svg xmlns="http://www.w3.org/2000/svg" class="size-4 mr-1.5" viewBox="0 0 24 24"
                                    fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"
                                    stroke-linejoin="round">
                                    <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4" />
                                    <polyline points="7 10 12 15 17 10" />
                                    <line x1="12" y1="15" x2="12" y2="3" />
                                </svg>
                                Download APK
                            </a>
                        @else
                            <div class="text-[9px] font-bold uppercase opacity-50 flex items-center gap-1.5">
                                <svg xmlns="http://www.w3.org/2000/svg" class="size-3" viewBox="0 0 24 24"
                                    fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"
                                    stroke-linejoin="round">
                                    <rect x="3" y="11" width="18" height="11" rx="2" ry="2" />
                                    <path d="M7 11V7a5 5 0 0 1 10 0v4" />
                                </svg>
                                Hubungi Admin untuk Izin Download
                            </div>
                        @endcan
                    </div>
                </div>
            </div>
        </div>
    </div>
    <livewire:admin::absensi-edit-modal />
</div>
