@extends('layouts.app')

@php
    $currentUser = auth()->user();
    $isAdmin = $currentUser?->isAdmin() ?? false;
    $isDokterCetak = $currentUser?->isDokter() ?? false;
    $rawNamaUser = trim($currentUser?->nama ?? '');

    $defaultDokterNama = $currentUser?->nama_gelar ?? $currentUser?->name ?? 'Dokter Pemeriksa';
    $defaultDokterSip = $currentUser?->sip ?? 'SIP. -';
@endphp

@push('styles')
<style>
@media print {
    body, html {
        margin: 0 !important;
        padding: 0 !important;
        background: #ffffff !important;
        height: auto !important;
        overflow: visible !important;
    }
    .h-screen, .overflow-hidden {
        height: auto !important;
        overflow: visible !important;
    }
    .lg\:ms-56 {
        margin-left: 0 !important;
    }
    /* Sembunyikan semua navigasi & elemen web */
    #sidebar, header, nav, .no-print, aside, div[role="dialog"], [role="alert"] {
        display: none !important;
    }
    main {
        padding: 0 !important;
        margin: 0 !important;
        overflow: visible !important;
        display: block !important;
        background: #ffffff !important;
    }
    /* Tampilkan hanya lembar resep */
    .print-only {
        display: block !important;
        position: relative !important;
        width: 135mm !important;
        padding: 6mm 8mm !important;
        margin: 0 auto !important;
        background: #ffffff !important;
        color: #000000 !important;
        box-shadow: none !important;
        border: none !important;
        font-family: 'Times New Roman', Times, serif !important;
    }
    @page {
        size: auto;
        margin: 5mm;
    }
}
.print-only {
    display: none;
}
</style>
@endpush

@section('content')
<div x-data="showPrbPage()">
<div class="no-print">
<header class="mb-8 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
    <div class="flex items-center gap-x-4">
        <a href="{{ route('admin.prb.index') }}" class="inline-flex justify-center items-center size-10 text-sm font-semibold rounded-lg border border-gray-200 bg-white text-gray-800 shadow-sm hover:bg-gray-50 disabled:opacity-50 disabled:pointer-events-none transition-colors" title="Kembali ke Data Pasien PRB">
            <svg class="flex-shrink-0 size-4" xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m15 18-6-6 6-6"/></svg>
        </a>
        <div>
            <h1 class="block text-2xl font-bold text-gray-800 sm:text-3xl">Detail Pasien PRB</h1>
            <p class="mt-1 text-sm text-gray-600">Profil pasien dan riwayat pengambilan obat PRB.</p>
        </div>
    </div>
    @if(auth()->user()?->canKelolaPasien())
    <div class="sm:ms-auto flex items-center gap-2" x-data="{ toggleStatusModalOpen: false, editPasienModalOpen: @json($errors->any()), deletePasienModalOpen: false, moreOpen: false }">
        <button type="button" @click="editPasienModalOpen = true" class="py-2 px-3.5 inline-flex items-center gap-x-2 text-sm font-semibold rounded-lg border border-gray-200 bg-white text-gray-800 shadow-sm hover:bg-gray-50 transition-colors cursor-pointer">
            <svg class="shrink-0 size-4 text-gray-500" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L10.582 16.07a4.5 4.5 0 0 1-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 0 1 1.13-1.897l8.932-8.931Zm0 0L19.5 7.125M18 14v4.75A2.25 2.25 0 0 1 15.75 21H5.25A2.25 2.25 0 0 1 3 18.75V8.25A2.25 2.25 0 0 1 5.25 6H10" />
            </svg>
            Edit Profil Pasien
        </button>

        <div class="relative" @click.outside="moreOpen = false" @keydown.escape.window="moreOpen = false">
            <button type="button" @click="moreOpen = !moreOpen" class="py-2 px-3.5 inline-flex items-center gap-x-1.5 text-sm font-semibold rounded-lg border border-gray-200 bg-white text-gray-800 shadow-sm hover:bg-gray-50 transition-colors cursor-pointer" aria-haspopup="menu" :aria-expanded="moreOpen">
                <span>Lainnya</span>
                <svg class="shrink-0 size-4 text-gray-500 transition-transform duration-150" :class="moreOpen ? 'rotate-180' : ''" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5" />
                </svg>
            </button>

            <div x-show="moreOpen"
                 x-transition.opacity.duration.150ms
                 style="display: none;"
                 role="menu"
                 class="absolute right-0 mt-1.5 w-56 rounded-xl bg-white border border-gray-200 shadow-lg py-1.5 z-30">
                <button type="button" @click="moreOpen = false; toggleStatusModalOpen = true" role="menuitem" class="w-full text-left px-3.5 py-2 text-sm text-gray-700 hover:bg-gray-50 flex items-center gap-2.5 transition-colors cursor-pointer">
                    <svg class="shrink-0 size-4 text-gray-400" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12.22 2h-.44a2 2 0 0 0-2 2v.18a2 2 0 0 1-1 1.73l-.43.25a2 2 0 0 1-1 0l-.15-.08a2 2 0 0 0-2.73.73l-.22.38a2 2 0 0 0 .73 2.73l.15.1a2 2 0 0 1 1 1.72v.51a2 2 0 0 1-1 1.74l-.15.09a2 2 0 0 0-.73 2.73l.22.38a2 2 0 0 0 2.73.73l.15-.08a2 2 0 0 1 2 0l.43.25a2 2 0 0 1 1 1.73V20a2 2 0 0 0 2 2h.44a2 2 0 0 0 2-2v-.18a2 2 0 0 1 1-1.73l.43-.25a2 2 0 0 1 2 0l.15.08a2 2 0 0 0 2.73-.73l.22-.39a2 2 0 0 0-.73-2.73l-.15-.08a2 2 0 0 1-1-1.74v-.5a2 2 0 0 1 1-1.74l.15-.09a2 2 0 0 0 .73-2.73l-.22-.38a2 2 0 0 0-2.73-.73l-.15.08a2 2 0 0 1-2 0l-.43-.25a2 2 0 0 1-1-1.73V4a2 2 0 0 0-2-2z"/><circle cx="12" cy="12" r="3"/></svg>
                    <span>{{ $prb->status_keaktifan == 'aktif' ? 'Nonaktifkan Pasien' : 'Aktifkan Pasien' }}</span>
                </button>

                @if(auth()->user()?->isAdmin() && !auth()->user()?->isDokter())
                    <form action="{{ route('admin.prb.toggle-early-pickup', $prb->id) }}" method="POST">
                        @csrf
                        @method('PUT')
                        <button type="submit" role="menuitem" class="w-full text-left px-3.5 py-2 text-sm {{ $prb->allow_early_pickup ? 'text-amber-700 font-semibold hover:bg-amber-50' : 'text-gray-700 hover:bg-gray-50' }} flex items-center gap-2.5 transition-colors cursor-pointer">
                            @if($prb->allow_early_pickup)
                                <svg class="shrink-0 size-4 text-amber-600" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 10.5V6.75a4.5 4.5 0 1 1 9 0v3.75M3.75 21.75h10.5a2.25 2.25 0 0 0 2.25-2.25v-6.75a2.25 2.25 0 0 0-2.25-2.25H3.75a2.25 2.25 0 0 0-2.25 2.25v6.75a2.25 2.25 0 0 0 2.25 2.25Z" /></svg>
                                <span>Nonaktifkan Izin Darurat</span>
                            @else
                                <svg class="shrink-0 size-4 text-gray-400" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 1 0-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 0 0 2.25-2.25v-6.75a2.25 2.25 0 0 0-2.25-2.25H6.75a2.25 2.25 0 0 0-2.25 2.25v6.75a2.25 2.25 0 0 0 2.25 2.25Z" /></svg>
                                <span>Buka Izin Darurat</span>
                            @endif
                        </button>
                    </form>

                    <div class="my-1 border-t border-gray-100"></div>

                    <button type="button" @click="moreOpen = false; deletePasienModalOpen = true" role="menuitem" class="w-full text-left px-3.5 py-2 text-sm text-red-600 hover:bg-red-50 flex items-center gap-2.5 transition-colors cursor-pointer">
                        <svg class="shrink-0 size-4 text-red-500" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 6h18"/><path d="M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6"/><path d="M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2"/><line x1="10" x2="10" y1="11" y2="17"/><line x1="14" x2="14" y1="11" y2="17"/></svg>
                        <span>Hapus Pasien</span>
                    </button>
                @endif
            </div>
        </div>

        @include('admin.pasien._modal_edit', ['pasien' => $prb->pasien])

        <!-- Toggle Status Modal (Alpine.js) -->
        <template x-teleport="body">
            <div x-show="toggleStatusModalOpen" class="fixed inset-0 overflow-y-auto" aria-labelledby="modal-title" role="dialog" aria-modal="true" style="display: none; z-index: 9999;">
                <div class="fixed inset-0 transition-opacity" aria-hidden="true" style="background-color: rgba(0,0,0,0.5);"></div>
                <div class="fixed" style="top: 50%; left: 50%; transform: translate(-50%, -50%); width: 100%; max-width: 32rem; padding: 1rem; z-index: 10000;">
                    <div x-show="toggleStatusModalOpen" 
                         x-transition:enter="ease-out duration-300" x-transition:enter-start="opacity-0 scale-95" x-transition:enter-end="opacity-100 scale-100" x-transition:leave="ease-in duration-200" x-transition:leave-start="opacity-100 scale-100" x-transition:leave-end="opacity-0 scale-95"
                         class="w-full text-left overflow-hidden shadow-xl transform transition-all" style="background-color: #ffffff; border-radius: 0.75rem;">
                        
                        <div class="p-6 sm:p-10 text-center">
                            <span class="mb-4 inline-flex justify-center items-center size-[62px] rounded-full border-4" style="border-color: #fef3c7; background-color: #fde68a; color: #d97706;">
                                <svg class="size-6" xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3Z"/><path d="M12 9v4"/><path d="M12 17h.01"/></svg>
                            </span>
                            <h3 class="mb-2 text-xl font-bold" id="modal-title" style="color: #1f2937;">
                                Konfirmasi Perubahan Status
                            </h3>
                            <p class="text-sm whitespace-normal" style="color: #6b7280;">
                                Apakah Anda yakin ingin <strong>{{ $prb->status_keaktifan == 'aktif' ? 'MENONAKTIFKAN' : 'MENGAKTIFKAN KEMBALI' }}</strong> status PRB atas nama pasien {{ $prb->pasien->nama }}?
                                @if($prb->status_keaktifan == 'aktif')
                                    <br><br>Pasien yang nonaktif tidak akan muncul lagi di Dashboard Pengingat WA.
                                @endif
                            </p>
                            
                            <div class="mt-6 flex justify-center gap-x-4">
                                <button type="button" @click="toggleStatusModalOpen = false" class="py-2.5 px-4 inline-flex items-center gap-x-2 text-sm font-medium rounded-lg border shadow-sm transition-colors cursor-pointer" style="background-color: #ffffff; border-color: #e5e7eb; color: #1f2937;">
                                    Batal
                                </button>
                                <form action="{{ route('admin.prb.toggle-status', $prb->id) }}" method="POST" class="inline">
                                    @csrf
                                    @method('PUT')
                                    <button type="submit" class="py-2.5 px-4 inline-flex items-center gap-x-2 text-sm font-semibold rounded-lg border border-transparent transition-colors cursor-pointer" style="background-color: #d97706; color: #ffffff;">
                                        Ya, {{ $prb->status_keaktifan == 'aktif' ? 'Nonaktifkan' : 'Aktifkan' }}
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </template>

        @if(auth()->user()?->isAdmin())
        <!-- Delete Pasien Modal (Alpine.js) -->
        <template x-teleport="body">
            <div x-show="deletePasienModalOpen" class="fixed inset-0 overflow-y-auto" aria-labelledby="modal-title-del" role="dialog" aria-modal="true" style="display: none; z-index: 9999;">
                <div class="fixed inset-0 transition-opacity" aria-hidden="true" style="background-color: rgba(0,0,0,0.5);" @click="deletePasienModalOpen = false"></div>
                <div class="fixed" style="top: 50%; left: 50%; transform: translate(-50%, -50%); width: 100%; max-width: 32rem; padding: 1rem; z-index: 10000;">
                    <div x-show="deletePasienModalOpen" 
                         x-transition:enter="ease-out duration-300" x-transition:enter-start="opacity-0 scale-95" x-transition:enter-end="opacity-100 scale-100" x-transition:leave="ease-in duration-200" x-transition:leave-start="opacity-100 scale-100" x-transition:leave-end="opacity-0 scale-95"
                         class="w-full text-left overflow-hidden shadow-xl transform transition-all" style="background-color: #ffffff; border-radius: 0.75rem;">
                        
                        <div class="p-6 sm:p-10 text-center">
                            <span class="mb-4 inline-flex justify-center items-center size-[62px] rounded-full border-4" style="border-color: #fef2f2; background-color: #fee2e2; color: #ef4444;">
                                <svg class="size-6" xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" viewBox="0 0 16 16">
                                    <path d="M8.982 1.566a1.13 1.13 0 0 0-1.96 0L.165 13.233c-.457.778.091 1.767.98 1.767h13.713c.889 0 1.438-.99.98-1.767L8.982 1.566zM8 5c.535 0 .954.462.9.995l-.35 3.507a.552.552 0 0 1-1.1 0L7.1 5.995A.905.905 0 0 1 8 5zm.002 6a1 1 0 1 1 0 2 1 1 0 0 1 0-2z"/>
                                </svg>
                            </span>
                            <h3 class="mb-2 text-xl font-bold" id="modal-title-del" style="color: #1f2937;">
                                Hapus Data Pasien PRB?
                            </h3>
                            <p class="text-sm whitespace-normal" style="color: #6b7280;">
                                Anda akan menghapus data pasien PRB <strong>{{ $prb->pasien->nama }}</strong> (NIK: {{ $prb->pasien->nik ?? '-' }}). Seluruh riwayat pengambilan obat PRB pasien ini juga akan terhapus. Tindakan ini tidak dapat dibatalkan.
                            </p>
                            
                            <div class="mt-6 flex justify-center gap-x-4">
                                <button type="button" @click="deletePasienModalOpen = false" class="py-2.5 px-4 inline-flex items-center gap-x-2 text-sm font-medium rounded-lg border shadow-sm transition-colors cursor-pointer" style="background-color: #ffffff; border-color: #e5e7eb; color: #1f2937;">
                                    Batal
                                </button>
                                <form action="{{ route('admin.prb.destroy', $prb->id) }}" method="POST" class="inline">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="py-2.5 px-4 inline-flex items-center gap-x-2 text-sm font-semibold rounded-lg border border-transparent transition-colors cursor-pointer" style="background-color: #dc2626; color: #ffffff;">
                                        Ya, Hapus Pasien
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </template>
        @endif
    </div>
    @endif
