<?php

namespace App\Http\Controllers;

use App\Models\LogAktivitas;
use App\Models\RiwayatPengambilanObatPrb;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;

class FarmasiPrbController extends Controller
{
    /**
     * Tampilkan tabel antrean resep farmasi khusus pasien PRB
     */
    public function index(Request $request)
    {
        // Cari tanggal terakhir ada data resep obat pasien PRB
        $latestRiwayat = RiwayatPengambilanObatPrb::has('obatPrb')
            ->whereNotNull('tanggal_diambil')
            ->latest('tanggal_diambil')
            ->first();

        $latestDateAvailable = $latestRiwayat?->tanggal_diambil?->format('Y-m-d')
            ?? RiwayatPengambilanObatPrb::has('obatPrb')->latest('created_at')->first()?->created_at?->format('Y-m-d');

        // Tanggal filter yang dipilih (default: 'semua' agar tidak auto-terkunci di hari ini saat buka atau search)
        $tanggal = $request->get('tanggal');
        if ($request->filled('q')) {
            // Saat mencari nama/obat, cari di semua waktu kecuali jika user secara spesifik memilih tanggal bukan hari ini
            if (! $request->has('tanggal') || $request->get('tanggal') === Carbon::today()->format('Y-m-d')) {
                $tanggal = 'semua';
            }
        } elseif (! $request->has('tanggal')) {
            $tanggal = 'semua';
        }

        $query = RiwayatPengambilanObatPrb::with(['pasienPrb.pasien', 'obatPrb', 'pencatat', 'petugasFarmasi'])
            ->has('obatPrb');

        // Filter tanggal jika tidak memilih 'semua'
        if ($tanggal && $tanggal !== 'semua') {
            $query->where(function ($q) use ($tanggal) {
                $q->whereDate('tanggal_diambil', $tanggal)
                    ->orWhere(function ($sq) use ($tanggal) {
                        $sq->whereNull('tanggal_diambil')
                            ->whereDate('created_at', $tanggal);
                    });
            });
        }

        // Pencarian (Nama, No RM, NIK, Alamat, Pencatat/Dokter, Diagnosa, Kode Diagnosa, Nama Obat)
        if ($request->filled('q')) {
            $search = trim($request->get('q'));
            $query->where(function ($q) use ($search) {
                $q->whereHas('pasienPrb.pasien', function ($qp) use ($search) {
                    $qp->where('nama', 'like', "%{$search}%")
                        ->orWhere('no_rm', 'like', "%{$search}%")
                        ->orWhere('nik', 'like', "%{$search}%")
                        ->orWhere('alamat', 'like', "%{$search}%");
                })->orWhereHas('pencatat', function ($qn) use ($search) {
                    $qn->where('nama', 'like', "%{$search}%");
                })->orWhere(function ($qr) use ($search) {
                    $qr->where('diagnosa', 'like', "%{$search}%")
                        ->orWhere('kode_diagnosa', 'like', "%{$search}%");
                })->orWhereHas('pasienPrb', function ($qprb) use ($search) {
                    $qprb->where('diagnosa', 'like', "%{$search}%");
                })->orWhereHas('obatPrb', function ($qo) use ($search) {
                    $qo->where('nama_obat', 'like', "%{$search}%");
                });
            });
        }

        $riwayats = $query->orderBy('id', 'desc')
            ->paginate($request->integer('per_page', 25))
            ->withQueryString();

        // Hitung total resep dokter untuk pasien PRB hari ini
        $totalResepHariIni = RiwayatPengambilanObatPrb::has('obatPrb')
            ->where(function ($q) {
                $today = Carbon::today()->format('Y-m-d');
                $q->whereDate('tanggal_diambil', $today)
                    ->orWhereDate('created_at', $today);
            })
            ->count();

        return view('admin.prb.farmasi.index', compact(
            'riwayats',
            'tanggal',
            'latestDateAvailable',
            'totalResepHariIni'
        ));
    }

    /**
     * Tampilkan detail resep riwayat obat (Halaman SIMPUS Kunjungan Obat)
     */
    public function show($id)
    {
        $riwayat = RiwayatPengambilanObatPrb::with(['pasienPrb.pasien', 'obatPrb', 'pencatat', 'petugasFarmasi'])->findOrFail($id);

        if (request()->wantsJson() || request()->ajax()) {
            $obatFingerprint = $riwayat->obatPrb->map(function ($o) {
                return "{$o->id}:{$o->nama_obat}:{$o->signa}:{$o->jumlah_obat}";
            })->implode('|');

            return response()->json([
                'status' => 'success',
                'data' => [
                    'id' => $riwayat->id,
                    'updated_at' => $riwayat->updated_at?->toISOString(),
                    'timestamp' => $riwayat->updated_at?->timestamp ?? 0,
                    'fingerprint' => md5($obatFingerprint.'-'.($riwayat->updated_at?->timestamp ?? 0)),
                    'pencatat' => [
                        'nama' => $riwayat->pencatat?->nama ?? 'Dokter Pemeriksa',
                        'nama_gelar' => $riwayat->pencatat?->nama_gelar ?? 'Dokter Pemeriksa',
                    ],
                    'obat_prb' => $riwayat->obatPrb,
                ],
            ]);
        }

        $pasien = $riwayat->pasienPrb?->pasien;
        $dokter = $riwayat->pencatat;
        $obatPrbs = $riwayat->obatPrb;

        $isPureAdmin = (auth()->user()?->isAdmin() ?? false) && ! (auth()->user()?->isDokter() ?? false);
        $daftarPetugasFarmasi = $isPureAdmin
            ? User::with('pegawai')
                ->where('is_active', true)
                ->orderBy('nama')
                ->get()
                ->filter(fn (User $u): bool => $u->isFarmasi())
                ->values()
            : collect();

        return view('admin.prb.farmasi.show', compact('riwayat', 'pasien', 'dokter', 'obatPrbs', 'isPureAdmin', 'daftarPetugasFarmasi'));
    }

