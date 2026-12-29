<?php

namespace App\Http\Controllers;

use App\Exports\LogAktivitasExport;
use App\Models\LogAktivitas;
use App\Models\Pasien;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LogAktivitasController extends Controller
{
    public function index(Request $request)
    {
        $perPage = $request->integer('per_page', 25);
        $query = LogAktivitas::with('user');

        if ($request->filled('q')) {
            $search = trim($request->q);
            $query->where(function ($q) use ($search) {
                $q->where('deskripsi', 'like', "%{$search}%")
                    ->orWhere('aksi', 'like', "%{$search}%")
                    ->orWhere('ip_address', 'like', "%{$search}%")
                    ->orWhereHas('user', function ($uq) use ($search) {
                        $uq->where('nama', 'like', "%{$search}%")
                            ->orWhere('nik', 'like', "%{$search}%");
                    });
            });
        }

        if ($request->filled('aksi')) {
            $query->where('aksi', $request->aksi);
        }

        if ($request->filled('dari_tanggal')) {
            $query->whereDate('created_at', '>=', $request->dari_tanggal);
        }

        if ($request->filled('sampai_tanggal')) {
            $query->whereDate('created_at', '<=', $request->sampai_tanggal);
        }

        $logs = $query->latest('created_at')->paginate($perPage > 0 ? $perPage : 25)->withQueryString();
        $this->attachPatientLinks($logs->getCollection());

        // Ringkasan data untuk header statistik
        $totalLogs = LogAktivitas::count();
        $logTertua = LogAktivitas::oldest('created_at')->value('created_at');
        $logTerbaru = LogAktivitas::latest('created_at')->value('created_at');
        $daftarAksi = LogAktivitas::select('aksi')->distinct()->orderBy('aksi')->pluck('aksi');

        // Hitung estimasi log lama untuk informasi pembersihan
        $countLebih30Hari = LogAktivitas::where('created_at', '<=', now()->subDays(30))->count();
        $countLebih60Hari = LogAktivitas::where('created_at', '<=', now()->subDays(60))->count();
        $countLebih90Hari = LogAktivitas::where('created_at', '<=', now()->subDays(90))->count();

        return view('admin.log.index', compact(
            'logs',
            'totalLogs',
            'logTertua',
            'logTerbaru',
            'daftarAksi',
            'countLebih30Hari',
            'countLebih60Hari',
            'countLebih90Hari'
        ));
    }

    public function export(Request $request): StreamedResponse
    {
        $query = LogAktivitas::with('user');
        $periode = $request->input('periode', 'all');

        switch ($periode) {
            case 'sesuai_filter':
                $fileNamePeriode = 'Hasil_Filter';
                break;
            case '30_hari':
                $query->where('created_at', '<=', now()->subDays(30));
                $fileNamePeriode = 'Lebih_30_Hari';
                break;
            case '60_hari':
                $query->where('created_at', '<=', now()->subDays(60));
                $fileNamePeriode = 'Lebih_60_Hari';
                break;
            case '90_hari':
                $query->where('created_at', '<=', now()->subDays(90));
                $fileNamePeriode = 'Lebih_90_Hari';
                break;
            case '30_hari_terakhir':
                $query->where('created_at', '>=', now()->subDays(30));
                $fileNamePeriode = '30_Hari_Terakhir';
                break;
            case 'custom':
                if ($request->filled('dari_tanggal')) {
                    $query->whereDate('created_at', '>=', $request->dari_tanggal);
                }
                if ($request->filled('sampai_tanggal')) {
                    $query->whereDate('created_at', '<=', $request->sampai_tanggal);
                }
                $fileNamePeriode = 'Custom_'.($request->dari_tanggal ?: 'Awal').'_sd_'.($request->sampai_tanggal ?: 'Sekarang');
                break;
            default:
                $fileNamePeriode = 'Semua_Data';
                break;
        }

        $filterAksi = $request->input('filter_aksi', $request->input('aksi'));
        if (! empty($filterAksi)) {
            $query->where('aksi', $filterAksi);
        }

        $filterQ = $request->input('filter_q', $request->input('q'));
        if (! empty($filterQ)) {
            $search = trim($filterQ);
            $query->where(function ($q) use ($search) {
                $q->where('deskripsi', 'like', "%{$search}%")
                    ->orWhere('aksi', 'like', "%{$search}%")
                    ->orWhere('ip_address', 'like', "%{$search}%")
                    ->orWhereHas('user', function ($uq) use ($search) {
                        $uq->where('nama', 'like', "%{$search}%")
                            ->orWhere('nik', 'like', "%{$search}%");
                    });
            });
        }

        $filterDari = $request->input('filter_dari_tanggal', $request->input('dari_tanggal'));
        if (! empty($filterDari)) {
            $query->whereDate('created_at', '>=', $filterDari);
        }

        $filterSampai = $request->input('filter_sampai_tanggal', $request->input('sampai_tanggal'));
        if (! empty($filterSampai)) {
            $query->whereDate('created_at', '<=', $filterSampai);
        }

        $query->latest('created_at');

        $fileName = 'Backup_Log_Aktivitas_'.$fileNamePeriode.'_'.date('Ymd_His').'.xlsx';

        return LogAktivitasExport::download($query, $fileName);
    }

    public function prune(Request $request)
    {
        if (! auth()->user()?->isAdmin()) {
            abort(403, 'Hanya Administrator yang memiliki akses untuk membersihkan data log.');
        }

        $request->validate([
            'password' => 'required|string',
            'periode' => 'required|in:sesuai_filter,30_hari,60_hari,90_hari,sebelum_tanggal,semua',
            'sebelum_tanggal' => 'required_if:periode,sebelum_tanggal|nullable|date',
            'konfirmasi_semua' => 'required_if:periode,semua|nullable|string',
        ], [
            'password.required' => 'Password akun admin wajib diisi untuk verifikasi keamanan.',
            'periode.required' => 'Pilihan periode pembersihan log wajib dipilih.',
            'sebelum_tanggal.required_if' => 'Tanggal batas pembersihan wajib diisi.',
            'konfirmasi_semua.required_if' => 'Ketik KOSONGKAN untuk mengonfirmasi pembersihan seluruh data log.',
        ]);

        if (! Hash::check($request->password, auth()->user()->password)) {
            return back()->with('error', 'Password yang Anda masukkan salah. Pembersihan log dibatalkan demi keamanan.');
        }

        if ($request->periode === 'semua' && strtoupper(trim((string) $request->konfirmasi_semua)) !== 'KOSONGKAN') {
            return back()->with('error', 'Konfirmasi kata KOSONGKAN tidak sesuai. Pembersihan dibatalkan demi keamanan.');
        }

        $query = LogAktivitas::query();
        $keterangan = '';

        switch ($request->periode) {
            case 'sesuai_filter':
                $rincian = [];
                $filterAksi = $request->input('filter_aksi', $request->input('aksi'));
                if (! empty($filterAksi)) {
                    $query->where('aksi', $filterAksi);
                    $rincian[] = "Aksi: {$filterAksi}";
                }

                $filterQ = $request->input('filter_q', $request->input('q'));
                if (! empty($filterQ)) {
                    $search = trim($filterQ);
                    $query->where(function ($q) use ($search) {
                        $q->where('deskripsi', 'like', "%{$search}%")
                            ->orWhere('aksi', 'like', "%{$search}%")
                            ->orWhereHas('user', function ($uq) use ($search) {
                                $uq->where('nama', 'like', "%{$search}%")
                                    ->orWhere('nik', 'like', "%{$search}%");
                            });
                    });
                    $rincian[] = "Kata Kunci: '{$search}'";
                }

                $filterDari = $request->input('filter_dari_tanggal', $request->input('dari_tanggal'));
                if (! empty($filterDari)) {
                    $query->whereDate('created_at', '>=', $filterDari);
                    $rincian[] = "Dari: {$filterDari}";
                }

                $filterSampai = $request->input('filter_sampai_tanggal', $request->input('sampai_tanggal'));
                if (! empty($filterSampai)) {
                    $query->whereDate('created_at', '<=', $filterSampai);
                    $rincian[] = "Sampai: {$filterSampai}";
                }

                if (count($rincian) === 0) {
                    return back()->with('error', 'Tidak ada kriteria filter yang ditemukan.');
                }

                $keterangan = 'sesuai filter aktif ('.implode(', ', $rincian).')';
                break;
            case '30_hari':
                $batas = now()->subDays(30);
                $query->where('created_at', '<=', $batas);
                $keterangan = 'lebih dari 30 hari yang lalu (sebelum '.$batas->format('d/m/Y').')';
                break;
            case '60_hari':
                $batas = now()->subDays(60);
                $query->where('created_at', '<=', $batas);
                $keterangan = 'lebih dari 60 hari yang lalu (sebelum '.$batas->format('d/m/Y').')';
                break;
            case '90_hari':
                $batas = now()->subDays(90);
                $query->where('created_at', '<=', $batas);
                $keterangan = 'lebih dari 90 hari yang lalu (sebelum '.$batas->format('d/m/Y').')';
                break;
            case 'sebelum_tanggal':
                $batas = Carbon::parse($request->sebelum_tanggal)->startOfDay();
                $query->where('created_at', '<', $batas);
                $keterangan = 'sebelum tanggal '.$batas->format('d/m/Y');
                break;
            case 'semua':
                $keterangan = 'seluruh data log aktivitas';
                break;
        }

        $count = $query->count();

        if ($count === 0) {
            return back()->with('info', "Tidak ada catatan log aktivitas yang cocok dengan kriteria ({$keterangan}). Database sudah bersih.");
        }

        $query->delete();

        // Catat aksi pembersihan ke dalam log baru
        LogAktivitas::catat('BERSIHKAN_LOG', "Admin membersihkan {$count} catatan log aktivitas ({$keterangan}).");

        return back()->with('success', "Pembersihan berhasil. Sebanyak {$count} catatan log aktivitas ({$keterangan}) telah dibersihkan dari database.");
    }

    /**
     * Sisipkan tautan aman ke detail pasien pada deskripsi log tanpa menambah query N+1.
     */
    private function attachPatientLinks($logs): void
    {
        if ($logs->isEmpty()) {
            return;
        }

        $targets = [];
        $niks = [];
        $namesLower = [];

        foreach ($logs as $log) {
            $target = $this->extractPatientTarget((string) $log->aksi, (string) $log->deskripsi);
            $targets[$log->id] = $target;

            if (! $target) {
                continue;
            }

            if (! empty($target['nik'])) {
                $niks[] = $target['nik'];
            }
            if (! empty($target['name'])) {
                $namesLower[] = mb_strtolower($target['name']);
            }
        }

        $niks = array_values(array_unique($niks));
        $namesLower = array_values(array_unique($namesLower));

        $byNik = [];
        $byName = [];

        if (! empty($niks) || ! empty($namesLower)) {
            $pasiens = Pasien::with('pasienPrb:id,pasien_id')
                ->select(['id', 'nik', 'nama'])
                ->where(function ($q) use ($niks, $namesLower) {
                    if (! empty($niks)) {
                        $q->whereIn('nik', $niks);
                    }
                    if (! empty($namesLower)) {
                        $placeholders = implode(',', array_fill(0, count($namesLower), '?'));
                        $q->orWhereRaw("LOWER(nama) IN ({$placeholders})", $namesLower);
                    }
                })
                ->get();

            foreach ($pasiens as $pasien) {
                if (! empty($pasien->nik)) {
                    $byNik[$pasien->nik] = $pasien;
                }
                $key = mb_strtolower(trim((string) $pasien->nama));
                if ($key !== '' && ! isset($byName[$key])) {
                    $byName[$key] = $pasien;
                }
            }
        }

        $prbActions = [
            'CATAT_RESEP_PRB',
            'UPDATE_RESEP_PRB',
            'UPDATE_TANGGAL_PRB',
            'UPDATE_RIWAYAT_PRB',
            'HAPUS_RESEP_PRB',
            'VERIFIKASI_FARMASI',
            'PENGINGAT_WA',
            'TAMBAH_PASIEN_PRB',
            'UBAH_STATUS_PRB',
            'IZIN_DARURAT_PRB',
        ];

        foreach ($logs as $log) {
            $rawDeskripsi = (string) $log->deskripsi;
            $escaped = e($rawDeskripsi);
            $target = $targets[$log->id] ?? null;

            if (! $target || empty($target['name'])) {
                $log->setAttribute('deskripsi_html', $escaped);

                continue;
            }

            $pasien = null;
            if (! empty($target['nik']) && isset($byNik[$target['nik']])) {
                $pasien = $byNik[$target['nik']];
            } else {
                $pasien = $byName[mb_strtolower($target['name'])] ?? null;
            }

            if (! $pasien) {
                $log->setAttribute('deskripsi_html', $escaped);

                continue;
            }

            $isPrbAction = in_array((string) $log->aksi, $prbActions, true);
            $url = ($isPrbAction && $pasien->pasienPrb)
                ? route('admin.prb.show', $pasien->pasienPrb->id)
                : route('admin.pasien.show', $pasien->id);

            $escapedName = e($target['name']);
            $linkHtml = '<a href="'.e($url).'" class="font-semibold text-blue-600 hover:underline">'.$escapedName.'</a>';

            $updated = preg_replace_callback(
                '/'.preg_quote($escapedName, '/').'/',
                static fn (): string => $linkHtml,
                $escaped,
                1
            );

            $log->setAttribute('deskripsi_html', is_string($updated) ? $updated : $escaped);
        }
    }

    /**
     * Ekstrak nama pasien (dan NIK bila ada) dari format teks log yang digunakan aplikasi.
     *
     * @return array{name: string, nik: ?string}|null
     */
    private function extractPatientTarget(string $aksi, string $deskripsi): ?array
    {
        if (in_array($aksi, ['HAPUS_PASIEN_PRB', 'HAPUS_PASIEN'], true)) {
            return null;
        }

        $firstLine = trim((string) strtok($deskripsi, "\r\n"));
        if ($firstLine === '') {
            return null;
        }

        $nik = null;
        if (preg_match('/\(NIK:\s*([0-9]{8,20})\)/i', $firstLine, $nikMatch) === 1) {
            $nik = $nikMatch[1];
        }

        $patterns = match ($aksi) {
            'CATAT_RESEP_PRB', 'UPDATE_RESEP_PRB', 'UPDATE_TANGGAL_PRB', 'UPDATE_RIWAYAT_PRB' => ['/\bpasien\s+(.+?)\s+oleh\b/iu'],
            'HAPUS_RESEP_PRB' => ['/\bpasien\s+(.+?)(?:\s+tanggal\b|:|$)/iu'],
            'VERIFIKASI_FARMASI' => ['/\bpasien\s+(.+?)\s+dengan\s+status:/iu'],
            'PENGINGAT_WA' => ['/\bpasien\s+(.+?)$/iu'],
            'UBAH_STATUS_PRB' => ['/\bpasien\s+(.+?)\s+menjadi\b/iu'],
            'IZIN_DARURAT_PRB' => ['/\bpasien\s+(.+?)\.?$/iu'],
            'TAMBAH_PASIEN_PRB' => ['/\(PRB\):\s*(.+?)\s*\(NIK:/iu'],
            'TERBIT_CONSENT' => ['/\bpasien:\s*(.+?)$/iu'],
            'UPDATE_PASIEN', 'UBAH_STATUS_PASIEN' => ['/\bpasien\s+(.+?)\s*\(NIK:/iu'],
            default => [],
        };

        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $firstLine, $match) === 1) {
                $name = trim($match[1]);
                if ($name !== '') {
                    return [
                        'name' => $name,
                        'nik' => $nik,
                    ];
                }
            }
        }

        return null;
    }
}
