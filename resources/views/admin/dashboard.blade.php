@extends('layouts.app')

@section('content')
<!-- Page Heading -->
<header class="mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
    <div>
        <h1 class="block text-2xl font-bold text-gray-800 sm:text-3xl">Dashboard</h1>
        <p class="mt-1 text-sm sm:text-base text-gray-600">Selamat datang kembali, {{ auth()->user()->nama }}.</p>
    </div>
</header>
<!-- End Page Heading -->

@if(auth()->user()?->canAccessPrb())
<!-- 3 Kartu Ringkasan Utama -->
<div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-6">
    <!-- 1. Berobat PRB Hari Ini -->
    <a href="{{ route('admin.prb.register') }}" class="bg-white border border-gray-200 rounded-xl p-4 shadow-2xs hover:border-blue-300 hover:shadow-sm transition-all block">
        <div class="flex items-center justify-between">
            <span class="text-xs font-semibold uppercase tracking-wider text-gray-500">Berobat PRB Hari Ini</span>
            <span class="size-8 rounded-lg bg-blue-50 text-blue-600 flex items-center justify-center">
                <svg class="size-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h5.586a1 1 0 0 1 .707.293l5.414 5.414a1 1 0 0 1 .293.707V19a2 2 0 0 1-2 2z"/></svg>
            </span>
        </div>
        <div class="mt-3 flex items-baseline gap-2">
            <span class="text-2xl font-bold text-gray-900">{{ $berobatHariIni }}</span>
            <span class="text-xs text-gray-500">pasien</span>
        </div>
    </a>

    <!-- 2. Pasien PRB Baru Hari Ini -->
    <a href="{{ route('admin.prb.index') }}" class="bg-white border border-gray-200 rounded-xl p-4 shadow-2xs hover:border-emerald-300 hover:shadow-sm transition-all block">
        <div class="flex items-center justify-between">
            <span class="text-xs font-semibold uppercase tracking-wider text-gray-500">PRB Baru Hari Ini</span>
            <span class="size-8 rounded-lg bg-emerald-50 text-emerald-600 flex items-center justify-center">
                <svg class="size-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 1 1-8 0 4 4 0 0 1 8 0ZM3 20a6 6 0 0 1 12 0v1H3v-1Z"/></svg>
            </span>
        </div>
        <div class="mt-3 flex items-baseline gap-2">
            <span class="text-2xl font-bold text-gray-900">{{ $pasienPrbBaruHariIni }}</span>
            <span class="text-xs text-gray-500">pasien ({{ $pasienPrbBaruBulanIni }} bln ini)</span>
        </div>
    </a>

    <!-- 3. Total Pasien PRB Aktif -->
    <a href="{{ route('admin.prb.index') }}" class="bg-white border border-gray-200 rounded-xl p-4 shadow-2xs hover:border-teal-300 hover:shadow-sm transition-all block">
        <div class="flex items-center justify-between">
            <span class="text-xs font-semibold uppercase tracking-wider text-gray-500">Pasien PRB Aktif</span>
            <span class="size-8 rounded-lg bg-teal-50 text-teal-600 flex items-center justify-center">
                <svg class="size-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 14c1.49-1.46 3-3.21 3-5.5A5.5 5.5 0 0 0 16.5 3c-1.76 0-3 .5-4.5 2-1.5-1.5-2.74-2-4.5-2A5.5 5.5 0 0 0 2 8.5c0 2.3 1.5 4.05 3 5.5l7 7Z"/></svg>
            </span>
        </div>
        <div class="mt-3 flex items-baseline gap-2">
            <span class="text-2xl font-bold text-gray-900">{{ $totalPasienPrbAktif }}</span>
            <span class="text-xs text-gray-500">dari {{ $totalPasienPrb }} terdaftar</span>
        </div>
    </a>
</div>