</header>

@if($prb->allow_early_pickup)
<div class="mb-6 p-4 rounded-xl bg-amber-50 border border-amber-300 text-amber-900 text-xs sm:text-sm flex items-center justify-between gap-3">
    <div class="flex items-center gap-2.5">
        <svg class="size-5 text-amber-600 shrink-0" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor">
            <path fill-rule="evenodd" d="M8.485 2.495c.673-1.167 2.357-1.167 3.03 0l6.28 10.875c.673 1.167-.17 2.625-1.516 2.625H3.72c-1.347 0-2.189-1.458-1.515-2.625L8.485 2.495ZM10 5a.75.75 0 0 1 .75.75v3.5a.75.75 0 0 1-1.5 0v-3.5A.75.75 0 0 1 10 5Zm0 9a1 1 0 1 0 0-2 1 1 0 0 0 0 2Z" clip-rule="evenodd" />
        </svg>
        <span><strong>Izin Darurat (Ambil Lebih Awal) Aktif:</strong> Dokter diperbolehkan mencatat pengambilan obat untuk pasien ini meskipun belum masuk H-1 jatuh tempo. Jangan lupa nonaktifkan kembali setelah selesai.</span>
    </div>
</div>
@endif

<div class="space-y-5">
    <!-- Profil Pasien (Ringkas & Bersih) -->
    <div class="bg-white border border-gray-200 rounded-xl shadow-sm">
        <div class="px-5 py-3 border-b border-gray-100 flex flex-wrap items-center justify-between gap-2">
            <div class="flex items-center gap-2.5 min-w-0">
                <h3 class="text-base font-bold text-gray-900 truncate">{{ $prb->pasien->nama }}</h3>
                @if($prb->status_keaktifan == 'aktif')
                    <span class="py-0.5 px-2 rounded text-[11px] font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">Aktif</span>
                @else
                    <span class="py-0.5 px-2 rounded text-[11px] font-semibold bg-gray-100 text-gray-600 border border-gray-200">Tidak Aktif</span>
                @endif
            </div>

            @if(isset($diagnosaGroups) && $diagnosaGroups->count() === 1)
                @php $singleDg = $diagnosaGroups->first(); @endphp
                <span class="text-xs text-gray-600">
                    @if(!empty($singleDg['kode']))
                        <span class="font-mono font-semibold text-teal-800">{{ $singleDg['kode'] }}</span>
                        <span class="text-gray-300 mx-1">&middot;</span>
                    @endif
                    <span>{{ $singleDg['diagnosa'] ?? $singleDg['label'] ?? '-' }}</span>
                </span>
            @elseif((!isset($diagnosaGroups) || $diagnosaGroups->isEmpty()) && $prb->diagnosa)
                <span class="text-xs font-medium text-gray-600">{{ $prb->diagnosa }}</span>
            @endif
        </div>

        <div class="px-5 py-3">
            <dl class="flex flex-wrap items-start justify-between gap-x-8 gap-y-2.5 text-xs">
                <div>
                    <dt class="text-gray-400">NIK</dt>
                    <dd class="font-semibold text-gray-800 mt-0.5 font-mono whitespace-nowrap">{{ $prb->pasien->nik }}</dd>
                </div>
                <div>
                    <dt class="text-gray-400">No. BPJS</dt>
                    <dd class="font-semibold text-gray-800 mt-0.5 font-mono whitespace-nowrap">{{ $prb->pasien->no_bpjs ?? '-' }}</dd>
                </div>
                <div>
                    <dt class="text-gray-400">No. RM</dt>
                    <dd class="font-semibold text-gray-800 mt-0.5 whitespace-nowrap">{{ $prb->pasien->no_rm ?? '-' }}</dd>
                </div>
                <div>
                    <dt class="text-gray-400">No. HP</dt>
                    <dd class="font-semibold text-gray-800 mt-0.5 whitespace-nowrap">
                        @if($prb->pasien->no_hp)
                            <a href="https://wa.me/{{ $prb->pasien->no_hp }}" target="_blank" class="text-blue-600 hover:underline">{{ $prb->pasien->no_hp }}</a>
                        @else
                            -
                        @endif
                    </dd>
                </div>
                <div>
                    <dt class="text-gray-400">Tgl Terdaftar</dt>
                    <dd class="font-semibold text-gray-800 mt-0.5 whitespace-nowrap">{{ \Carbon\Carbon::parse($prb->tanggal_terdaftar)->translatedFormat('d M Y') }}</dd>
                </div>
            </dl>
        </div>
    </div>

    <!-- Riwayat Section -->
    @php
        $isPureAdmin = (auth()->user()?->isAdmin() ?? false) && ! (auth()->user()?->isDokter() ?? false);

        $availableYears = $riwayat
            ->map(function ($item) {
                $dt = $item->tanggal_diambil ?: $item->tanggal_jatuh_tempo;

                return $dt ? \Carbon\Carbon::parse($dt)->format('Y') : null;
            })
            ->filter()
            ->unique()
            ->sortDesc()
            ->values();

        // Hitung tanggal kunjungan sebelumnya per diagnosa secara kronologis
        $prevVisitMap = [];
        foreach ($riwayat->groupBy(fn ($item) => $item->diagnosa_group_key) as $groupItems) {
            $chronological = $groupItems->sort(function ($a, $b): int {
                $dateA = ($a->tanggal_diambil ?: $a->tanggal_jatuh_tempo)?->toDateString() ?? '';
                $dateB = ($b->tanggal_diambil ?: $b->tanggal_jatuh_tempo)?->toDateString() ?? '';
                if ($dateA !== $dateB) {
                    return $dateA <=> $dateB;
                }

                return $a->id <=> $b->id;
            })->values();

            $lastTakenDate = null;
            foreach ($chronological as $item) {
                $prevVisitMap[$item->id] = $lastTakenDate;
                if (! empty($item->tanggal_diambil)) {
                    $lastTakenDate = \Carbon\Carbon::parse($item->tanggal_diambil)->translatedFormat('d M Y');
                }
            }
        }

        $riwayatFilterMeta = $riwayat->map(function ($item) {
            $dt = $item->tanggal_diambil ?: $item->tanggal_jatuh_tempo;

            return [
                'id' => (int) $item->id,
                'diag' => (string) $item->diagnosa_group_key,
                'year' => $dt ? \Carbon\Carbon::parse($dt)->format('Y') : '',
            ];
        })->values()->all();
    @endphp
    <div x-data="{
             activeDiagnosa: 'semua',
             activeYear: 'semua',
             perPage: 10,
             currentPage: 1,
             selectedIds: [],
             bulkDeleteModalOpen: false,
             filterMeta: @js($riwayatFilterMeta),
             detailModalOpen: false,
             detailData: null,
             get filteredIds() {
                 return this.filterMeta
                     .filter(row => (this.activeDiagnosa === 'semua' || row.diag === this.activeDiagnosa)
                         && (this.activeYear === 'semua' || row.year === this.activeYear))
                     .map(row => row.id);
             },
             get totalPages() {
                 return Math.max(1, Math.ceil(this.filteredIds.length / this.perPage));
             },
             get pagedIds() {
                 const start = (this.currentPage - 1) * this.perPage;
                 return this.filteredIds.slice(start, start + this.perPage);
             },
             get pageStart() {
                 return this.filteredIds.length === 0 ? 0 : ((this.currentPage - 1) * this.perPage) + 1;
             },
             get pageEnd() {
                 return Math.min(this.currentPage * this.perPage, this.filteredIds.length);
             },
             isRowVisible(id) {
                 return this.pagedIds.includes(id);
             },
             prevPage() {
                 if (this.currentPage > 1) {
                     this.currentPage--;
                     this.clearSelection();
                 }
             },
             nextPage() {
                 if (this.currentPage < this.totalPages) {
                     this.currentPage++;
                     this.clearSelection();
                 }
             },
             get isAllVisibleSelected() {
                 const vis = this.pagedIds;
                 return vis.length > 0 && vis.every(id => this.selectedIds.includes(id));
             },
             toggleSelectAll() {
                 if (this.isAllVisibleSelected) {
                     this.selectedIds = [];
                 } else {
                     this.selectedIds = [...this.pagedIds];
                 }
             },
             toggleSelect(id) {
                 if (this.selectedIds.includes(id)) {
                     this.selectedIds = this.selectedIds.filter(item => item !== id);
                 } else {
                     this.selectedIds = [...this.selectedIds, id];
                 }
             },
             clearSelection() {
                 this.selectedIds = [];
             },
             openDetail(payload) {
                 this.detailData = payload;
                 this.detailModalOpen = true;
             },
             closeDetail() {
                 this.detailModalOpen = false;
             }
         }"
         x-init="$watch('activeDiagnosa', () => { currentPage = 1; clearSelection(); }); $watch('activeYear', () => { currentPage = 1; clearSelection(); }); $watch('perPage', () => { currentPage = 1; clearSelection(); });">
        <div class="bg-white border border-gray-200 rounded-xl shadow-sm overflow-hidden">
            <!-- Header Tabel -->
            <div class="px-5 py-3.5 border-b border-gray-200 flex items-center justify-between gap-3">
                <h2 class="text-base font-bold text-gray-800">Riwayat Pengambilan Obat</h2>
                @if(auth()->user()?->canCatatPengambilan($prb))
                <a href="{{ route('admin.prb.riwayat.create', $prb->id) }}" class="py-2 px-3.5 inline-flex items-center gap-x-2 text-xs font-semibold rounded-lg border border-transparent bg-blue-600 text-white hover:bg-blue-700 shrink-0 shadow-2xs">
                    + Catat Pengambilan
                </a>
                @endif
            </div>

            <!-- Toolbar Filter Program & Tahun (1 baris lega) -->
            @if((isset($diagnosaGroups) && $diagnosaGroups->count() > 1) || $availableYears->count() > 1)
                <div class="px-5 py-2.5 bg-slate-50 border-b border-gray-200 flex flex-col sm:flex-row sm:items-center justify-between gap-2.5">
                    <div class="flex flex-wrap items-center gap-1.5">
                        @if(isset($diagnosaGroups) && $diagnosaGroups->count() > 1)
                            <span class="text-[11px] font-semibold text-gray-500 me-1">Program:</span>
                            <button type="button"
                                @click="activeDiagnosa = 'semua'"
                                :class="activeDiagnosa === 'semua' ? 'bg-blue-600 text-white font-semibold' : 'bg-white text-gray-700 border border-gray-200 hover:bg-gray-100 font-medium'"
                                class="px-2.5 py-1 rounded-lg text-[11px] transition-colors inline-flex items-center gap-1">
                                <span>Semua</span>
                                <span class="px-1.5 rounded-full text-[10px]" :class="activeDiagnosa === 'semua' ? 'bg-blue-800 text-blue-100' : 'bg-gray-100 text-gray-700'">{{ $riwayat->count() }}</span>
                            </button>
                            @foreach($diagnosaGroups as $group)
                                <button type="button"
                                    @click="activeDiagnosa = '{{ $group['key'] }}'"
                                    :class="activeDiagnosa === '{{ $group['key'] }}' ? 'bg-teal-600 text-white font-semibold' : 'bg-white text-teal-800 border border-teal-200 hover:bg-teal-50 font-medium'"
                                    class="px-2.5 py-1 rounded-lg text-[11px] transition-colors inline-flex items-center gap-1">
                                    @if(!empty($group['kode']))
                                        <span class="font-mono font-bold text-[10px]">{{ $group['kode'] }}</span>
                                    @endif
                                    <span>{{ $group['diagnosa'] ?? $group['label'] }}</span>
                                    <span class="px-1.5 rounded-full text-[10px]" :class="activeDiagnosa === '{{ $group['key'] }}' ? 'bg-teal-800 text-teal-100' : 'bg-teal-100 text-teal-800'">{{ $group['count'] }}</span>
                                </button>
                            @endforeach
                        @endif
                    </div>

                    @if($availableYears->count() > 1)
                        <div class="flex items-center gap-1.5 shrink-0 self-start sm:self-auto">
                            <label for="filter_tahun_riwayat" class="text-[11px] font-semibold text-gray-500">Tahun:</label>
                            <select id="filter_tahun_riwayat" x-model="activeYear"
                                    class="py-1 px-2.5 text-[11px] font-semibold rounded-lg border border-gray-200 bg-white text-gray-700 focus:border-blue-500 focus:ring-blue-500">
                                <option value="semua">Semua Tahun</option>
                                @foreach($availableYears as $yr)
                                    <option value="{{ $yr }}">{{ $yr }}</option>
                                @endforeach
                            </select>
                        </div>
                    @endif
                </div>
            @endif

            @if($isPureAdmin && $riwayat->isNotEmpty())
                <div x-show="selectedIds.length > 0"
                     x-transition
                     style="display: none;"
                     class="px-5 py-2.5 bg-red-50 border-b border-red-200 flex items-center justify-between gap-3">
                    <div class="text-xs font-semibold text-red-800">
                        <span x-text="selectedIds.length"></span> riwayat dipilih
                    </div>
                    <div class="flex items-center gap-2">
                        <button type="button" @click="clearSelection()" class="py-1 px-2.5 rounded-lg text-xs font-medium bg-white text-gray-700 border border-gray-200 hover:bg-gray-100 transition-colors">
                            Batal
                        </button>
                        <button type="button" @click="bulkDeleteModalOpen = true" class="py-1 px-3 rounded-lg text-xs font-semibold bg-red-600 text-white hover:bg-red-700 transition-colors">
                            Hapus Terpilih (<span x-text="selectedIds.length"></span>)
                        </button>
                    </div>
                </div>
            @endif

            <!-- Tabel Bersih 6 Kolom (detail lengkap di pop-up Detail) -->
            @if($riwayat->isNotEmpty())
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 text-left text-xs">
                        <thead class="bg-gray-50 text-[10.5px] font-bold uppercase tracking-wider text-gray-500">
                            <tr>
                                @if($isPureAdmin)
                                    <th class="py-3 ps-4 pe-1 w-10">
                                        <input type="checkbox"
                                               :checked="isAllVisibleSelected"
                                               @change="toggleSelectAll()"
                                               class="size-4 rounded border-gray-300 text-red-600 focus:ring-red-500 cursor-pointer"
                                               title="Pilih semua baris yang tampil">
                                    </th>
                                @endif
                                <th class="py-3 px-4 whitespace-nowrap">Kunjungan Sebelumnya</th>
                                <th class="py-3 px-4 whitespace-nowrap">Jatuh Tempo</th>
                                <th class="py-3 px-4 whitespace-nowrap">Tgl Diambil</th>
                                <th class="py-3 px-4 whitespace-nowrap">Diagnosa</th>
                                <th class="py-3 px-4 text-center whitespace-nowrap">Obat</th>
                                <th class="py-3 px-4 whitespace-nowrap">Status</th>
                                <th class="py-3 px-4 text-right whitespace-nowrap">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 bg-white">
                            @foreach($riwayat as $r)
                                @php
                                    $isPending = $r->obatPrb->count() === 0 && empty($r->tanggal_diambil);
                                    $rowYear = ($r->tanggal_diambil ?: $r->tanggal_jatuh_tempo)
                                        ? \Carbon\Carbon::parse($r->tanggal_diambil ?: $r->tanggal_jatuh_tempo)->format('Y')
                                        : '';
                                    $tglDiambilLabel = $r->tanggal_diambil
                                        ? \Carbon\Carbon::parse($r->tanggal_diambil)->translatedFormat('d M Y')
                                        : 'Belum Diambil';
                                    $tglJatuhTempoLabel = $r->tanggal_jatuh_tempo
                                        ? \Carbon\Carbon::parse($r->tanggal_jatuh_tempo)->translatedFormat('d M Y')
                                        : '-';
                                    $badgeFarmasi = $r->obatPrb->count() > 0 ? $r->status_farmasi_badge : null;

                                    $statusRaw = (string) ($r->status['label'] ?? '');
                                    $statusShort = match (true) {
                                        str_contains($statusRaw, 'Tepat Waktu') => 'Tepat Waktu',
                                        preg_match('/Terlambat\s+(\d+)\s+Hari/i', $statusRaw, $m) === 1 => 'Terlambat ' . $m[1] . ' hr',
                                        $statusRaw !== '' => $statusRaw,
                                        default => '-',
                                    };

                                    $farmasiShort = match ($r->status_farmasi) {
                                        'sudah' => ['label' => 'Lengkap', 'class' => 'text-emerald-700'],
                                        'tidak_lengkap' => ['label' => 'Tidak Lengkap', 'class' => 'text-amber-700'],
                                        default => ['label' => 'Menunggu', 'class' => 'text-gray-500'],
                                    };

                                    $rDoctor = $r->pencatat ?? auth()->user();
                                    $rDoctorNamaFormatted = $rDoctor?->nama_gelar ?? 'Dokter Pemeriksa';
                                    $rDoctorSip = $rDoctor?->sip ?? 'SIP. -';

                                    $obatItems = $r->obatPrb->map(fn ($o) => [
                                        'nama' => $o->nama_obat,
                                        'kategori' => $o->kategori,
                                        'signa' => $o->signa ?: '-',
                                        'jumlah_hari' => $o->jumlah_hari,
                                        'jumlah_obat' => $o->jumlah_obat,
                                        'aturan_minum' => $o->aturan_minum,
                                    ])->values()->all();

                                    $farmasiNama = $r->petugasFarmasi?->nama;
                                    $farmasiWaktu = $r->waktu_diberikan
                                        ? \Carbon\Carbon::parse($r->waktu_diberikan)->translatedFormat('d M Y, H:i')
                                        : null;

                                    $printPayload = $r->obatPrb->count() > 0 ? [
                                        'tanggal' => $r->tanggal_diambil ? \Carbon\Carbon::parse($r->tanggal_diambil)->format('d/m/Y') : ($r->tanggal_jatuh_tempo ? \Carbon\Carbon::parse($r->tanggal_jatuh_tempo)->format('d/m/Y') : date('d/m/Y')),
                                        'dokter' => $rDoctorNamaFormatted,
                                        'sip' => $rDoctorSip,
                                        'catatan' => $r->catatan ?? '',
                                        'obatList' => collect($obatItems)->map(fn ($o) => [
                                            'nama' => $o['nama'],
                                            'kategori' => $o['kategori'],
                                            'signa' => $o['signa'] !== '-' ? $o['signa'] : '1 x 1',
                                            'jumlah_obat' => $o['jumlah_obat'],
                                            'aturan_minum' => $o['aturan_minum'],
                                        ])->values()->all(),
                                    ] : null;

                                    $prevVisitLabel = $prevVisitMap[$r->id] ?? null;

                                    $detailPayload = [
                                        'prev_visit' => $prevVisitLabel ?: 'Kunjungan awal',
                                        'tanggal_diambil' => $tglDiambilLabel,
                                        'tanggal_jatuh_tempo' => $tglJatuhTempoLabel,
                                        'kode_diagnosa' => $r->kode_diagnosa,
                                        'diagnosa' => $r->diagnosa ?: ($prb->diagnosa ?: 'PRB'),
                                        'status_label' => $r->status['label'] ?? null,
                                        'status_color' => $r->status['color'] ?? '',
                                        'dokter' => $r->pencatat?->nama_gelar,
                                        'farmasi_nama' => $farmasiNama,
                                        'farmasi_waktu' => $farmasiWaktu,
                                        'farmasi_status' => $r->status_farmasi,
                                        'farmasi_badge_label' => $badgeFarmasi['label'] ?? null,
                                        'farmasi_badge_style' => $badgeFarmasi['style'] ?? '',
                                        'total_butir' => (int) $r->obatPrb->sum('jumlah_obat'),
                                        'catatan' => $r->catatan ?? '',
                                        'obatList' => $obatItems,
                                        'printPayload' => $printPayload,
                                    ];
                                @endphp
                                <tr x-data="{ modalOpen: false }"
                                    x-show="isRowVisible({{ $r->id }})"
                                    @if(! $isPending) @click="openDetail({{ json_encode($detailPayload) }})" @endif
                                    class="{{ $isPending ? 'bg-amber-50' : 'hover:bg-blue-50/40 cursor-pointer' }} transition-colors"
                                    @if($isPureAdmin) :class="selectedIds.includes({{ $r->id }}) ? 'bg-red-50/60' : ''" @endif>
                                    @if($isPureAdmin)
                                        <td class="py-3 ps-4 pe-1 align-middle w-10" @click.stop>
                                            <input type="checkbox"
                                                   value="{{ $r->id }}"
                                                   :checked="selectedIds.includes({{ $r->id }})"
                                                   @change="toggleSelect({{ $r->id }})"
                                                   class="size-4 rounded border-gray-300 text-red-600 focus:ring-red-500 cursor-pointer"
                                                   aria-label="Pilih riwayat {{ $tglDiambilLabel }}">
                                        </td>
                                    @endif
                                    <!-- 1. Kunjungan Sebelumnya -->
                                    <td class="py-3 px-4 align-middle whitespace-nowrap text-gray-600">
                                        @if($prevVisitLabel)
                                            <span>{{ $prevVisitLabel }}</span>
                                        @else
                                            <span class="text-gray-400">&mdash;</span>
                                        @endif
                                    </td>

                                    <!-- 2. Jatuh Tempo -->
                                    <td class="py-3 px-4 align-middle whitespace-nowrap">
                                        <span class="{{ $isPending ? 'font-bold text-amber-800' : 'text-gray-600' }}">{{ $tglJatuhTempoLabel }}</span>
                                    </td>

                                    <!-- 3. Tgl Diambil -->
                                    <td class="py-3 px-4 align-middle whitespace-nowrap">
                                        @if($isPending)
                                            <span class="text-amber-800 font-medium">Belum Diambil</span>
                                        @else
                                            <span class="font-semibold text-gray-900">{{ $tglDiambilLabel }}</span>
                                        @endif
                                    </td>

                                    <!-- 4. Diagnosa -->
                                    <td class="py-3 px-4 align-middle max-w-xs" title="{{ $r->diagnosa ?: ($prb->diagnosa ?: 'PRB') }}">
                                        <div class="truncate text-gray-800">
                                            @if($r->kode_diagnosa)
                                                <span class="font-mono font-bold text-teal-800">{{ $r->kode_diagnosa }}</span>
                                                <span class="text-gray-300 mx-1">&middot;</span>
                                            @endif
                                            <span>{{ $r->diagnosa ?: ($prb->diagnosa ?: 'PRB') }}</span>
                                        </div>
                                    </td>

                                    <!-- 5. Obat -->
                                    <td class="py-3 px-4 align-middle text-center whitespace-nowrap">
                                        @if($isPending)
                                            <span class="text-gray-400">&mdash;</span>
                                        @else
                                            <span class="font-medium text-gray-800">{{ $r->obatPrb->count() }}</span>
                                        @endif
                                    </td>

                                    <!-- 5. Status -->
                                    <td class="py-3 px-4 align-middle whitespace-nowrap">
                                        <div class="flex items-center gap-2">
                                            @if($r->status)
                                                <span class="{{ $r->status['color'] }} text-[10.5px] font-semibold px-2 py-0.5 rounded">{{ $statusShort }}</span>
                                            @endif
                                            @if(! $isPending && $r->obatPrb->count() > 0)
                                                <span class="text-[11px] font-medium {{ $farmasiShort['class'] }}">• {{ $farmasiShort['label'] }}</span>
                                            @endif
                                        </div>
                                    </td>

                                    <!-- 6. Aksi -->
                                    <td class="py-3 px-4 align-middle text-right whitespace-nowrap" @click.stop>
                                        <div class="inline-flex items-center justify-end gap-1">
                                            @if($printPayload)
                                                <button type="button"
                                                    @click="bukaModalCetakRiwayat({{ json_encode($printPayload) }})"
                                                    class="p-1.5 rounded-lg text-sky-700 bg-sky-50 hover:bg-sky-100 border border-sky-200 transition-colors"
                                                    title="Cetak Resep">
                                                    <svg class="size-3.5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" />
                                                    </svg>
                                                </button>
                                            @endif

                                            @if(auth()->user()?->canEditHapusRiwayat($r) && (! $isPending || auth()->user()?->isAdmin()))
                                                <a href="{{ route('admin.prb.riwayat.edit', $r->id) }}" class="p-1.5 rounded-lg text-gray-400 hover:text-blue-600 hover:bg-blue-50 transition-colors" title="Edit">
                                                    <svg class="size-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 20h9"/><path d="M16.5 3.5a2.12 2.12 0 0 1 3 3L7 19l-4 1 1-4Z"/></svg>
                                                </a>
                                                <button type="button" @click="modalOpen = true" class="p-1.5 rounded-lg text-gray-400 hover:text-red-600 hover:bg-red-50 transition-colors" title="Hapus">
                                                    <svg class="size-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 6h18"/><path d="M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6"/><path d="M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2"/><line x1="10" x2="10" y1="11" y2="17"/><line x1="14" x2="14" y1="11" y2="17"/></svg>
                                                </button>
                                            @endif
                                        </div>

                                        @if(auth()->user()?->canEditHapusRiwayat($r) && (! $isPending || auth()->user()?->isAdmin()))
                                            <template x-teleport="body">
                                                <div x-show="modalOpen" class="fixed inset-0 overflow-y-auto" aria-labelledby="modal-title" role="dialog" aria-modal="true" style="display: none; z-index: 9999;">
                                                    <div class="fixed inset-0 transition-opacity" aria-hidden="true" style="background-color: rgba(0,0,0,0.5);"></div>
                                                    <div class="fixed" style="top: 50%; left: 50%; transform: translate(-50%, -50%); width: 100%; max-width: 32rem; padding: 1rem; z-index: 10000;">
                                                        <div x-show="modalOpen"
                                                             x-transition:enter="ease-out duration-300" x-transition:enter-start="opacity-0 scale-95" x-transition:enter-end="opacity-100 scale-100" x-transition:leave="ease-in duration-200" x-transition:leave-start="opacity-100 scale-100" x-transition:leave-end="opacity-0 scale-95"
                                                             class="w-full text-left overflow-hidden shadow-xl transform transition-all" style="background-color: #ffffff; border-radius: 0.75rem;">
                                                            <div class="p-6 sm:p-10 text-center">
                                                                <span class="mb-4 inline-flex justify-center items-center size-[62px] rounded-full border-4" style="border-color: #fef2f2; background-color: #fee2e2; color: #ef4444;">
                                                                    <svg class="size-6" xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" viewBox="0 0 16 16">
                                                                        <path d="M8.982 1.566a1.13 1.13 0 0 0-1.96 0L.165 13.233c-.457.778.091 1.767.98 1.767h13.713c.889 0 1.438-.99.98-1.767L8.982 1.566zM8 5c.535 0 .954.462.9.995l-.35 3.507a.552.552 0 0 1-1.1 0L7.1 5.995A.905.905 0 0 1 8 5zm.002 6a1 1 0 1 1 0 2 1 1 0 0 1 0-2z"/>
                                                                    </svg>
                                                                </span>
                                                                <h3 class="mb-2 text-xl font-bold" style="color: #1f2937;">Hapus Riwayat / Jadwal Pengambilan?</h3>
                                                                <p class="text-sm whitespace-normal" style="color: #6b7280;">Tindakan ini tidak dapat dibatalkan. Riwayat atau jadwal pengambilan obat ini akan dihapus dari sistem.</p>
                                                                <div class="mt-6 flex justify-center gap-x-4">
                                                                    <button type="button" @click="modalOpen = false" class="py-2.5 px-4 inline-flex items-center gap-x-2 text-sm font-medium rounded-lg border shadow-sm transition-colors" style="background-color: #ffffff; border-color: #e5e7eb; color: #1f2937;">Batal</button>
                                                                    <form action="{{ route('admin.prb.riwayat.destroy', $r->id) }}" method="POST" class="inline">
                                                                        @csrf
                                                                        @method('DELETE')
                                                                        <button type="submit" class="py-2.5 px-4 inline-flex items-center gap-x-2 text-sm font-semibold rounded-lg border border-transparent transition-colors" style="background-color: #dc2626; color: #ffffff;">Ya, Hapus</button>
                                                                    </form>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                            </template>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                            <tr x-show="filteredIds.length === 0" style="display: none;">
                                <td colspan="{{ $isPureAdmin ? 8 : 7 }}" class="py-8 text-center text-xs text-gray-500 italic">
                                    Tidak ada riwayat kunjungan pada filter yang dipilih.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- Pagination Footer -->
                <div class="px-5 py-3 bg-gray-50 border-t border-gray-200 flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-xs text-gray-600">
                    <div class="flex flex-wrap items-center gap-3">
                        <div class="flex items-center gap-1.5">
                            <span>Tampilkan</span>
                            <select x-model.number="perPage" aria-label="Jumlah baris per halaman"
                                    class="py-1 px-2 text-xs font-semibold rounded-lg border border-gray-200 bg-white text-gray-700 focus:border-blue-500 focus:ring-blue-500">
                                <option value="10">10</option>
                                <option value="25">25</option>
                                <option value="50">50</option>
                            </select>
                            <span>baris</span>
                        </div>
                        <span class="text-gray-300">|</span>
                        <span>
                            Menampilkan <strong class="text-gray-800" x-text="pageStart"></strong>&ndash;<strong class="text-gray-800" x-text="pageEnd"></strong>
                            dari <strong class="text-gray-800" x-text="filteredIds.length"></strong> data
                        </span>
                    </div>

                    <div class="flex items-center gap-1.5 self-end sm:self-auto">
                        <button type="button"
                                @click="prevPage()"
                                :disabled="currentPage <= 1"
                                :class="currentPage <= 1 ? 'opacity-50 cursor-not-allowed' : 'hover:bg-gray-100'"
                                class="py-1.5 px-3 rounded-lg border border-gray-200 bg-white text-gray-700 font-medium transition-colors">
                            Sebelumnya
                        </button>
                        <span class="px-2.5 text-gray-700 font-medium">
                            Hal <strong x-text="currentPage"></strong> / <strong x-text="totalPages"></strong>
                        </span>
                        <button type="button"
                                @click="nextPage()"
                                :disabled="currentPage >= totalPages"
                                :class="currentPage >= totalPages ? 'opacity-50 cursor-not-allowed' : 'hover:bg-gray-100'"
                                class="py-1.5 px-3 rounded-lg border border-gray-200 bg-white text-gray-700 font-medium transition-colors">
                            Berikutnya
                        </button>
                    </div>
                </div>
            @else
                <div class="py-10 text-center">
                    <p class="text-sm text-gray-500 italic">Belum ada riwayat pengambilan obat.</p>
                </div>
            @endif
        </div>

        <!-- Modal Detail Kunjungan & Rincian Obat -->
        @if($isPureAdmin && $riwayat->isNotEmpty())
            <template x-teleport="body">
                <div x-show="bulkDeleteModalOpen"
                     @keydown.escape.window="bulkDeleteModalOpen = false"
                     class="fixed inset-0 overflow-y-auto"
                     role="dialog"
                     aria-modal="true"
                     style="display: none; z-index: 9999;">
                    <div class="fixed inset-0 transition-opacity" aria-hidden="true" style="background-color: rgba(0,0,0,0.5);"></div>
                    <div class="fixed" style="top: 50%; left: 50%; transform: translate(-50%, -50%); width: 100%; max-width: 30rem; padding: 1rem; z-index: 10000;">
                        <div x-show="bulkDeleteModalOpen"
                             @click.outside="bulkDeleteModalOpen = false"
                             x-transition:enter="ease-out duration-200" x-transition:enter-start="opacity-0 scale-95" x-transition:enter-end="opacity-100 scale-100"
                             x-transition:leave="ease-in duration-150" x-transition:leave-start="opacity-100 scale-100" x-transition:leave-end="opacity-0 scale-95"
                             class="w-full text-center overflow-hidden shadow-xl bg-white rounded-xl p-6 sm:p-8">
                            <span class="mb-4 inline-flex justify-center items-center size-14 rounded-full border-4" style="border-color: #fef2f2; background-color: #fee2e2; color: #ef4444;">
                                <svg class="size-6" xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" viewBox="0 0 16 16">
                                    <path d="M8.982 1.566a1.13 1.13 0 0 0-1.96 0L.165 13.233c-.457.778.091 1.767.98 1.767h13.713c.889 0 1.438-.99.98-1.767L8.982 1.566zM8 5c.535 0 .954.462.9.995l-.35 3.507a.552.552 0 0 1-1.1 0L7.1 5.995A.905.905 0 0 1 8 5zm.002 6a1 1 0 1 1 0 2 1 1 0 0 1 0-2z"/>
                                </svg>
                            </span>
                            <h3 class="mb-2 text-lg font-bold text-gray-800">
                                Hapus <span x-text="selectedIds.length"></span> Riwayat Terpilih?
                            </h3>
                            <p class="text-sm text-gray-500">
                                Tindakan ini tidak dapat dibatalkan. Hanya baris yang Anda centang yang akan dihapus beserta rincian obatnya.
                            </p>
                            <form action="{{ route('admin.prb.riwayat.bulk-destroy', $prb->id) }}" method="POST" class="mt-6 flex justify-center gap-3">
                                @csrf
                                @method('DELETE')
                                <template x-for="id in selectedIds" :key="id">
                                    <input type="hidden" name="ids[]" :value="id">
                                </template>
                                <button type="button" @click="bulkDeleteModalOpen = false" class="py-2 px-4 text-sm font-medium rounded-lg border border-gray-200 bg-white text-gray-700 hover:bg-gray-50">
                                    Batal
                                </button>
                                <button type="submit" class="py-2 px-4 text-sm font-semibold rounded-lg bg-red-600 text-white hover:bg-red-700">
                                    Ya, Hapus (<span x-text="selectedIds.length"></span>)
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </template>
        @endif

        <template x-teleport="body">
            <div x-show="detailModalOpen"
                 @keydown.escape.window="closeDetail()"
                 style="display: none; position: fixed; inset: 0; z-index: 9998; background: rgba(15, 23, 42, 0.6);"
                 class="flex items-center justify-center p-3 sm:p-4 overflow-y-auto no-print">
                <div @click.outside="closeDetail()"
                     x-show="detailModalOpen"
                     x-transition:enter="ease-out duration-200"
                     x-transition:enter-start="opacity-0 scale-95"
                     x-transition:enter-end="opacity-100 scale-100"
                     x-transition:leave="ease-in duration-150"
                     x-transition:leave-start="opacity-100 scale-100"
                     x-transition:leave-end="opacity-0 scale-95"
                     class="bg-white rounded-2xl shadow-2xl border border-gray-200 w-full max-w-2xl overflow-hidden text-left">

                    <!-- Header Modal -->
                    <div class="px-5 py-3.5 bg-slate-50 border-b border-gray-200 flex items-center justify-between gap-3">
                        <div class="flex flex-wrap items-center gap-2 min-w-0" x-show="detailData">
                            <h3 class="text-sm font-bold text-gray-900">Detail Kunjungan</h3>
                            <span class="text-gray-300">|</span>
                            <span class="text-xs font-medium text-teal-800">
                                <span class="font-mono font-bold" x-show="detailData?.kode_diagnosa" x-text="detailData?.kode_diagnosa + ' · '"></span>
                                <span x-text="detailData?.diagnosa"></span>
                            </span>
                            <span x-show="detailData?.status_label"
                                  :class="detailData?.status_color"
                                  class="text-[10.5px] font-semibold px-2 py-0.5 rounded"
                                  x-text="detailData?.status_label"></span>
                        </div>
                        <button type="button" @click="closeDetail()" class="p-1.5 rounded-lg text-gray-400 hover:text-gray-700 hover:bg-gray-200 transition-colors shrink-0" title="Tutup">
                            <svg class="size-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" /></svg>
                        </button>
                    </div>

                    <!-- Body Modal -->
                    <div class="p-5 space-y-4 max-h-[70vh] overflow-y-auto" x-show="detailData">
                        <!-- Ringkasan Info (setiap informasi tampil 1x saja) -->
                        <div class="flex flex-wrap items-start justify-between gap-x-6 gap-y-3 text-xs pb-3 border-b border-gray-100">
                            <div>
                                <div class="text-[10px] font-bold uppercase tracking-wider text-gray-400">Sebelumnya</div>
                                <div class="font-medium text-gray-700 mt-0.5" x-text="detailData?.prev_visit || 'Kunjungan awal'"></div>
                            </div>
                            <div>
                                <div class="text-[10px] font-bold uppercase tracking-wider text-gray-400">Jatuh Tempo</div>
                                <div class="font-medium text-gray-700 mt-0.5" x-text="detailData?.tanggal_jatuh_tempo || '-'"></div>
                            </div>
                            <div>
                                <div class="text-[10px] font-bold uppercase tracking-wider text-gray-400">Tgl Diambil</div>
                                <div class="font-semibold text-gray-900 mt-0.5" x-text="detailData?.tanggal_diambil"></div>
                            </div>
                            <div>
                                <div class="text-[10px] font-bold uppercase tracking-wider text-gray-400">Dokter</div>
                                <div class="font-semibold text-rose-700 mt-0.5" x-text="detailData?.dokter || 'Belum tercatat'"></div>
                            </div>
                            <div>
                                <div class="text-[10px] font-bold uppercase tracking-wider text-gray-400">Farmasi</div>
                                <div class="mt-0.5">
                                    <template x-if="detailData?.farmasi_nama">
                                        <div>
                                            <span class="font-semibold text-teal-700" x-text="detailData.farmasi_nama"></span>
                                            <span class="block text-[10.5px] text-gray-400" x-show="detailData.farmasi_waktu" x-text="detailData.farmasi_waktu"></span>
                                        </div>
                                    </template>
                                    <template x-if="!detailData?.farmasi_nama && detailData?.farmasi_status === 'sudah'">
                                        <span class="font-semibold text-teal-700">Telah Diserahkan</span>
                                    </template>
                                    <template x-if="!detailData?.farmasi_nama && detailData?.farmasi_status !== 'sudah'">
                                        <span class="text-gray-500">Menunggu</span>
                                    </template>
                                </div>
                            </div>
                        </div>

                        <!-- Tabel Lengkap Obat -->
                        <div>
                            <div class="flex items-center justify-between mb-2">
                                <span class="text-[11px] font-bold uppercase tracking-wider text-gray-500"
                                      x-text="'Resep Obat (' + (detailData?.obatList?.length || 0) + ' item)'"></span>
                                <span class="text-[11px] font-semibold text-blue-700 bg-blue-50 px-2 py-0.5 rounded border border-blue-200"
                                      x-show="detailData?.total_butir > 0"
                                      x-text="'Total: ' + detailData.total_butir + ' butir/unit'"></span>
                            </div>

                            <template x-if="detailData?.obatList?.length > 0">
                                <div class="border border-gray-200 rounded-lg overflow-x-auto">
                                    <table class="min-w-full divide-y divide-gray-200 text-left text-xs">
                                        <thead class="bg-gray-50 text-[10px] font-semibold uppercase tracking-wider text-gray-500">
                                            <tr>
                                                <th class="py-2 px-2.5 text-center w-8">No</th>
                                                <th class="py-2 px-2 w-16">Kode</th>
                                                <th class="py-2 px-2.5">Nama Obat</th>
                                                <th class="py-2 px-2.5 w-24">Signa</th>
                                                <th class="py-2 px-2 text-center w-16">Hari</th>
                                                <th class="py-2 px-2.5 text-right w-24">Qty</th>
                                            </tr>
                                        </thead>
                                        <tbody class="divide-y divide-gray-100 bg-white">
                                            <template x-for="(obat, idx) in detailData.obatList" :key="idx">
                                                <tr>
                                                    <td class="py-2 px-2.5 text-center text-gray-400 font-mono" x-text="(idx + 1) + '.'"></td>
                                                    <td class="py-2 px-2">
                                                        <span class="font-bold text-[9.5px] font-mono px-1.5 py-0.5 rounded border"
                                                              :class="obat.kategori === 'prb' ? 'bg-teal-50 text-teal-700 border-teal-200' : 'bg-indigo-50 text-indigo-700 border-indigo-200'"
                                                              x-text="obat.kategori === 'prb' ? '(PRB)' : '(NON)'"></span>
                                                    </td>
                                                    <td class="py-2 px-2.5 font-semibold text-gray-900" x-text="obat.nama"></td>
                                                    <td class="py-2 px-2.5 font-mono text-gray-700" x-text="obat.signa || '-'"></td>
                                                    <td class="py-2 px-2 text-center text-gray-600" x-text="obat.jumlah_hari ? obat.jumlah_hari + ' hr' : '-'"></td>
                                                    <td class="py-2 px-2.5 text-right font-bold text-blue-700" x-text="(obat.jumlah_obat || '-') + ' butir'"></td>
                                                </tr>
                                            </template>
                                        </tbody>
                                    </table>
                                </div>
                            </template>

                            <template x-if="!detailData?.obatList?.length">
                                <p class="text-xs text-gray-500 italic py-2">Belum ada rincian obat yang dicatat.</p>
                            </template>
                        </div>

                        <!-- Catatan Dokter (jika ada) -->
                        <div class="p-3 rounded-lg bg-slate-50 border border-gray-200 text-xs" x-show="detailData?.catatan && detailData.catatan.trim()">
                            <span class="block text-[10px] font-bold uppercase tracking-wider text-gray-400 mb-1">Catatan Kunjungan</span>
                            <p class="text-gray-700 whitespace-pre-line" x-text="detailData?.catatan"></p>
                        </div>
                    </div>

                    <!-- Footer Modal -->
                    <div class="px-5 py-3 bg-gray-50 border-t border-gray-200 flex items-center justify-end gap-2">
                        <button type="button" @click="closeDetail()" class="py-2 px-4 text-xs font-semibold rounded-lg border border-gray-200 bg-white text-gray-700 hover:bg-gray-100 transition-colors">
                            Tutup
                        </button>
                        <button type="button"
                                x-show="detailData?.printPayload"
                                @click="const p = detailData?.printPayload; closeDetail(); if (p) bukaModalCetakRiwayat(p);"
                                class="py-2 px-4 inline-flex items-center gap-1.5 text-xs font-bold rounded-lg bg-sky-600 hover:bg-sky-700 text-white transition-colors">
                            <svg class="size-3.5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" />
                            </svg>
                            <span>Cetak Resep</span>
                        </button>
                    </div>
                </div>
            </div>
        </template>
    </div>