    /**
     * Proses pemberian obat oleh petugas farmasi (Beri Obat)
     */
    public function beriObat(Request $request, $id)
    {
        $riwayat = RiwayatPengambilanObatPrb::with('obatPrb')->findOrFail($id);

        // Cek kesesuaian obat yang dikirim farmasi dengan data di database saat ini
        $submittedObatIds = collect($request->obat ?? [])->pluck('id')->filter()->map(fn ($oid) => (int) $oid)->toArray();
        $existingObatIds = $riwayat->obatPrb->pluck('id')->toArray();

        $isObatOutdated = count(array_diff($submittedObatIds, $existingObatIds)) > 0
            || count(array_diff($existingObatIds, $submittedObatIds)) > 0;

        if ($isObatOutdated) {
            return redirect()->route('admin.prb.farmasi.show', $riwayat->id)
                ->with('resep_diperbarui', 'Pemberian obat dibatalkan karena Dokter baru saja memperbarui resep pasien ini. Silakan periksa kembali daftar obat terbaru sebelum menyerahkan ke pasien.');
        }

        $request->validate([
            'obat' => 'required|array',
            'obat.*.id' => 'required|exists:obat_prbs,id',
            'obat.*.status_pemberian' => 'required|in:sudah,kosong,belum',
            'obat.*.jumlah_kurang' => 'nullable|integer|min:1',
            'obat.*.catatan_farmasi' => 'nullable|string|max:255',
            'petugas_farmasi_id' => 'nullable|integer|exists:pengguna,id',
        ]);

        $adaStokKosong = false;
        $adaBelum = false;
        $adaSudah = false;

        foreach ($request->obat as $obatItem) {
            $obat = $riwayat->obatPrb->firstWhere('id', $obatItem['id']);
            if ($obat) {
                $status = $obatItem['status_pemberian'];
                $jumlahKurang = $status === 'kosong' && ! empty($obatItem['jumlah_kurang'])
                    ? (int) $obatItem['jumlah_kurang']
                    : null;

                $obat->update([
                    'status_pemberian' => $status,
                    'jumlah_kurang' => $jumlahKurang,
                    'catatan_farmasi' => $obatItem['catatan_farmasi'] ?? null,
                ]);

                if ($status === 'kosong') {
                    $adaStokKosong = true;
                } elseif ($status === 'sudah') {
                    $adaSudah = true;
                } else {
                    $adaBelum = true;
                }
            }
        }

        // Tentukan status keseluruhan resep di tabel luar
        if ($adaStokKosong) {
            $statusFarmasi = 'tidak_lengkap';
            $pesan = 'Pemberian obat telah disimpan dengan status: Sudah Diberikan Tidak Lengkap (ada stok kosong).';
        } elseif ($adaSudah && ! $adaBelum) {
            $statusFarmasi = 'sudah';
            $pesan = 'Seluruh obat resep telah berhasil diberikan lengkap kepada pasien.';
        } elseif ($adaSudah && $adaBelum) {
            $statusFarmasi = 'tidak_lengkap';
            $pesan = 'Sebagian obat telah diberikan kepada pasien.';
        } else {
            $statusFarmasi = 'belum';
            $pesan = 'Status obat disimpan sebagai belum dipersiapkan / belum diberikan.';
        }

        $isPureAdmin = (auth()->user()?->isAdmin() ?? false) && ! (auth()->user()?->isDokter() ?? false);
        $petugasFarmasiId = ($isPureAdmin && $request->filled('petugas_farmasi_id'))
            ? (int) $request->input('petugas_farmasi_id')
            : auth()->id();

        $riwayat->update([
            'status_farmasi' => $statusFarmasi,
            'petugas_farmasi_id' => $petugasFarmasiId,
            'waktu_diberikan' => now(),
        ]);

        $namaPasien = $riwayat->pasienPrb?->pasien?->nama ?? 'Pasien';
        $labelStatus = match ($statusFarmasi) {
            'sudah' => 'Lengkap (Sudah Diberikan)',
            'tidak_lengkap' => 'Tidak Lengkap (Ada Stok Kosong / Sebagian)',
            default => 'Belum Dipersiapkan',
        };

        $logMessage = "Memverifikasi pemberian obat farmasi pasien {$namaPasien} dengan status: {$labelStatus}";
        if ($isPureAdmin && $petugasFarmasiId && $petugasFarmasiId !== auth()->id()) {
            $apoteker = User::find($petugasFarmasiId);
            $namaApoteker = $apoteker?->nama_gelar ?? $apoteker?->nama;
            if ($namaApoteker) {
                $logMessage .= " (apoteker: {$namaApoteker})";
            }
        }

        LogAktivitas::catat('VERIFIKASI_FARMASI', $logMessage);

        return redirect()->route('admin.prb.farmasi.index', [
            'tanggal' => $riwayat->tanggal_diambil?->format('Y-m-d') ?? now()->format('Y-m-d'),
        ])->with('success', $pesan);
    }
}
