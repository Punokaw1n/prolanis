<?php

use App\Http\Controllers\AuthController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    if (auth()->check()) {
        return redirect()->route('admin.dashboard');
    }

    return redirect()->route('login');
});

// Auth Routes
Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login')->middleware('guest');
Route::post('/login', [AuthController::class, 'login'])->middleware('guest');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout')->middleware('auth');

use App\Http\Controllers\ConsentPubController;
use App\Http\Controllers\DatabaseBackupController;
use App\Http\Controllers\EvaluasiKehadiranController;
use App\Http\Controllers\FarmasiPrbController;
use App\Http\Controllers\ImportController;
use App\Http\Controllers\JadwalLayananController;
use App\Http\Controllers\LaporanPrbController;
use App\Http\Controllers\LogAktivitasController;
use App\Http\Controllers\PasienAuthController;
use App\Http\Controllers\PasienController;
use App\Http\Controllers\PasienPrbController;
use App\Http\Controllers\PasienSrkController;
use App\Http\Controllers\PersetujuanController;
use App\Http\Controllers\PetugasController;
use App\Http\Controllers\PortalPasienController;
use App\Http\Controllers\TemplatePersetujuanController;
use App\Models\JadwalLayanan;
use App\Models\LogAktivitas;
use App\Models\Pasien;
use App\Models\PasienPrb;
use App\Models\RiwayatPengambilanObatPrb;
use Carbon\Carbon;