</div>
</div> <!-- End .no-print -->

<!-- ================= MODAL PILIHAN CETAK RESEP (PILIHAN PRB / NON-PRB / SEMUA) ================= -->
<div x-show="showModalCetak" 
    x-transition:enter="transition ease-out duration-200"
    x-transition:enter-start="opacity-0"
    x-transition:enter-end="opacity-100"
    x-transition:leave="transition ease-in duration-150"
    x-transition:leave-start="opacity-100"
    x-transition:leave-end="opacity-0"
    style="display: none; position: fixed; inset: 0; z-index: 9999; background: rgba(15, 23, 42, 0.75); backdrop-filter: blur(4px);"
    class="flex items-center justify-center p-3 sm:p-4 no-print overflow-y-auto"
    @keydown.escape.window="showModalCetak = false">
    
    <div @click.outside="showModalCetak = false"
        class="bg-white rounded-2xl shadow-2xl border border-gray-200 max-w-4xl w-full max-h-[92vh] flex flex-col overflow-hidden text-start">
        
        <!-- Header Modal -->
        <div class="px-5 py-4 bg-white border-b border-gray-200 flex items-start justify-between gap-4 shrink-0">
            <div>
                <h3 class="text-sm font-bold text-gray-900">Cetak Lembar Resep Dokter</h3>
                <p class="text-xs text-gray-500 mt-0.5">Format resmi resep klinis Puskesmas Kalijudan Surabaya</p>
            </div>
            <button type="button" @click="showModalCetak = false" class="shrink-0 size-8 rounded-lg text-gray-400 hover:text-gray-700 hover:bg-gray-100 flex items-center justify-center transition-colors cursor-pointer">
                <svg class="size-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" /></svg>
            </button>
        </div>

        <!-- Body Modal: 2 Kolom (Pengaturan Cetak di Kiri, Live Preview di Kanan) -->
        <div class="flex-1 overflow-y-auto p-4 sm:p-6 grid grid-cols-1 md:grid-cols-12 gap-6 bg-slate-50">
            
            <!-- Pengaturan Pilihan Cetak (5 Kolom) -->
            <div class="md:col-span-5 space-y-4">
                
                @if(! $isDokterCetak)
                <!-- 1. Pilihan Kategori Obat -->
                <div class="bg-white p-4 rounded-xl border border-gray-200 shadow-2xs">
                    <label class="block text-xs font-bold text-gray-800 uppercase tracking-wider mb-2">
                        Pilih Kategori Obat yang Dicetak <span class="text-red-500">*</span>
                    </label>
                    <div class="space-y-2">
                        <!-- Semua Obat -->
                        <label class="flex items-center justify-between p-2.5 rounded-lg border cursor-pointer transition-all"
                            :class="cetakFilter === 'all' ? 'bg-sky-50/70 border-sky-400 ring-2 ring-sky-200 font-semibold' : 'border-gray-200 hover:bg-gray-50'">
                            <div class="flex items-center gap-2">
                                <input type="radio" name="cetak_filter" value="all" x-model="cetakFilter" class="text-sky-600 focus:ring-sky-500">
                                <span class="text-xs text-gray-800">Semua Obat (PRB & SIMBOK)</span>
                            </div>
                            <span class="text-[10.5px] font-bold text-gray-600 bg-gray-100 px-2 py-0.5 rounded-full" x-text="obatList.length + ' item'"></span>
                        </label>

                        <!-- Obat PRB Saja -->
                        <label class="flex items-center justify-between p-2.5 rounded-lg border cursor-pointer transition-all"
                            :class="cetakFilter === 'prb' ? 'bg-teal-50/70 border-teal-400 ring-2 ring-teal-200 font-semibold' : 'border-gray-200 hover:bg-gray-50'">
                            <div class="flex items-center gap-2">
                                <input type="radio" name="cetak_filter" value="prb" x-model="cetakFilter" class="text-teal-600 focus:ring-teal-500">
                                <span class="text-xs text-gray-800">Obat PRB Saja</span>
                            </div>
                            <span class="text-[10.5px] font-bold text-teal-700 bg-teal-100/70 px-2 py-0.5 rounded-full" x-text="obatList.filter(o => o.kategori === 'prb').length + ' item'"></span>
                        </label>

                        <!-- Obat Non-PRB Saja -->
                        <label class="flex items-center justify-between p-2.5 rounded-lg border cursor-pointer transition-all"
                            :class="cetakFilter === 'non_prb' ? 'bg-indigo-50/70 border-indigo-400 ring-2 ring-indigo-200 font-semibold' : 'border-gray-200 hover:bg-gray-50'">
                            <div class="flex items-center gap-2">
                                <input type="radio" name="cetak_filter" value="non_prb" x-model="cetakFilter" class="text-indigo-600 focus:ring-indigo-500">
                                <span class="text-xs text-gray-800">Obat Non-PRB (SIMBOK) Saja</span>
                            </div>
                            <span class="text-[10.5px] font-bold text-indigo-700 bg-indigo-100/70 px-2 py-0.5 rounded-full" x-text="obatList.filter(o => o.kategori === 'non_prb').length + ' item'"></span>
                        </label>
                    </div>
                </div>
                @endif

                <!-- 2. Data Dokter & SIP -->
                <div class="bg-white p-4 rounded-xl border border-gray-200 shadow-2xs space-y-3">
                    <div class="flex items-center justify-between">
                        <label class="block text-xs font-bold text-gray-800 uppercase tracking-wider">
                            Informasi Dokter Pemeriksa
                        </label>
                        @if($isAdmin)
                            <span class="text-[10px] bg-blue-50 text-blue-700 font-semibold px-2 py-0.5 rounded-md border border-blue-200">Mode Admin</span>
                        @endif
                    </div>

                    @if($isAdmin)
                    <!-- Khusus Admin: Dropdown Pilihan Dokter -->
                    <div>
                        <label class="block text-[11px] text-gray-600 mb-1 font-medium">Pilih Dokter Pemeriksa (Khusus Admin)</label>
                        <select @change="pilihDokterPemeriksa($event.target.value)" class="py-1.5 px-3 block w-full border border-gray-300 rounded-lg text-xs font-semibold text-gray-800 focus:border-blue-500 shadow-2xs bg-white">
                            <option value="">-- Pilih Dokter Terdaftar (Atau Ketik Manual) --</option>
                            @foreach($daftarDokterPemeriksa ?? [] as $doc)
                                <option value="{{ $doc['id'] }}" :selected="cetakDokter === @js($doc['nama'])">
                                    {{ $doc['nama'] }} ({{ $doc['sip'] }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                    @endif

                    <div>
                        <label class="block text-[11px] text-gray-500 mb-1">Nama Dokter</label>
                        <input type="text" x-model="cetakDokter" placeholder="Nama Dokter"
                            @if(!$isAdmin) readonly @endif
                            class="py-1.5 px-3 block w-full border border-gray-300 rounded-lg text-xs font-semibold focus:border-blue-500 shadow-2xs @if(!$isAdmin) bg-gray-100 text-gray-700 cursor-not-allowed @endif">
                    </div>
                    <div>
                        <label class="block text-[11px] text-gray-500 mb-1">Nomor SIP (Opsional)</label>
                        <input type="text" x-model="cetakSip" placeholder="Nomor SIP (Opsional)"
                            @if(!$isAdmin) readonly @endif
                            class="py-1.5 px-3 block w-full border border-gray-300 rounded-lg text-xs focus:border-blue-500 shadow-2xs @if(!$isAdmin) bg-gray-100 text-gray-600 cursor-not-allowed @endif">
                    </div>
                </div>

                <!-- 4. Catatan / Anjuran Dokter di Resep -->
                <div class="bg-white p-4 rounded-xl border border-gray-200 shadow-2xs space-y-1.5">
                    <label class="block text-xs font-bold text-gray-800 uppercase tracking-wider">
                        Catatan / Anjuran Dokter di Resep
                    </label>
                    <textarea x-model="catatanKhusus" rows="2" placeholder="Tuliskan catatan kepatuhan atau anjuran kontrol (opsional)..." class="py-2 px-3 block w-full border border-gray-300 rounded-lg text-xs focus:border-blue-500 shadow-2xs"></textarea>
                    <p class="text-[10px] text-gray-400">Otomatis tercetak di lembar resep sebelum identitas pasien.</p>
                </div>
            </div>

            <!-- Preview Lembar Resep Asli (7 Kolom) -->
            <div class="md:col-span-7 flex flex-col items-center">
                <span class="text-[11px] font-bold uppercase tracking-wider text-gray-500 mb-2">Live Preview Kertas Resep (Persis Format Cetak)</span>
                
                <!-- Kotak Resep Fisik Mirip Foto Asli -->
                <div id="kotak-resep-preview" class="w-full max-w-[360px] bg-white border border-gray-300 rounded-lg shadow-md p-6 font-serif text-xs text-black leading-normal select-none">
                    
                    <!-- KOP SURAT PUSKESMAS KALIJUDAN -->
                    <div class="border-b-2 border-black pb-2 mb-3">
                        <div class="flex items-center gap-2.5">
                            <!-- Logo Surabaya -->
                            <div class="shrink-0 flex items-center justify-center">
                                <img src="{{ $logoSurabayaBase64 ?? asset('surabaya-city.png') }}" onerror="this.onerror=null; this.src='/surabaya-city.png'" alt="Logo Kota Surabaya" class="w-14 h-14 object-contain">
                            </div>
                            <!-- Teks KOP -->
                            <div class="text-center flex-1 font-serif">
                                <div class="text-[9px] font-bold uppercase tracking-wide leading-tight">PEMERINTAH KOTA SURABAYA</div>
                                <div class="text-[9px] font-bold uppercase tracking-wide leading-tight">DINAS KESEHATAN KOTA SURABAYA</div>
                                <div class="text-[11.5px] font-black uppercase tracking-wider leading-tight mt-0.5">PUSKESMAS KALIJUDAN</div>
                                <div class="text-[8px] font-sans text-gray-700 leading-tight mt-0.5">Jl. Kalijudan No. 123 Surabaya 60114</div>
                                <div class="text-[8px] font-sans text-gray-700 leading-tight">Telp. (031) 3824566</div>
                            </div>
                        </div>
                    </div>

                    <!-- Tempat Tanggal & Dokter -->
                    <div class="flex justify-between items-start text-[11px] font-serif mb-3">
                        <div>
                            <p class="font-bold text-xs" x-text="cetakDokter || 'Dokter Pemeriksa'"></p>
                            <p class="font-sans text-[10px] text-gray-700" style="font-variant-numeric: lining-nums;" x-text="cetakSip || 'SIP.'"></p>
                        </div>
                        <div class="text-right">
                            <p><span x-text="cetakKota || 'Surabaya'"></span>, <span x-text="cetakTanggal"></span></p>
                        </div>
                    </div>

                    <!-- Body Resep R/ -->
                    <div class="space-y-3.5 my-3 min-h-[140px]">
                        <template x-if="filteredObatCetak.length === 0">
                            <div class="py-8 text-center text-gray-400 italic font-sans text-xs">
                                Tidak ada obat dalam kategori ini.
                            </div>
                        </template>

                        <template x-for="(obat, idx) in filteredObatCetak" :key="idx">
                            <div class="relative">
                                <div class="flex items-baseline justify-between">
                                    <div class="flex items-baseline gap-1.5">
                                        <span class="text-base font-bold italic font-serif leading-none select-none">R/</span>
                                        <span class="font-bold text-xs text-black" x-text="obat.nama"></span>
                                    </div>
                                    <div class="text-right font-serif font-bold text-xs">
                                        <span>no. </span>
                                        <span class="underline underline-offset-2" x-text="toRoman(obat.jumlah_obat)"></span>
                                    </div>
                                </div>
                                <div class="ps-5 text-[11px] text-gray-800 mt-0.5 font-serif font-normal" x-show="formatSignaResep(obat)">
                                    <span x-text="formatSignaResep(obat)"></span>
                                </div>
                                <!-- Garis Penutup Resep & Paraf ala Foto -->
                                <div class="mt-1 flex items-center">
                                    <div class="flex-1 border-b border-black"></div>
                                    <div class="w-6 text-right text-xs -mb-1 select-none">
                                        <svg class="w-5 h-2.5 inline-block text-black" viewBox="0 0 40 20" fill="none" stroke="currentColor">
                                            <path d="M5 12 Q20 2 28 10 Q35 18 38 12" stroke-width="2" stroke-linecap="round"/>
                                        </svg>
                                    </div>
                                </div>
                            </div>
                        </template>

                        <!-- Paraf Penutup Akhir Resep (Tanda obat terakhir dokter di bagian tengah) -->
                        <div class="pt-1.5 pb-1 flex justify-center items-center" x-show="filteredObatCetak.length > 0">
                            <div class="w-28 text-center mx-auto">
                                <svg class="w-20 h-10 mx-auto text-black" viewBox="0 0 120 50" fill="none" stroke="currentColor">
                                    <path d="M10 10 Q40 50 60 25 T110 40" stroke-width="2" stroke-linecap="round"/>
                                </svg>
                            </div>
                        </div>
                    </div>

                    <!-- Catatan Khusus / Anjuran Dokter di Lembar Resep Preview -->
                    <div class="border-t border-dashed border-gray-400 pt-1.5 mt-2 text-[10px] font-serif leading-tight" x-show="catatanKhusus && catatanKhusus.trim()">
                        <span class="font-bold italic">Catatan / Anjuran Dokter:</span>
                        <div class="whitespace-pre-line text-gray-800 mt-0.5 ps-1" x-text="catatanKhusus"></div>
                    </div>

                    <!-- Footer Pro Pasien (Identitas Bawah ala Foto) -->
                    <div class="border-t border-black pt-2 mt-2 text-[10px] font-serif leading-relaxed">
                        <div class="grid grid-cols-12 gap-x-1">
                            <div class="col-span-2 font-bold">Pro</div>
                            <div class="col-span-10">: <strong class="uppercase text-xs">{{ $prb->pasien->nama }}</strong></div>
                            
                            <div class="col-span-2 font-bold">Umur</div>
                            <div class="col-span-10 flex items-center justify-between">
                                <span>: {{ $prb->pasien->tanggal_lahir ? \Carbon\Carbon::parse($prb->pasien->tanggal_lahir)->age : '-' }} Thn</span>
                                <span>BB : ............... kg</span>
                            </div>

                            <div class="col-span-2 font-bold">No. RM</div>
                            <div class="col-span-10">: {{ $prb->pasien->no_rm ?? 'RM-'.$prb->pasien->nik }}</div>

                            <div class="col-span-2 font-bold">Alamat</div>
                            <div class="col-span-10 truncate">: {{ $prb->pasien->alamat ?? '-' }}</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Footer Modal -->
        <div class="px-5 py-3.5 bg-white border-t border-gray-200 flex flex-wrap items-center justify-end gap-2.5 shrink-0">
            <button type="button" @click="showModalCetak = false"
                class="py-2 px-4 text-xs font-semibold rounded-lg border border-gray-200 bg-white text-gray-700 hover:bg-gray-50 shadow-2xs transition-colors">
                Batal
            </button>
            <button type="button" 
                @click="downloadResepPdf()"
                :disabled="filteredObatCetak.length === 0 || isGeneratingPdf"
                class="py-2 px-4 inline-flex items-center gap-2 text-xs font-bold rounded-lg bg-rose-600 hover:bg-rose-700 text-white disabled:opacity-50 disabled:pointer-events-none shadow-xs transition-colors cursor-pointer"
                title="Download lembar resep sebagai file PDF">
                <template x-if="!isGeneratingPdf">
                    <svg class="size-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5M16.5 12L12 16.5m0 0L7.5 12m4.5 4.5V3" />
                    </svg>
                </template>
                <template x-if="isGeneratingPdf">
                    <svg class="animate-spin size-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                    </svg>
                </template>
                <span x-text="isGeneratingPdf ? 'Membuat PDF...' : 'Download PDF'"></span>
            </button>
            <button type="button" 
                @click="eksekusiPrint()"
                :disabled="filteredObatCetak.length === 0 || isGeneratingPdf"
                class="py-2 px-5 inline-flex items-center gap-2 text-xs font-bold rounded-lg bg-sky-600 hover:bg-sky-700 text-white disabled:opacity-50 disabled:pointer-events-none shadow-xs transition-colors cursor-pointer"
                title="Cetak langsung ke printer fisik">
                <svg class="size-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" />
                </svg>
                <span>Cetak Lembar Resep Sekarang</span>
            </button>
        </div>
    </div>
</div>

<!-- ================= DOKUMEN CETAK RESMI (HANYA MUNCUL SAAT CETAK KE PRINTER) ================= -->
<div id="lembar-resep-asli" class="print-only">
    <!-- KOP SURAT PUSKESMAS KALIJUDAN -->
    <div style="border-bottom: 2px solid #000; padding-bottom: 6px; margin-bottom: 10px;">
        <div style="display: flex; align-items: center; gap: 10px;">
            <!-- Logo Surabaya -->
            <div style="flex-shrink: 0; display: flex; align-items: center; justify-content: center;">
                <img src="{{ $logoSurabayaBase64 ?? asset('surabaya-city.png') }}" onerror="this.onerror=null; this.src='/surabaya-city.png'" alt="Logo Kota Surabaya" style="width: 52px; height: 52px; object-fit: contain; display: block;">
            </div>
            <!-- Teks KOP -->
            <div style="text-align: center; flex: 1; font-family: 'Times New Roman', Times, serif;">
                <div style="font-size: 10px; font-weight: bold; text-transform: uppercase; letter-spacing: 0.5px; line-height: 1.2;">PEMERINTAH KOTA SURABAYA</div>
                <div style="font-size: 10px; font-weight: bold; text-transform: uppercase; letter-spacing: 0.5px; line-height: 1.2;">DINAS KESEHATAN KOTA SURABAYA</div>
                <div style="font-size: 13px; font-weight: 900; text-transform: uppercase; letter-spacing: 0.8px; line-height: 1.2; margin-top: 1px;">PUSKESMAS KALIJUDAN</div>
                <div style="font-size: 9px; font-family: Arial, sans-serif; line-height: 1.2; margin-top: 1px;">Jl. Kalijudan No. 123 Surabaya 60114</div>
                <div style="font-size: 9px; font-family: Arial, sans-serif; line-height: 1.2;">Telp. (031) 3824566</div>
            </div>
        </div>
    </div>

    <!-- Tanggal & Dokter -->
    <div style="display: flex; justify-content: space-between; align-items: flex-start; font-size: 11.5px; font-family: 'Times New Roman', Times, serif; margin-bottom: 12px;">
        <div>
            <p style="font-weight: bold; font-size: 12.5px; margin: 0;" x-text="cetakDokter || 'Dokter Pemeriksa'"></p>
            <p style="font-family: Arial, Helvetica, sans-serif; font-size: 10px; margin: 2px 0 0 0;" x-text="cetakSip || 'SIP.'"></p>
        </div>
        <div style="text-align: right;">
            <p style="margin: 0;"><span x-text="cetakKota || 'Surabaya'"></span>, <span x-text="cetakTanggal"></span></p>
        </div>
    </div>

    <!-- Daftar R/ Obat -->
    <div style="font-family: 'Times New Roman', Times, serif; font-size: 11.5px; margin: 10px 0;">
        <template x-for="(obat, idx) in filteredObatCetak" :key="idx">
            <div style="margin-bottom: 12px;">
                <div style="display: flex; align-items: baseline; justify-content: space-between;">
                    <div style="display: flex; align-items: baseline; gap: 8px;">
                        <span style="font-size: 17px; font-weight: bold; font-style: italic; line-height: 1;">R/</span>
                        <span style="font-weight: bold; font-size: 12.5px;" x-text="obat.nama"></span>
                    </div>
                    <div style="text-align: right; font-weight: bold; font-size: 11.5px;">
                        <span>no. </span>
                        <span style="text-decoration: underline;" x-text="toRoman(obat.jumlah_obat)"></span>
                    </div>
                </div>
                <div style="padding-left: 22px; font-size: 11px; margin-top: 1px;" x-show="formatSignaResep(obat)">
                    <span x-text="formatSignaResep(obat)"></span>
                </div>
                <!-- Garis Penutup Resep & Paraf -->
                <div style="display: flex; align-items: center; margin-top: 3px;">
                    <div style="flex: 1; border-bottom: 1px solid #000;"></div>
                    <div style="width: 20px; text-align: right; line-height: 0;">
                        <svg style="width: 18px; height: 9px;" viewBox="0 0 40 20" fill="none" stroke="#000">
                            <path d="M5 12 Q20 2 28 10 Q35 18 38 12" stroke-width="2" stroke-linecap="round"/>
                        </svg>
                    </div>
                </div>
            </div>
        </template>

        <!-- Paraf Penutup Akhir Resep (Tanda obat terakhir dokter di bagian tengah) -->
        <div style="display: flex; justify-content: center; align-items: center; padding-top: 4px; padding-bottom: 4px; text-align: center; margin: 0 auto;" x-show="filteredObatCetak.length > 0">
            <div style="width: 100px; text-align: center; margin: 0 auto;">
                <svg style="width: 75px; height: 32px; display: inline-block; margin: 0 auto;" viewBox="0 0 120 50" fill="none" stroke="#000">
                    <path d="M10 10 Q40 50 60 25 T110 40" stroke-width="2" stroke-linecap="round"/>
                </svg>
            </div>
        </div>
    </div>

    <!-- Catatan Khusus / Anjuran Dokter -->
    <div style="border-top: 1px dashed #333; padding-top: 5px; margin-top: 8px; font-family: 'Times New Roman', Times, serif; font-size: 11px; line-height: 1.4;" x-show="catatanKhusus && catatanKhusus.trim()">
        <div style="font-weight: bold; font-style: italic;">Catatan / Anjuran Dokter:</div>
        <div style="white-space: pre-line; margin-top: 2px; padding-left: 4px;" x-text="catatanKhusus"></div>
    </div>

    <!-- Footer Pro Pasien -->
    <div style="border-top: 1.5px solid #000; padding-top: 8px; margin-top: 12px; font-family: 'Times New Roman', Times, serif; font-size: 11px; line-height: 1.5;">
        <table style="width: 100%; border-collapse: collapse; border: none;">
            <tr style="border: none;">
                <td style="width: 55px; font-weight: bold; border: none; padding: 1px 0;">Pro</td>
                <td style="border: none; padding: 1px 0;">: <strong style="text-transform: uppercase; font-size: 11.5px;">{{ $prb->pasien->nama }}</strong></td>
            </tr>
            <tr style="border: none;">
                <td style="font-weight: bold; border: none; padding: 1px 0;">Umur</td>
                <td style="border: none; padding: 1px 0;">
                    <div style="display: flex; justify-content: space-between;">
                        <span>: {{ $prb->pasien->tanggal_lahir ? \Carbon\Carbon::parse($prb->pasien->tanggal_lahir)->age : '-' }} Thn</span>
                        <span>BB : ............... kg</span>
                    </div>
                </td>
            </tr>
            <tr style="border: none;">
                <td style="font-weight: bold; border: none; padding: 1px 0;">No. RM</td>
                <td style="border: none; padding: 1px 0;">: {{ $prb->pasien->no_rm ?? 'RM-'.$prb->pasien->nik }}</td>
            </tr>
            <tr style="border: none;">
                <td style="font-weight: bold; border: none; padding: 1px 0;">Alamat</td>
                <td style="border: none; padding: 1px 0;">: {{ $prb->pasien->alamat ?? '-' }}</td>
            </tr>
        </table>
    </div>
</div>
</div> <!-- End x-data="showPrbPage()" -->
@endsection

@push('scripts')
<script>
function showPrbPage() {
    return {
        showModalCetak: false,
        cetakFilter: @json($isDokterCetak ? 'prb' : 'all'), // 'all', 'prb', 'non_prb'
        cetakDokter: @json($defaultDokterNama),
        cetakSip: @json($defaultDokterSip),
        cetakKota: 'Surabaya',
        cetakTanggal: '',
        cetakFormatNo: 'romawi', // 'romawi' atau 'angka'
        catatanKhusus: '',
        isGeneratingPdf: false,
        obatList: [],

        get filteredObatCetak() {
            if (this.cetakFilter === 'prb') {
                return this.obatList.filter(o => o.kategori === 'prb');
            }
            if (this.cetakFilter === 'non_prb') {
                return this.obatList.filter(o => o.kategori === 'non_prb');
            }
            return this.obatList;
        },

        pilihDokterPemeriksa(docId) {
            if (!docId) return;
            const doctors = @json($daftarDokterPemeriksa ?? []);
            const doc = doctors.find(d => String(d.id) === String(docId));
            if (doc) {
                this.cetakDokter = doc.nama;
                this.cetakSip = doc.sip;
            }
        },

        bukaModalCetakRiwayat(payload) {
            this.cetakTanggal = payload.tanggal || '';
            this.obatList = payload.obatList || [];
            this.cetakDokter = payload.dokter || @json($defaultDokterNama);
            this.cetakSip = payload.sip || @json($defaultDokterSip);
            this.catatanKhusus = payload.catatan || '';
            this.cetakFilter = @json($isDokterCetak ? 'prb' : 'all');
            this.showModalCetak = true;
        },

        toRoman(num) {
            num = parseInt(num) || 0;
            if (num <= 0) return '';
            const lookup = {
                M: 1000, CM: 900, D: 500, CD: 400,
                C: 100, XC: 90, L: 50, XL: 40,
                X: 10, IX: 9, V: 5, IV: 4, I: 1
            };
            let roman = '';
            for (let i in lookup) {
                while (num >= lookup[i]) {
                    roman += i;
                    num -= lookup[i];
                }
            }
            return roman;
        },

        formatSignaResep(signaOrObat) {
            let s = '';
            if (typeof signaOrObat === 'object' && signaOrObat !== null) {
                s = (signaOrObat.signa || '').trim();
                if (!s && signaOrObat.signa1) {
                    s = `${signaOrObat.signa1} x ${signaOrObat.signa2 || 1}`;
                }
            } else {
                s = (signaOrObat || '').trim();
            }
            if (!s) s = '1 x 1';

            let cleanSigna = s.replace(/^s\.?\s*/i, '').trim();
            if (cleanSigna) {
                return `S. ${cleanSigna}`;
            }
            return 'S. 1 x 1';
        },

        downloadResepPdf() {
            if (this.filteredObatCetak.length === 0 || this.isGeneratingPdf) return;
            this.isGeneratingPdf = true;

            const form = document.createElement('form');
            form.method = 'POST';
            form.action = '{{ route("admin.prb.resep.download-pdf") }}';
            form.style.display = 'none';

            const csrfInput = document.createElement('input');
            csrfInput.type = 'hidden';
            csrfInput.name = '_token';
            csrfInput.value = '{{ csrf_token() }}';
            form.appendChild(csrfInput);

            const fields = {
                pasien_nama: @json($prb->pasien->nama ?? 'Pasien'),
                pasien_umur: @json($prb->pasien->tanggal_lahir ? \Carbon\Carbon::parse($prb->pasien->tanggal_lahir)->age . ' Thn' : '-'),
                pasien_no_rm: @json($prb->pasien->no_rm ?? ($prb->pasien->nik ?? '-')),
                pasien_alamat: @json($prb->pasien->alamat ?? '-'),
                dokter: this.cetakDokter || '',
                sip: this.cetakSip || '',
                kota: this.cetakKota || 'Surabaya',
                tanggal: this.cetakTanggal || '',
                catatan: this.catatanKhusus || '',
                filter: this.cetakFilter || 'all',
                format_nomor: this.cetakFormatNomor || 'romawi',
                obat_list: JSON.stringify(this.obatList || [])
            };

            for (const key in fields) {
                const input = document.createElement('input');
                input.type = 'hidden';
                input.name = key;
                input.value = fields[key] || '';
                form.appendChild(input);
            }

            document.body.appendChild(form);
            form.submit();
            setTimeout(() => {
                if (form.parentNode) {
                    form.parentNode.removeChild(form);
                }
                this.isGeneratingPdf = false;
            }, 2000);
        },

        eksekusiPrint() {
            window.print();
        }
    }
}
</script>
@endpush