<!-- 2 Grafik Chart.js -->
<div class="grid grid-cols-1 lg:grid-cols-2 gap-6" x-data="{ rangeDays: 14 }" x-init="window.initDashboardCharts && window.initDashboardCharts(rangeDays)">
    <!-- Chart 1: Pasien Berobat & Mengambil Obat PRB -->
    <div class="bg-white border border-gray-200 rounded-xl shadow-2xs p-5">
        <div class="flex flex-wrap items-start justify-between gap-2 mb-4">
            <div>
                <h2 class="text-base font-bold text-gray-800">Pasien Mengambil Obat PRB</h2>
                <p class="text-xs text-gray-500 mt-0.5">Jumlah pasien yang berobat &amp; mengambil obat PRB per hari.</p>
            </div>
            <div class="flex items-center gap-2">
                <span class="px-2.5 py-1 rounded-lg bg-blue-50 text-blue-700 text-xs font-bold border border-blue-200">
                    Hari Ini: {{ $berobatHariIni }}
                </span>
                <div class="inline-flex rounded-lg border border-gray-200 bg-gray-50 p-0.5 text-[11px] font-semibold">
                    <button type="button" @click="rangeDays = 7; window.updateDashboardCharts && window.updateDashboardCharts(7)" :class="rangeDays === 7 ? 'bg-white text-blue-700 shadow-2xs' : 'text-gray-600'" class="px-2 py-1 rounded-md cursor-pointer transition-colors">7H</button>
                    <button type="button" @click="rangeDays = 14; window.updateDashboardCharts && window.updateDashboardCharts(14)" :class="rangeDays === 14 ? 'bg-white text-blue-700 shadow-2xs' : 'text-gray-600'" class="px-2 py-1 rounded-md cursor-pointer transition-colors">14H</button>
                </div>
            </div>
        </div>
        <div class="relative h-64">
            <canvas id="chartBerobatPrb"></canvas>
            <div id="chartBerobatFallback" class="hidden h-full items-center justify-center text-xs text-gray-400 text-center px-4">
                Grafik membutuhkan koneksi ke Chart.js CDN. Data hari ini: {{ $berobatHariIni }} pasien.
            </div>
        </div>
    </div>

    <!-- Chart 2: Pasien PRB Baru Ditambahkan -->
    <div class="bg-white border border-gray-200 rounded-xl shadow-2xs p-5">
        <div class="flex flex-wrap items-start justify-between gap-2 mb-4">
            <div>
                <h2 class="text-base font-bold text-gray-800">Pasien PRB Baru Ditambahkan</h2>
                <p class="text-xs text-gray-500 mt-0.5">Jumlah pendaftaran pasien PRB baru per hari.</p>
            </div>
            <div class="flex items-center gap-2">
                <span class="px-2.5 py-1 rounded-lg bg-emerald-50 text-emerald-700 text-xs font-bold border border-emerald-200">
                    Hari Ini: {{ $pasienPrbBaruHariIni }}
                </span>
                <div class="inline-flex rounded-lg border border-gray-200 bg-gray-50 p-0.5 text-[11px] font-semibold">
                    <button type="button" @click="rangeDays = 7; window.updateDashboardCharts && window.updateDashboardCharts(7)" :class="rangeDays === 7 ? 'bg-white text-emerald-700 shadow-2xs' : 'text-gray-600'" class="px-2 py-1 rounded-md cursor-pointer transition-colors">7H</button>
                    <button type="button" @click="rangeDays = 14; window.updateDashboardCharts && window.updateDashboardCharts(14)" :class="rangeDays === 14 ? 'bg-white text-emerald-700 shadow-2xs' : 'text-gray-600'" class="px-2 py-1 rounded-md cursor-pointer transition-colors">14H</button>
                </div>
            </div>
        </div>
        <div class="relative h-64">
            <canvas id="chartPasienPrbBaru"></canvas>
            <div id="chartPasienBaruFallback" class="hidden h-full items-center justify-center text-xs text-gray-400 text-center px-4">
                Grafik membutuhkan koneksi ke Chart.js CDN. Data hari ini: {{ $pasienPrbBaruHariIni }} pasien.
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js"></script>
<script>
(function () {
    const allLabels = @json($chartLabels);
    const allBerobat = @json($chartBerobatData);
    const allPasienBaru = @json($chartPasienBaruData);

    let berobatChart = null;
    let baruChart = null;

    function getSliced(days) {
        const count = days === 7 ? 7 : allLabels.length;
        const start = Math.max(0, allLabels.length - count);
        return {
            labels: allLabels.slice(start),
            berobat: allBerobat.slice(start),
            baru: allPasienBaru.slice(start),
        };
    }

    function renderCharts(days) {
        if (typeof window.Chart === 'undefined') {
            document.getElementById('chartBerobatPrb')?.classList.add('hidden');
            document.getElementById('chartPasienPrbBaru')?.classList.add('hidden');
            const f1 = document.getElementById('chartBerobatFallback');
            const f2 = document.getElementById('chartPasienBaruFallback');
            if (f1) { f1.classList.remove('hidden'); f1.classList.add('flex'); }
            if (f2) { f2.classList.remove('hidden'); f2.classList.add('flex'); }
            return;
        }

        const data = getSliced(days);

        const ctx1 = document.getElementById('chartBerobatPrb')?.getContext('2d');
        if (ctx1) {
            if (berobatChart) berobatChart.destroy();
            berobatChart = new Chart(ctx1, {
                type: 'bar',
                data: {
                    labels: data.labels,
                    datasets: [{
                        label: 'Pasien Mengambil Obat PRB',
                        data: data.berobat,
                        backgroundColor: data.labels.map((_, idx) => idx === data.labels.length - 1 ? '#2563eb' : '#93c5fd'),
                        borderRadius: 6,
                        maxBarThickness: 32,
                    }],
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { display: false },
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            ticks: { precision: 0 },
                            grid: { color: '#f1f5f9' },
                        },
                        x: {
                            grid: { display: false },
                            ticks: { font: { size: 11 } },
                        },
                    },
                },
            });
        }

        const ctx2 = document.getElementById('chartPasienPrbBaru')?.getContext('2d');
        if (ctx2) {
            if (baruChart) baruChart.destroy();
            baruChart = new Chart(ctx2, {
                type: 'bar',
                data: {
                    labels: data.labels,
                    datasets: [{
                        label: 'Pasien PRB Baru',
                        data: data.baru,
                        backgroundColor: data.labels.map((_, idx) => idx === data.labels.length - 1 ? '#059669' : '#6ee7b7'),
                        borderRadius: 6,
                        maxBarThickness: 32,
                    }],
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { display: false },
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            ticks: { precision: 0 },
                            grid: { color: '#f1f5f9' },
                        },
                        x: {
                            grid: { display: false },
                            ticks: { font: { size: 11 } },
                        },
                    },
                },
            });
        }
    }

    window.initDashboardCharts = renderCharts;
    window.updateDashboardCharts = renderCharts;

    document.addEventListener('DOMContentLoaded', function () {
        if (!berobatChart && !baruChart) {
            renderCharts(14);
        }
    });
})();
</script>
@endpush
@endif
@endsection