// Admin & Petugas Routes
Route::middleware(['auth', 'role:admin,petugas'])->prefix('admin')->group(function () {
    Route::get('/dashboard', function () {
        $today = Carbon::today();
        $startDate = $today->copy()->subDays(13);

        $totalPasien = Pasien::count();
        $totalPasienPrb = PasienPrb::count();
        $totalPasienPrbAktif = PasienPrb::where('status_keaktifan', 'aktif')->count();
        $resepPrbBelum = RiwayatPengambilanObatPrb::where('status_farmasi', 'belum')
            ->whereHas('obatPrb')
            ->count();
        $totalJadwal = JadwalLayanan::count();

        // Hitung jumlah pasien berobat / mengambil obat PRB per hari (14 hari terakhir)
        $berobatRows = RiwayatPengambilanObatPrb::query()
            ->whereNotNull('tanggal_diambil')
            ->whereDate('tanggal_diambil', '>=', $startDate->toDateString())
            ->whereDate('tanggal_diambil', '<=', $today->toDateString())
            ->get(['pasien_prb_id', 'tanggal_diambil'])
            ->groupBy(fn ($r) => Carbon::parse($r->tanggal_diambil)->toDateString())
            ->map(fn ($items) => $items->pluck('pasien_prb_id')->unique()->count());

        // Hitung jumlah pasien PRB baru ditambahkan per hari (14 hari terakhir)
        $pasienBaruRows = PasienPrb::query()
            ->whereDate('tanggal_terdaftar', '>=', $startDate->toDateString())
            ->whereDate('tanggal_terdaftar', '<=', $today->toDateString())
            ->get(['id', 'tanggal_terdaftar'])
            ->groupBy(fn ($p) => Carbon::parse($p->tanggal_terdaftar)->toDateString())
            ->map(fn ($items) => $items->count());

        $chartLabels = [];
        $chartBerobatData = [];
        $chartPasienBaruData = [];

        for ($i = 13; $i >= 0; $i--) {
            $date = $today->copy()->subDays($i);
            $dateKey = $date->toDateString();
            $chartLabels[] = $i === 0 ? 'Hari Ini ('.$date->translatedFormat('d M').')' : $date->translatedFormat('d M');
            $chartBerobatData[] = (int) ($berobatRows[$dateKey] ?? 0);
            $chartPasienBaruData[] = (int) ($pasienBaruRows[$dateKey] ?? 0);
        }

        $berobatHariIni = (int) ($berobatRows[$today->toDateString()] ?? 0);
        $pasienPrbBaruHariIni = (int) ($pasienBaruRows[$today->toDateString()] ?? 0);
        $pasienPrbBaruBulanIni = PasienPrb::whereYear('tanggal_terdaftar', $today->year)
            ->whereMonth('tanggal_terdaftar', $today->month)
            ->count();

        $upcomingJadwal = JadwalLayanan::where('tanggal', '>=', $today)
            ->orderBy('tanggal', 'asc')
            ->take(4)
            ->get();

        $recentLogs = LogAktivitas::with('user')
            ->orderBy('created_at', 'desc')
            ->take(5)
            ->get();

        return view('admin.dashboard', compact(
            'totalPasien',
            'totalPasienPrb',
            'totalPasienPrbAktif',
            'resepPrbBelum',
            'totalJadwal',
            'upcomingJadwal',
            'recentLogs',
            'chartLabels',
            'chartBerobatData',
            'chartPasienBaruData',
            'berobatHariIni',
            'pasienPrbBaruHariIni',
            'pasienPrbBaruBulanIni'
        ));
    })->name('admin.dashboard');

    // Pasien Routes (Admin & Petugas)
    Route::get('/pasien', [PasienController::class, 'index'])->name('admin.pasien.index');
    Route::get('/pasien/{id}', [PasienController::class, 'show'])->name('admin.pasien.show');
    Route::put('/pasien/{id}', [PasienController::class, 'update'])->name('admin.pasien.update');
    Route::put('/pasien/{id}/toggle-status', [PasienController::class, 'toggleStatus'])->name('admin.pasien.toggle-status');

    // Program Rujuk Balik (PRB) - Khusus Dokter, Farmasi & Admin
    Route::middleware('role:prb')->group(function () {
        Route::prefix('prb')->group(function () {
            // Farmasi PRB - Khusus Farmasi & Admin
            Route::middleware('role:farmasi')->group(function () {
                Route::get('/farmasi', [FarmasiPrbController::class, 'index'])->name('admin.prb.farmasi.index');
                Route::get('/farmasi/{id}', [FarmasiPrbController::class, 'show'])->name('admin.prb.farmasi.show');
                Route::post('/farmasi/{id}/beri-obat', [FarmasiPrbController::class, 'beriObat'])->name('admin.prb.farmasi.beri-obat');
            });

            Route::post('/resep/download-pdf', [PasienPrbController::class, 'downloadResepPdf'])->name('admin.prb.resep.download-pdf');
            Route::get('/', [PasienPrbController::class, 'index'])->name('admin.prb.index');
            Route::get('/register', [PasienPrbController::class, 'register'])->name('admin.prb.register');
            Route::get('/register/export', [PasienPrbController::class, 'exportRegister'])->name('admin.prb.register.export');
            Route::get('/register/cetak', [PasienPrbController::class, 'cetakRegister'])->name('admin.prb.register.cetak');
            // Laporan PRB (Admin, Dokter & Farmasi)
            Route::middleware('role:admin,dokter,farmasi')->group(function () {
                Route::get('/laporan', [LaporanPrbController::class, 'index'])->name('admin.prb.laporan.index');
                Route::get('/laporan/belum-ambil-obat', [LaporanPrbController::class, 'belumAmbilObat'])->name('admin.prb.laporan.belum-ambil-obat');
                Route::get('/laporan/belum-ambil-obat/export', [LaporanPrbController::class, 'exportBelumAmbilObat'])->name('admin.prb.laporan.belum-ambil-obat.export');
                Route::get('/laporan/tidak-aktif', [LaporanPrbController::class, 'tidakAktif'])->name('admin.prb.laporan.tidak-aktif');
                Route::get('/laporan/tidak-aktif/export', [LaporanPrbController::class, 'exportTidakAktif'])->name('admin.prb.laporan.tidak-aktif.export');
                Route::get('/laporan/aktif', [LaporanPrbController::class, 'aktif'])->name('admin.prb.laporan.aktif');
                Route::get('/laporan/aktif/export', [LaporanPrbController::class, 'exportAktif'])->name('admin.prb.laporan.aktif.export');
            });
            // Pengingat WA - Khusus Dokter & Admin (Bukan Apoteker / Asisten Apoteker)
            Route::middleware('role:pengingat')->group(function () {
                Route::get('/pengingat', [PasienPrbController::class, 'pengingat'])->name('admin.prb.pengingat');
                Route::post('/pengingat/{id}/tandai', [PasienPrbController::class, 'tandaiDiingatkan'])->name('admin.prb.pengingat.tandai');
            });
            Route::get('/create', [PasienPrbController::class, 'create'])->name('admin.prb.create');
            Route::post('/check-nik', [PasienPrbController::class, 'checkNik'])->name('admin.prb.check-nik');
            Route::post('/', [PasienPrbController::class, 'store'])->name('admin.prb.store');
            Route::get('/{id}', [PasienPrbController::class, 'show'])->name('admin.prb.show');
            Route::put('/{id}/toggle-status', [PasienPrbController::class, 'toggleStatus'])->name('admin.prb.toggle-status');
            // Hapus Pasien PRB & Toggle Izin Darurat Ambil Awal - Khusus Admin
            Route::middleware('role:admin')->group(function () {
                Route::put('/{id}/toggle-early-pickup', [PasienPrbController::class, 'toggleEarlyPickup'])->name('admin.prb.toggle-early-pickup');
                Route::delete('/{id}/riwayat/bulk-destroy', [PasienPrbController::class, 'bulkDestroyRiwayat'])->name('admin.prb.riwayat.bulk-destroy');
                Route::delete('/{id}', [PasienPrbController::class, 'destroy'])->name('admin.prb.destroy');
            });
            // Riwayat Pengambilan Obat (Catat, Edit, Hapus) - Khusus Dokter & Admin
            Route::middleware('role:dokter')->group(function () {
                Route::get('/{id}/riwayat/create', [PasienPrbController::class, 'createRiwayat'])->name('admin.prb.riwayat.create');
                Route::post('/{id}/riwayat', [PasienPrbController::class, 'storeRiwayat'])->name('admin.prb.riwayat.store');
                Route::get('/riwayat/{riwayat_id}/edit', [PasienPrbController::class, 'editRiwayat'])->name('admin.prb.riwayat.edit');
                Route::put('/riwayat/{riwayat_id}', [PasienPrbController::class, 'updateRiwayat'])->name('admin.prb.riwayat.update');
                Route::delete('/riwayat/{riwayat_id}', [PasienPrbController::class, 'destroyRiwayat'])->name('admin.prb.riwayat.destroy');
            });
        });

        // Import PRB & Obat
        Route::get('/import/prb', [ImportController::class, 'showPrb'])->name('admin.import.prb');
        Route::get('/import/prb/template', [ImportController::class, 'downloadTemplatePrb'])->name('admin.import.prb.template');
        Route::post('/import/prb', [ImportController::class, 'importPrb'])->name('admin.import.prb.process');
        Route::get('/import/obat-prb', [ImportController::class, 'showObatPrb'])->name('admin.import.obat-prb');
        Route::get('/import/obat-prb/template', [ImportController::class, 'downloadTemplateObatPrb'])->name('admin.import.obat-prb.template');
        Route::post('/import/obat-prb', [ImportController::class, 'importObatPrb'])->name('admin.import.obat-prb.process');
        Route::get('/import/obat-umum', [ImportController::class, 'showObatUmum'])->name('admin.import.obat-umum');
        Route::get('/import/obat-umum/template', [ImportController::class, 'downloadTemplateObatUmum'])->name('admin.import.obat-umum.template');
        Route::post('/import/obat-umum', [ImportController::class, 'importObatUmum'])->name('admin.import.obat-umum.process');
        Route::middleware('role:admin')->delete('/import/master-obat/{id}', [ImportController::class, 'destroyMasterObat'])->name('admin.import.master-obat.destroy');
    });

    // Menu & Fitur Khusus Admin (Petugas, Prolanis, Informed Consent, Log Aktivitas)
    Route::middleware('role:admin')->group(function () {
        // Data Petugas
        Route::post('/petugas/import', [PetugasController::class, 'processImport'])->name('admin.petugas.import');
        Route::resource('petugas', PetugasController::class, [
            'names' => [
                'index' => 'admin.petugas.index',
                'create' => 'admin.petugas.create',
                'store' => 'admin.petugas.store',
                'edit' => 'admin.petugas.edit',
                'update' => 'admin.petugas.update',
            ],
        ])->except(['destroy']);
        Route::patch('/petugas/{petuga}/toggle-status', [PetugasController::class, 'toggleStatus'])->name('admin.petugas.toggle-status');

        // Prolanis
        Route::get('/peserta-terjadwal', [JadwalLayananController::class, 'peserta'])->name('admin.jadwal.peserta');
        Route::get('/jadwal/search-pasien', [JadwalLayananController::class, 'searchPasien'])->name('admin.jadwal.searchPasien');
        Route::resource('jadwal', JadwalLayananController::class, [
            'names' => [
                'index' => 'admin.jadwal.index',
                'create' => 'admin.jadwal.create',
                'store' => 'admin.jadwal.store',
                'edit' => 'admin.jadwal.edit',
                'update' => 'admin.jadwal.update',
                'destroy' => 'admin.jadwal.destroy',
            ],
        ])->except(['show']);
        Route::get('/evaluasi-kehadiran', [EvaluasiKehadiranController::class, 'index'])->name('admin.evaluasi.index');
        Route::post('/evaluasi-kehadiran/{pasien}/konfirmasi', [EvaluasiKehadiranController::class, 'updateKonfirmasi'])->name('admin.evaluasi.konfirmasi');
        Route::get('/import/poliklinik', [ImportController::class, 'showPoliklinik'])->name('admin.import.poliklinik');
        Route::post('/import/poliklinik', [ImportController::class, 'importPoliklinik'])->name('admin.import.poliklinik.process');
        Route::get('/import/apotek', [ImportController::class, 'showApotek'])->name('admin.import.apotek');
        Route::post('/import/apotek', [ImportController::class, 'importApotek'])->name('admin.import.apotek.process');

        // Informed Consent
        Route::get('/template-persetujuan', [TemplatePersetujuanController::class, 'index'])->name('admin.template.index');
        Route::post('/template-persetujuan', [TemplatePersetujuanController::class, 'store'])->name('admin.template.store');
        Route::get('/persetujuan/buat', [PersetujuanController::class, 'create'])->name('admin.persetujuan.create');
        Route::post('/persetujuan/buat', [PersetujuanController::class, 'store'])->name('admin.persetujuan.store');
        Route::get('/persetujuan/{id}', [PersetujuanController::class, 'show'])->name('admin.persetujuan.show');
        Route::get('/persetujuan/{id}/status', [PersetujuanController::class, 'checkStatus'])->name('admin.persetujuan.status');
        Route::get('/persetujuan/{id}/pdf', [PersetujuanController::class, 'exportPdf'])->name('admin.persetujuan.pdf');
        Route::get('/persetujuan', [PersetujuanController::class, 'index'])->name('admin.persetujuan.index');

        // Log Aktivitas
        Route::get('/log-aktivitas', [LogAktivitasController::class, 'index'])->name('admin.log.index');

        // Pasien SRK (Non-PRB WhatsApp Broadcast)
        Route::get('/pasien-srk', [PasienSrkController::class, 'index'])->name('admin.srk.index');
        Route::get('/pasien-srk/export', [PasienSrkController::class, 'export'])->name('admin.srk.export');
        Route::post('/pasien-srk/import', [PasienSrkController::class, 'import'])->name('admin.srk.import');
        Route::get('/pasien-srk/template', [PasienSrkController::class, 'downloadTemplate'])->name('admin.srk.template');
        Route::post('/pasien-srk/pesan', [PasienSrkController::class, 'updateTemplate'])->name('admin.srk.pesan.update');
        Route::post('/pasien-srk/{id}/tandai', [PasienSrkController::class, 'tandaiDihubungi'])->name('admin.srk.tandai');
        Route::delete('/pasien-srk/hapus-semua', [PasienSrkController::class, 'destroyAll'])->name('admin.srk.destroy-all');
        Route::delete('/pasien-srk/{id}', [PasienSrkController::class, 'destroy'])->name('admin.srk.destroy');
        Route::get('/log-aktivitas/export', [LogAktivitasController::class, 'export'])->name('admin.log.export');
        Route::post('/log-aktivitas/prune', [LogAktivitasController::class, 'prune'])->name('admin.log.prune');

        // Backup Database (.sql) - Khusus Admin
        Route::get('/backup-database', [DatabaseBackupController::class, 'download'])->name('admin.database.backup');
    });
});

// Portal Pasien Routes
Route::prefix('portal')->group(function () {
    Route::get('/login', [PasienAuthController::class, 'showLoginForm'])->name('pasien.login');
    Route::post('/login', [PasienAuthController::class, 'login'])->name('pasien.login.process');
    Route::post('/logout', [PasienAuthController::class, 'logout'])->name('pasien.logout');

    Route::middleware('auth:pasien')->group(function () {
        Route::get('/dashboard', [PortalPasienController::class, 'dashboard'])->name('pasien.dashboard');
    });

    // Halaman Tanda Tangan Publik (diakses via QR Code, tanpa login)
    Route::get('/consent/{token}', [ConsentPubController::class, 'show'])->name('consent.show');
    Route::post('/consent/{token}/sign', [ConsentPubController::class, 'sign'])->name('consent.sign');
    Route::get('/consent/{token}/selesai', [ConsentPubController::class, 'selesai'])->name('consent.selesai');
});
