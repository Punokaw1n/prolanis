<?php

namespace App\Http\Controllers;

use App\Exports\RegisterPrbExport;
use App\Models\LogAktivitas;
use App\Models\MasterObat;
use App\Models\Pasien;
use App\Models\PasienPrb;
use App\Models\Persetujuan;
use App\Models\RiwayatPengambilanObatPrb;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;

class PasienPrbController extends Controller
{
    public function index(Request $request)
    {
        $search = $request->search;
        $status = $request->get('status', 'semua');

        $query = PasienPrb::with(['pasien', 'riwayatPengambilan' => function ($q) {
            $q->orderBy('tanggal_jatuh_tempo', 'desc');
        }]);

        if ($status && in_array($status, ['aktif', 'tidak_aktif'])) {
            $query->where('status_keaktifan', $status);
        }

        if ($search) {
            $query->whereHas('pasien', function ($q) use ($search) {
                $q->where('nama', 'like', "%{$search}%")
                    ->orWhere('nik', 'like', "%{$search}%")
                    ->orWhere('no_bpjs', 'like', "%{$search}%");
            });
        }

        $perPage = $request->integer('per_page', 15);
        $pasienPrb = $query->orderBy('created_at', 'desc')
            ->paginate($perPage > 0 ? $perPage : 15)
            ->withQueryString();

        return view('admin.prb.index', compact('pasienPrb', 'search', 'status'));
    }

    public function register(Request $request)
    {
        $ctx = $this->buildRegisterContext($request);
        $query = $ctx['query'];

        $allMatching = (clone $query)->get();
        $totalKunjungan = $allMatching->count();
        $totalPasien = $allMatching->pluck('pasien_prb_id')->unique()->count();
        $totalButirObat = $allMatching->sum(fn ($r) => $r->obatPrb->sum('jumlah_obat'));

        $perPage = $request->integer('per_page', 25);
        $riwayatList = $query->orderBy('tanggal_diambil', 'asc')
            ->orderBy('id', 'asc')
            ->paginate($perPage > 0 ? $perPage : 25)
            ->withQueryString();

        return view('admin.prb.register', [
            'riwayatList' => $riwayatList,
            'mode' => $ctx['mode'],
            'tanggal' => $ctx['tanggal'],
            'bulan' => $ctx['bulan'],
            'tahun' => $ctx['tahun'],
            'tanggalMulai' => $ctx['tanggalMulai'],
            'tanggalAkhir' => $ctx['tanggalAkhir'],
            'search' => $ctx['search'],
            'totalKunjungan' => $totalKunjungan,
            'totalPasien' => $totalPasien,
            'totalButirObat' => $totalButirObat,
            'periodeLabel' => $ctx['periodeLabel'],
            'namaBulanIndo' => $ctx['namaBulanIndo'],
        ]);
    }

    public function exportRegister(Request $request)
    {
        $ctx = $this->buildRegisterContext($request);

        $riwayatList = $ctx['query']
            ->orderBy('tanggal_diambil', 'asc')
            ->orderBy('id', 'asc')
            ->get();

        return RegisterPrbExport::download($riwayatList, $ctx['periodeLabel'], $ctx['mode']);
    }

    public function cetakRegister(Request $request)
    {
        $ctx = $this->buildRegisterContext($request);
        $mode = $ctx['mode'];
        $tanggal = $ctx['tanggal'];
        $bulan = $ctx['bulan'];
        $tahun = $ctx['tahun'];
        $tanggalMulai = $ctx['tanggalMulai'];
        $tanggalAkhir = $ctx['tanggalAkhir'];
        $namaBulanIndo = $ctx['namaBulanIndo'];

        $riwayatList = $ctx['query']->orderBy('tanggal_diambil', 'asc')
            ->orderBy('id', 'asc')
            ->get();

        if ($mode === 'bulan') {
            $periodeJudul = 'BULAN : '.strtoupper(($namaBulanIndo[$bulan] ?? '').' '.$tahun);
        } elseif ($mode === 'rentang') {
            $periodeJudul = 'PERIODE : '.strtoupper(Carbon::parse($tanggalMulai)->translatedFormat('d M Y').' S/D '.Carbon::parse($tanggalAkhir)->translatedFormat('d M Y'));
        } else {
            $periodeJudul = 'TANGGAL : '.strtoupper(Carbon::parse($tanggal)->translatedFormat('d F Y'));
        }

        return view('admin.prb.register_cetak', compact(
            'riwayatList', 'mode', 'periodeJudul', 'tanggal', 'bulan', 'tahun'
        ));
    }

    /**
     * @return array<string, mixed>
     */
    private function buildRegisterContext(Request $request): array
    {
        $mode = $request->get('mode', 'harian');
        $tanggal = $request->get('tanggal', now()->toDateString());
        $bulan = (int) $request->get('bulan', now()->month);
        $tahun = (int) $request->get('tahun', now()->year);
        $tanggalMulai = $request->get('tanggal_mulai', now()->startOfMonth()->toDateString());
        $tanggalAkhir = $request->get('tanggal_akhir', now()->toDateString());
        $search = $request->get('search');

        $query = RiwayatPengambilanObatPrb::with(['pasienPrb.pasien', 'obatPrb'])
            ->whereNotNull('tanggal_diambil');

        if ($mode === 'bulan') {
            $query->whereYear('tanggal_diambil', $tahun)
                ->whereMonth('tanggal_diambil', $bulan);
        } elseif ($mode === 'rentang') {
            if ($tanggalMulai && $tanggalAkhir) {
                $query->whereBetween('tanggal_diambil', [$tanggalMulai, $tanggalAkhir]);
            }
        } else {
            $query->whereDate('tanggal_diambil', $tanggal);
        }

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->whereHas('pasienPrb.pasien', function ($qp) use ($search) {
                    $qp->where('nama', 'like', "%{$search}%")
                        ->orWhere('nik', 'like', "%{$search}%")
                        ->orWhere('no_bpjs', 'like', "%{$search}%");
                })->orWhereHas('obatPrb', function ($qo) use ($search) {
                    $qo->where('nama_obat', 'like', "%{$search}%");
                });
            });
        }

        $namaBulanIndo = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
        ];

        if ($mode === 'bulan') {
            $periodeLabel = 'Bulan '.($namaBulanIndo[$bulan] ?? '').' '.$tahun;
        } elseif ($mode === 'rentang') {
            $periodeLabel = Carbon::parse($tanggalMulai)->translatedFormat('d M Y').' s/d '.Carbon::parse($tanggalAkhir)->translatedFormat('d M Y');
        } else {
            $periodeLabel = Carbon::parse($tanggal)->translatedFormat('l, d F Y');
        }

        return compact(
            'query', 'mode', 'tanggal', 'bulan', 'tahun',
            'tanggalMulai', 'tanggalAkhir', 'search', 'periodeLabel', 'namaBulanIndo'
        );
    }

    public function pengingat(Request $request)
    {
        $search = $request->search;
        $bulan = $request->input('bulan');
        $tahun = $request->input('tahun');

        $riwayatPengingat = RiwayatPengambilanObatPrb::with(['pasienPrb.pasien'])
            ->belumDiambilAktif()
            ->when($bulan, function ($query) use ($bulan) {
                $query->whereMonth('tanggal_jatuh_tempo', (int) $bulan);
            })
            ->when($tahun, function ($query) use ($tahun) {
                $query->whereYear('tanggal_jatuh_tempo', (int) $tahun);
            })
            ->when(! $bulan && ! $tahun, function ($query) {
                $query->where('tanggal_jatuh_tempo', '<=', now()->addDays(3)->toDateString());
            })
            ->when($search, function ($query) use ($search) {
                $query->whereHas('pasienPrb.pasien', function ($q) use ($search) {
                    $q->where('nama', 'like', "%{$search}%")
                        ->orWhere('nik', 'like', "%{$search}%")
                        ->orWhere('no_bpjs', 'like', "%{$search}%");
                });
            })
            // Sort by earliest tanggal_jatuh_tempo (most overdue)
            ->orderBy('tanggal_jatuh_tempo', 'asc')
            ->paginate($request->integer('per_page', 15))
            ->withQueryString();

        return view('admin.prb.pengingat', compact('riwayatPengingat', 'search', 'bulan', 'tahun'));
    }

    public function tandaiDiingatkan($id)
    {
        $riwayat = RiwayatPengambilanObatPrb::findOrFail($id);
        $riwayat->update([
            'terakhir_diingatkan' => now(),
        ]);

        $namaPasien = $riwayat->pasienPrb?->pasien?->nama ?? 'Pasien';
        LogAktivitas::catat('PENGINGAT_WA', "Menandai pengingat pengambilan obat (WA) telah dikirim kepada pasien {$namaPasien}");

        return response()->json([
            'success' => true,
            'terakhir_diingatkan' => $riwayat->terakhir_diingatkan->translatedFormat('d M Y, H:i'),
        ]);
    }

    public function create()
    {
        if (! auth()->user()?->canTambahPasienPrb()) {
            abort(403, 'Anda tidak memiliki hak untuk menambah pasien PRB.');
        }

        return view('admin.prb.create');
    }

    public function checkNik(Request $request)
    {
        $request->validate([
            'nik' => 'required|string',
        ]);

        $pasien = Pasien::where('nik', $request->nik)->first();

        if ($pasien) {
            // Check if already in PRB
            $isPrb = PasienPrb::where('pasien_id', $pasien->id)->exists();

            return response()->json([
                'found' => true,
                'is_prb' => $isPrb,
                'data' => $pasien,
            ]);
        }

        return response()->json([
            'found' => false,
        ]);
    }

    public function store(Request $request)
    {
        if (! auth()->user()?->canTambahPasienPrb()) {
            abort(403, 'Anda tidak memiliki hak untuk menambah pasien PRB.');
        }

        $request->validate([
            'nik' => 'required|digits:16',
            'pasien_id' => 'nullable|exists:pasien,id',
            'nama' => 'required_without:pasien_id|string|max:255',
            'no_rm' => 'nullable|string|max:255',
            'no_bpjs' => 'nullable|string|max:255',
            'tanggal_lahir' => 'required_without:pasien_id|date',
            'jenis_kelamin' => 'required_without:pasien_id|in:L,P',
            'no_hp' => 'required_without:pasien_id|string|min:8|max:20',
            'alamat' => 'nullable|string',
        ], [
            'nik.required' => 'NIK wajib diisi.',
            'nik.digits' => 'NIK harus berupa 16 digit angka.',
            'nama.required_without' => 'Nama lengkap pasien wajib diisi.',
            'tanggal_lahir.required_without' => 'Tanggal lahir wajib diisi.',
            'jenis_kelamin.required_without' => 'Jenis kelamin wajib dipilih.',
            'no_hp.required_without' => 'Nomor Handphone (WhatsApp) wajib diisi.',
            'no_hp.min' => 'Nomor Handphone minimal 8 digit.',
        ]);

        // Find or create Pasien
        $pasien = null;
        if ($request->filled('pasien_id')) {
            $pasien = Pasien::find($request->pasien_id);
        }

        if (! $pasien) {
            $pasien = Pasien::where('nik', $request->nik)->first();
        }

        if (! $pasien) {
            $pasien = Pasien::create([
                'nik' => $request->nik,
                'nama' => $request->nama,
                'no_rm' => $request->no_rm,
                'no_bpjs' => $request->no_bpjs,
                'tanggal_lahir' => $request->tanggal_lahir,
                'jenis_kelamin' => $request->jenis_kelamin,
                'no_hp' => $this->normalizePhoneNumber($request->no_hp),
                'alamat' => $request->alamat,
            ]);
        }

        // Check if already PRB
        if (PasienPrb::where('pasien_id', $pasien->id)->exists()) {
            return redirect()->route('admin.prb.index')->with('error', 'Pasien dengan NIK tersebut sudah terdaftar sebagai peserta PRB.');
        }

        // Register as PRB
        PasienPrb::create([
            'pasien_id' => $pasien->id,
            'status_keaktifan' => 'aktif',
            'tanggal_terdaftar' => now()->toDateString(),
        ]);

        LogAktivitas::catat('TAMBAH_PASIEN_PRB', "Mendaftarkan pasien baru ke Program Rujuk Balik (PRB): {$pasien->nama} (NIK: {$pasien->nik})");

        return redirect()->route('admin.prb.index')->with('success', 'Pasien PRB berhasil ditambahkan.');
    }

    public function show($id)
    {
        $prb = PasienPrb::with([
            'pasien',
            'riwayatPengambilan.obatPrb',
            'riwayatPengambilan.pencatat',
            'riwayatPengambilan.petugasFarmasi',
        ])->findOrFail($id);

        // Urutkan berdasarkan tanggal_jatuh_tempo terbaru; bila tanggal sama, jadwal pending (Jatuh Tempo Selanjutnya) tampil di atas
        $riwayat = $prb->riwayatPengambilan->sort(function ($a, $b): int {
            $dateA = $a->tanggal_jatuh_tempo?->toDateString() ?? '';
            $dateB = $b->tanggal_jatuh_tempo?->toDateString() ?? '';

            if ($dateA !== $dateB) {
                return $dateB <=> $dateA;
            }

            $pendingA = $a->tanggal_diambil === null ? 0 : 1;
            $pendingB = $b->tanggal_diambil === null ? 0 : 1;

            if ($pendingA !== $pendingB) {
                return $pendingA <=> $pendingB;
            }

            return $b->id <=> $a->id;
        })->values();

        // Kelompokkan riwayat berdasarkan diagnosa_group_key
        $diagnosaGroups = $riwayat->groupBy(function ($r) {
            return $r->diagnosa_group_key;
        })->map(function ($items, $key) {
            $first = $items->first();

            return [
                'key' => $key,
                'kode' => $first?->kode_diagnosa,
                'diagnosa' => $first?->diagnosa,
                'label' => $first?->diagnosa_lengkap ?? $key,
                'count' => $items->count(),
                'items' => $items,
            ];
        });

        return view('admin.prb.show', compact('prb', 'riwayat', 'diagnosaGroups'));
    }

    public function createRiwayat($id)
    {
        $prb = PasienPrb::with('pasien')->findOrFail($id);

        if (! auth()->user()?->canCatatPengambilan($prb)) {
            if ($prb->status_keaktifan !== 'aktif') {
                return redirect()->route('admin.prb.show', $prb->id)
                    ->with('error', 'Tidak dapat mencatat pengambilan obat karena status pasien sedang tidak aktif.');
            }
            abort(403, 'Akses pencatatan obat khusus untuk dokter.');
        }

        $masterObatPrb = MasterObat::prb()->where('is_active', true)->orderBy('nama_obat')->pluck('nama_obat');
        $masterObatNonPrb = MasterObat::nonPrb()->where('is_active', true)->orderBy('nama_obat')->pluck('nama_obat');

        $programPasien = $this->buildProgramPasien($prb);
        $presetDiagnosaPrb = $this->getPresetDiagnosaPrb();

        $lastRiwayat = $prb->riwayatPengambilan()
            ->whereHas('obatPrb')
            ->orderByDesc('tanggal_jatuh_tempo')
            ->with('obatPrb')
            ->first();

        // Ambil daftar diagnosa unik yang pernah dicatat untuk pasien ini sebagai saran
        $saranDiagnosa = $prb->riwayatPengambilan()
            ->whereNotNull('diagnosa')
            ->pluck('diagnosa', 'kode_diagnosa')
            ->filter()
            ->toArray();

        $pendingSchedules = $prb->riwayatPengambilan()
            ->whereNull('tanggal_diambil')
            ->whereNotNull('tanggal_jatuh_tempo')
            ->orderBy('tanggal_jatuh_tempo', 'asc')
            ->get()
            ->groupBy(fn ($r) => $r->diagnosa_group_key)
            ->map(function ($items) {
                $first = $items->first();
                $jatuhTempo = Carbon::parse($first->tanggal_jatuh_tempo);
                $minDate = $jatuhTempo->copy()->subDay();

                return [
                    'jatuh_tempo' => $jatuhTempo->format('Y-m-d'),
                    'jatuh_tempo_label' => $jatuhTempo->translatedFormat('d M Y'),
                    'min_date' => $minDate->format('Y-m-d'),
                    'min_date_label' => $minDate->translatedFormat('d M Y'),
                ];
            });

        return view('admin.prb.riwayat_create', compact('prb', 'masterObatPrb', 'masterObatNonPrb', 'lastRiwayat', 'saranDiagnosa', 'programPasien', 'presetDiagnosaPrb', 'pendingSchedules'));
    }

    public function storeRiwayat(Request $request, $id)
    {
        $prb = PasienPrb::findOrFail($id);

        if (! auth()->user()?->canCatatPengambilan($prb)) {
            if ($prb->status_keaktifan !== 'aktif') {
                return redirect()->route('admin.prb.show', $prb->id)
                    ->with('error', 'Tidak dapat mencatat pengambilan obat karena status pasien sedang tidak aktif.');
            }
            abort(403, 'Akses pencatatan obat khusus untuk dokter.');
        }

        $request->validate([
            'tanggal_diambil' => 'required|date',
            'tanggal_jatuh_tempo' => 'required|date',
            'kode_diagnosa' => 'nullable|string|max:50',
            'diagnosa' => 'nullable|string|max:255',
            'dokter_id' => 'nullable|integer|exists:pengguna,id',
            'catatan' => 'nullable|string',
            'obat' => 'required|array|min:1',
            'obat.*.nama' => 'required|string|max:255',
            'obat.*.kategori' => 'required|in:prb,non_prb',
            'obat.*.signa' => 'nullable|string|max:100',
            'obat.*.jumlah_hari' => 'nullable|integer|min:1',
            'obat.*.jumlah_obat' => 'nullable|integer|min:1',
            'obat.*.aturan_minum' => 'nullable|string|max:100',
        ], $this->riwayatValidationMessages());

        $effectiveDiagnosa = trim((string) ($request->diagnosa ?: ($prb->diagnosa ?: '')));
        $effectiveKodeDiagnosa = trim((string) ($request->kode_diagnosa ?: ''));

        if (strtoupper($effectiveDiagnosa) === 'LAINNYA' || strtoupper($effectiveKodeDiagnosa) === 'LAINNYA') {
            return back()
                ->withErrors(['diagnosa' => 'Diagnosa pasien masih "LAINNYA". Silakan pilih "+ Diagnosa Baru / Lainnya" dan tentukan diagnosa penyakit yang jelas sebelum menyimpan.'])
                ->withInput();
        }

        if ($noHpError = $this->validateAndSyncPasienNoHp($request, $prb->pasien)) {
            return $noHpError;
        }

        if ($existingSameDay = $this->findSameDayRiwayatForDiagnosa($prb, $request->tanggal_diambil, $effectiveKodeDiagnosa, $effectiveDiagnosa)) {
            $tglLabel = Carbon::parse($request->tanggal_diambil)->translatedFormat('d M Y');
            $diagLabel = $existingSameDay->diagnosa_lengkap ?: ($effectiveDiagnosa ?: $effectiveKodeDiagnosa);

            return back()
                ->withErrors([
                    'tanggal_diambil' => "Pasien sudah tercatat mengambil obat untuk diagnosa {$diagLabel} pada tanggal {$tglLabel}. Jika ingin mengubah atau menambah obat, silakan gunakan tombol Edit pada riwayat tersebut.",
                ])
                ->withInput();
        }

        // [NONAKTIF SEMENTARA - LIBUR BERSAMA] Validasi minimal H-1 jatuh tempo
        // $pendingRiwayatAwal = $this->findPendingRiwayatForDiagnosa($prb, $effectiveKodeDiagnosa, $effectiveDiagnosa);
        // if (! $prb->allow_early_pickup && $pendingRiwayatAwal && $pendingRiwayatAwal->tanggal_jatuh_tempo) {
        //     $tanggalDiambilCarbon = Carbon::parse($request->tanggal_diambil)->startOfDay();
        //     $jatuhTempoCarbon = Carbon::parse($pendingRiwayatAwal->tanggal_jatuh_tempo)->startOfDay();
        //     $minimalTanggalCarbon = $jatuhTempoCarbon->copy()->subDay();
        //
        //     if ($tanggalDiambilCarbon->lt($minimalTanggalCarbon)) {
        //         return back()
        //             ->withErrors([
        //                 'tanggal_diambil' => "Belum memasuki H-1 jatuh tempo ({$jatuhTempoCarbon->translatedFormat('d M Y')}) untuk diagnosa {$effectiveDiagnosa}. Pengambilan obat baru dapat dicatat mulai {$minimalTanggalCarbon->translatedFormat('d M Y')}. Jika kondisi darurat, hubungi Admin untuk mengaktifkan Izin Ambil Lebih Awal.",
        //             ])
        //             ->withInput();
        //     }
        // }

        return \DB::transaction(function () use ($prb, $request, $id, $effectiveDiagnosa) {
            // Proteksi race condition / double-click:
            // Cek apakah ada riwayat yang baru dibuat dalam 10 detik terakhir untuk pasien ini dengan tanggal_diambil yang sama
            $recentDuplicate = $prb->riwayatPengambilan()
                ->where('tanggal_diambil', $request->tanggal_diambil)
                ->where('created_at', '>=', now()->subSeconds(10))
                ->exists();

            if ($recentDuplicate) {
                return redirect()->route('admin.prb.show', $id)
                    ->with('success', 'Riwayat pengambilan obat berhasil dicatat.');
            }

            $dokterId = (auth()->user()?->isAdmin() && $request->filled('dokter_id')) ? $request->dokter_id : (auth()->id() ?? null);

            // 1. Cari riwayat yang belum diambil (pending) dengan diagnosa yang sesuai
            $pendingQuery = $prb->riwayatPengambilan()
                ->whereNull('tanggal_diambil');

            if ($request->filled('kode_diagnosa')) {
                $pendingQuery->where('kode_diagnosa', $request->kode_diagnosa);
            }

            $pendingRiwayat = $pendingQuery->orderBy('tanggal_jatuh_tempo', 'asc')->first();

            // Jika tidak ditemukan dengan kode diagnosa yang sama
            if (! $pendingRiwayat) {
                if ($request->filled('kode_diagnosa')) {
                    $diagInput = trim((string) $request->input('diagnosa', ''));
                    $prbDiag = trim((string) ($prb->diagnosa ?? ''));

                    $pendingRiwayat = $prb->riwayatPengambilan()
                        ->whereNull('tanggal_diambil')
                        ->where(function ($q) {
                            $q->whereNull('kode_diagnosa')->orWhere('kode_diagnosa', '');
                        })
                        ->where(function ($q) use ($diagInput, $prbDiag) {
                            if ($diagInput !== '') {
                                $q->whereRaw('UPPER(TRIM(diagnosa)) = ?', [strtoupper($diagInput)]);
                                if (strtoupper($diagInput) === strtoupper($prbDiag)) {
                                    $q->orWhereNull('diagnosa')->orWhere('diagnosa', '');
                                }
                            } else {
                                $q->whereNull('diagnosa')->orWhere('diagnosa', '');
                            }
                        })
                        ->orderBy('tanggal_jatuh_tempo', 'asc')
                        ->first();
                } else {
                    $pendingRiwayat = $prb->riwayatPengambilan()
                        ->whereNull('tanggal_diambil')
                        ->orderBy('tanggal_jatuh_tempo', 'asc')
                        ->first();
                }
            }

            if ($pendingRiwayat) {
                // Update riwayat yang sudah dijadwalkan sebelumnya
                $pendingRiwayat->update([
                    'tanggal_diambil' => $request->tanggal_diambil,
                    'kode_diagnosa' => $request->kode_diagnosa,
                    'diagnosa' => $request->diagnosa ?: ($prb->diagnosa ?: null),
                    'catatan' => $request->catatan,
                    'sumber' => 'manual',
                    'dicatat_oleh' => $dokterId,
                ]);
                $riwayatToAttach = $pendingRiwayat;
            } else {
                // Jika tidak ada jadwal sebelumnya (misal baru pertama kali),
                // buat riwayat baru untuk pengambilan hari ini
                $riwayatToAttach = $prb->riwayatPengambilan()->create([
                    'tanggal_jatuh_tempo' => $request->tanggal_diambil, // Anggap tepat waktu
                    'tanggal_diambil' => $request->tanggal_diambil,
                    'kode_diagnosa' => $request->kode_diagnosa,
                    'diagnosa' => $request->diagnosa ?: ($prb->diagnosa ?: null),
                    'catatan' => $request->catatan,
                    'sumber' => 'manual',
                    'dicatat_oleh' => $dokterId,
                ]);
            }

            // 2. Simpan daftar obat ke riwayat yang baru saja diambil
            if ($request->has('obat') && is_array($request->obat)) {
                foreach ($request->obat as $obatData) {
                    $namaObatClean = trim($obatData['nama']);
                    $riwayatToAttach->obatPrb()->create([
                        'nama_obat' => $namaObatClean,
                        'kategori' => $obatData['kategori'],
                        'signa' => $obatData['signa'] ?? '1 x 1',
                        'jumlah_hari' => $obatData['jumlah_hari'] ?? 30,
                        'jumlah_obat' => $obatData['jumlah_obat'] ?? 30,
                        'aturan_minum' => $obatData['aturan_minum'] ?? null,
                        'sumber' => 'manual',
                    ]);

                    // Auto-register ke MasterObat jika belum ada
                    MasterObat::firstOrCreate(
                        [
                            'nama_obat' => $namaObatClean,
                            'kategori' => $obatData['kategori'],
                        ],
                        [
                            'sumber' => 'manual',
                            'is_active' => true,
                        ]
                    );
                }
            }

            // 3. Buat jadwal riwayat BARU untuk jatuh tempo BERIKUTNYA
            $prb->riwayatPengambilan()->create([
                'tanggal_jatuh_tempo' => $request->tanggal_jatuh_tempo,
                'tanggal_diambil' => null, // Belum diambil
                'kode_diagnosa' => $request->kode_diagnosa,
                'diagnosa' => $request->diagnosa ?: ($prb->diagnosa ?: null),
                'sumber' => 'manual',
                'dicatat_oleh' => $dokterId,
            ]);

            $this->syncLegacyDiagnosa($prb, $effectiveDiagnosa, $request->kode_diagnosa);

            $namaPasien = $prb->pasien?->nama ?? 'Pasien';
            $diagInfo = $request->diagnosa ?: ($request->kode_diagnosa ?: 'PRB');
            $jumlahObat = is_array($request->obat) ? count($request->obat) : 0;
            $tglKunjungan = Carbon::parse($request->tanggal_diambil)->translatedFormat('d M Y');

            $namaDokter = (auth()->user()?->isAdmin() && $request->filled('dokter_id'))
                ? (User::find($request->dokter_id)?->nama_gelar ?? auth()->user()?->nama_gelar ?? 'Dokter Pemeriksa')
                : (auth()->user()?->nama_gelar ?? 'Dokter Pemeriksa');

            $daftarObat = collect($request->obat ?? [])
                ->filter(fn ($o) => ! empty(trim($o['nama'] ?? '')))
                ->map(function ($o) {
                    $nama = trim($o['nama']);
                    $signa = ! empty($o['signa']) ? " ({$o['signa']})" : '';
                    $qty = ! empty($o['jumlah_obat']) ? " [{$o['jumlah_obat']} butir]" : '';

                    return "{$nama}{$signa}{$qty}";
                })
                ->values()
                ->implode(', ');

            $obatText = $daftarObat ?: '(Tidak ada obat)';

            LogAktivitas::catat('CATAT_RESEP_PRB', "Mencatat resep obat ({$diagInfo}) untuk pasien {$namaPasien} oleh {$namaDokter} pada kunjungan {$tglKunjungan} ({$jumlahObat} jenis obat):\n• Rincian Obat: {$obatText}");

            return redirect()->route('admin.prb.show', $id)->with('success', 'Riwayat pengambilan obat berhasil dicatat.');
        });
    }

    public function editRiwayat($riwayat_id)
    {
        if (! auth()->user()?->canCatatPengambilan()) {
            abort(403, 'Akses riwayat obat khusus untuk dokter.');
        }

        $riwayat = RiwayatPengambilanObatPrb::with(['pasienPrb.pasien', 'obatPrb'])->findOrFail($riwayat_id);

        if (! auth()->user()?->isAdmin()) {
            if ($riwayat->obatPrb->isEmpty() && empty($riwayat->tanggal_diambil)) {
                return redirect()->route('admin.prb.show', $riwayat->pasien_prb_id)
                    ->with('error', 'Jadwal jatuh tempo berikutnya belum memiliki data resep untuk diedit. Silakan gunakan tombol Catat Pengambilan saat pasien berkunjung.');
            }

            if ($riwayat->isFarmasiSudah()) {
                return redirect()->route('admin.prb.show', $riwayat->pasien_prb_id)
                    ->with('error', 'Data riwayat obat tidak dapat diubah karena status obat di menu farmasi sudah selesai.');
            }
        }

        $prb = $riwayat->pasienPrb;
        $masterObatPrb = MasterObat::prb()->where('is_active', true)->orderBy('nama_obat')->pluck('nama_obat');
        $masterObatNonPrb = MasterObat::nonPrb()->where('is_active', true)->orderBy('nama_obat')->pluck('nama_obat');

        $programPasien = $this->buildProgramPasien($prb, $riwayat->id);
        $presetDiagnosaPrb = $this->getPresetDiagnosaPrb();

        $lastRiwayat = $prb->riwayatPengambilan()
            ->where('id', '!=', $riwayat->id)
            ->whereHas('obatPrb')
            ->orderByDesc('tanggal_jatuh_tempo')
            ->with('obatPrb')
            ->first();

        // Ambil daftar diagnosa unik yang pernah dicatat untuk pasien ini sebagai saran
        $saranDiagnosa = $prb->riwayatPengambilan()
            ->whereNotNull('diagnosa')
            ->pluck('diagnosa', 'kode_diagnosa')
            ->filter()
            ->toArray();

        $nextPending = $this->findLinkedNextPending($riwayat);
        $initialJatuhTempo = ($nextPending?->tanggal_jatuh_tempo ?? $riwayat->tanggal_jatuh_tempo)?->format('Y-m-d');

        return view('admin.prb.riwayat_edit', compact('prb', 'riwayat', 'masterObatPrb', 'masterObatNonPrb', 'lastRiwayat', 'saranDiagnosa', 'programPasien', 'presetDiagnosaPrb', 'nextPending', 'initialJatuhTempo'));
    }

    public function updateRiwayat(Request $request, $riwayat_id)
    {
        if (! auth()->user()?->canCatatPengambilan()) {
            abort(403, 'Akses riwayat obat khusus untuk dokter.');
        }

        $riwayat = RiwayatPengambilanObatPrb::findOrFail($riwayat_id);

        if (! auth()->user()?->isAdmin()) {
            if ($riwayat->obatPrb()->count() === 0 && empty($riwayat->tanggal_diambil)) {
                return redirect()->route('admin.prb.show', $riwayat->pasien_prb_id)
                    ->with('error', 'Jadwal jatuh tempo berikutnya belum memiliki data resep untuk diedit. Silakan gunakan tombol Catat Pengambilan saat pasien berkunjung.');
            }

            if ($riwayat->isFarmasiSudah()) {
                return redirect()->route('admin.prb.show', $riwayat->pasien_prb_id)
                    ->with('error', 'Data riwayat obat tidak dapat diubah karena status obat di menu farmasi sudah selesai.');
            }
        }

        $riwayat->load(['obatPrb', 'pasienPrb.pasien', 'pencatat']);

        // Simpan data lama untuk audit trail di log aktivitas
        $oldObatList = $riwayat->obatPrb->map(function ($o) {
            $detail = $o->nama_obat;
            if ($o->signa) {
                $detail .= " ({$o->signa})";
            }
            if ($o->jumlah_obat) {
                $detail .= " [{$o->jumlah_obat} butir]";
            }

            return $detail;
        })->values()->toArray();

        $oldObatSignature = $riwayat->obatPrb->map(function ($o): string {
            return implode('|', [
                strtolower(trim((string) $o->nama_obat)),
                strtolower(trim((string) ($o->kategori ?? 'prb'))),
                strtolower(trim((string) ($o->signa ?? '1 x 1'))),
                (string) ((int) ($o->jumlah_hari ?? 30)),
                (string) ((int) ($o->jumlah_obat ?? 30)),
                strtolower(trim((string) ($o->aturan_minum ?? ''))),
            ]);
        })->sort()->values()->all();

        $oldDiagnosa = $riwayat->diagnosa ?: ($riwayat->kode_diagnosa ?: null);
        $oldKodeDiagnosa = trim((string) ($riwayat->kode_diagnosa ?? ''));
        $oldCatatan = trim((string) ($riwayat->catatan ?? ''));
        $oldDokterId = $riwayat->dicatat_oleh;
        $oldDokterNama = $riwayat->pencatat?->nama_gelar;

        $request->validate([
            'tanggal_jatuh_tempo' => 'required|date',
            'tanggal_diambil' => 'nullable|date',
            'kode_diagnosa' => 'nullable|string|max:50',
            'diagnosa' => 'nullable|string|max:255',
            'dokter_id' => 'nullable|integer|exists:pengguna,id',
            'catatan' => 'nullable|string',
            'obat' => 'required|array|min:1',
            'obat.*.nama' => 'required|string|max:255',
            'obat.*.kategori' => 'required|in:prb,non_prb',
            'obat.*.signa' => 'nullable|string|max:100',
            'obat.*.jumlah_hari' => 'nullable|integer|min:1',
            'obat.*.jumlah_obat' => 'nullable|integer|min:1',
            'obat.*.aturan_minum' => 'nullable|string|max:100',
        ], $this->riwayatValidationMessages());

        $effectiveDiagnosa = trim((string) ($request->diagnosa ?: ($riwayat->diagnosa ?: '')));
        $effectiveKodeDiagnosa = trim((string) ($request->kode_diagnosa ?: ($riwayat->kode_diagnosa ?: '')));

        if (strtoupper($effectiveDiagnosa) === 'LAINNYA' || strtoupper($effectiveKodeDiagnosa) === 'LAINNYA') {
            return back()
                ->withErrors(['diagnosa' => 'Diagnosa pasien masih "LAINNYA". Silakan pilih "+ Diagnosa Baru / Lainnya" dan tentukan diagnosa penyakit yang jelas sebelum menyimpan.'])
                ->withInput();
        }

        if ($noHpError = $this->validateAndSyncPasienNoHp($request, $riwayat->pasienPrb?->pasien)) {
            return $noHpError;
        }

        $nextPending = $this->findLinkedNextPending($riwayat);
        $oldTanggalDiambil = $riwayat->tanggal_diambil?->toDateString();
        $oldJatuhTempo = $riwayat->tanggal_jatuh_tempo?->toDateString();
        $oldNextJatuhTempo = $nextPending?->tanggal_jatuh_tempo?->toDateString();

        $riwayatJatuhTempo = $request->tanggal_jatuh_tempo;
        if ($nextPending) {
            $riwayatJatuhTempo = ($oldTanggalDiambil && $oldJatuhTempo === $oldTanggalDiambil && $request->filled('tanggal_diambil'))
                ? $request->tanggal_diambil
                : ($oldJatuhTempo ?? $request->tanggal_jatuh_tempo);

            $nextPending->update([
                'tanggal_jatuh_tempo' => $request->tanggal_jatuh_tempo,
                'kode_diagnosa' => $request->kode_diagnosa,
                'diagnosa' => $request->diagnosa ?: ($riwayat->diagnosa ?: null),
            ]);
        }

        $updateData = [
            'tanggal_jatuh_tempo' => $riwayatJatuhTempo,
            'tanggal_diambil' => $request->tanggal_diambil,
            'kode_diagnosa' => $request->kode_diagnosa,
            'diagnosa' => $request->diagnosa ?: ($riwayat->diagnosa ?: null),
            'catatan' => $request->catatan,
        ];

        // Jika admin memilih dokter, atau jika dicatat_oleh belum ada
        if (auth()->user()?->isAdmin() && $request->filled('dokter_id')) {
            $updateData['dicatat_oleh'] = $request->dokter_id;
        } elseif (! $riwayat->dicatat_oleh && auth()->id()) {
            $updateData['dicatat_oleh'] = auth()->id();
        }

        $riwayat->update($updateData);

        if ($riwayat->pasienPrb) {
            $this->syncLegacyDiagnosa($riwayat->pasienPrb, $effectiveDiagnosa, $effectiveKodeDiagnosa ?: null);
        }

        // Sync Obat (Delete all and recreate)
        $riwayat->obatPrb()->delete();

        if ($request->has('obat') && is_array($request->obat)) {
            foreach ($request->obat as $obatData) {
                $namaObatClean = trim($obatData['nama']);
                $riwayat->obatPrb()->create([
                    'nama_obat' => $namaObatClean,
                    'kategori' => $obatData['kategori'],
                    'signa' => $obatData['signa'] ?? '1 x 1',
                    'jumlah_hari' => $obatData['jumlah_hari'] ?? 30,
                    'jumlah_obat' => $obatData['jumlah_obat'] ?? 30,
                    'aturan_minum' => $obatData['aturan_minum'] ?? null,
                    'sumber' => 'manual',
                ]);

                // Auto-register ke MasterObat jika belum ada
                MasterObat::firstOrCreate(
                    [
                        'nama_obat' => $namaObatClean,
                        'kategori' => $obatData['kategori'],
                    ],
                    [
                        'sumber' => 'manual',
                        'is_active' => true,
                    ]
                );
            }
        }

        // Pastikan timestamp riwayat selalu terbarui agar meja farmasi langsung mendeteksi revisi resep dokter
        $riwayat->touch();

        $namaPasien = $riwayat->pasienPrb?->pasien?->nama ?? 'Pasien';
        $diagInfo = $request->diagnosa ?: ($request->kode_diagnosa ?: ($riwayat->kode_diagnosa ?: 'PRB'));
        $newDiagnosa = $request->diagnosa ?: ($request->kode_diagnosa ?: null);

        // Refresh pencatat jika dicatat_oleh diperbarui
        if (! empty($updateData['dicatat_oleh'])) {
            $namaDokter = User::find($updateData['dicatat_oleh'])?->nama_gelar ?? auth()->user()?->nama_gelar ?? 'Dokter Pemeriksa';
        } else {
            $namaDokter = $riwayat->pencatat?->nama_gelar ?? auth()->user()?->nama_gelar ?? 'Dokter Pemeriksa';
        }

        $newObatList = collect($request->obat ?? [])
            ->filter(fn ($o) => ! empty(trim($o['nama'] ?? '')))
            ->map(function ($o) {
                $nama = trim($o['nama']);
                $signa = ! empty($o['signa']) ? " ({$o['signa']})" : '';
                $qty = ! empty($o['jumlah_obat']) ? " [{$o['jumlah_obat']} butir]" : '';

                return "{$nama}{$signa}{$qty}";
            })
            ->values()
            ->toArray();

        $newObatSignature = collect($request->obat ?? [])
            ->filter(fn ($o) => ! empty(trim($o['nama'] ?? '')))
            ->map(function ($o): string {
                return implode('|', [
                    strtolower(trim((string) ($o['nama'] ?? ''))),
                    strtolower(trim((string) ($o['kategori'] ?? 'prb'))),
                    strtolower(trim((string) ($o['signa'] ?? '1 x 1'))),
                    (string) ((int) ($o['jumlah_hari'] ?? 30)),
                    (string) ((int) ($o['jumlah_obat'] ?? 30)),
                    strtolower(trim((string) ($o['aturan_minum'] ?? ''))),
                ]);
            })->sort()->values()->all();

        $formatTgl = static fn (?string $date): string => $date
            ? Carbon::parse($date)->translatedFormat('d M Y')
            : '(Kosong)';

        $changes = [];

        $tanggalChanged = false;
        $otherChanged = false;
        $obatChanged = false;

        $newTanggalDiambil = $request->filled('tanggal_diambil')
            ? Carbon::parse($request->tanggal_diambil)->toDateString()
            : null;
        if ($oldTanggalDiambil !== $newTanggalDiambil) {
            $tanggalChanged = true;
            $changes[] = "• Tanggal Diambil: {$formatTgl($oldTanggalDiambil)} → {$formatTgl($newTanggalDiambil)}";
        }

        if ($nextPending) {
            $newNextJatuhTempo = Carbon::parse($request->tanggal_jatuh_tempo)->toDateString();
            if ($oldNextJatuhTempo !== $newNextJatuhTempo) {
                $tanggalChanged = true;
                $changes[] = "• Jatuh Tempo Berikutnya: {$formatTgl($oldNextJatuhTempo)} → {$formatTgl($newNextJatuhTempo)}";
            }
            if ($oldJatuhTempo !== $riwayatJatuhTempo) {
                $tanggalChanged = true;
                $changes[] = "• Jatuh Tempo Kunjungan: {$formatTgl($oldJatuhTempo)} → {$formatTgl($riwayatJatuhTempo)}";
            }
        } else {
            $newJatuhTempo = Carbon::parse($riwayatJatuhTempo)->toDateString();
            if ($oldJatuhTempo !== $newJatuhTempo) {
                $tanggalChanged = true;
                $changes[] = "• Jatuh Tempo: {$formatTgl($oldJatuhTempo)} → {$formatTgl($newJatuhTempo)}";
            }
        }

        $newKodeDiagnosa = trim((string) ($request->kode_diagnosa ?? ''));
        if ($oldDiagnosa !== $newDiagnosa || $oldKodeDiagnosa !== $newKodeDiagnosa) {
            $oldDiagLabel = trim(($oldKodeDiagnosa !== '' ? "{$oldKodeDiagnosa} - " : '').($oldDiagnosa ?? ''));
            $newDiagLabel = trim(($newKodeDiagnosa !== '' ? "{$newKodeDiagnosa} - " : '').($newDiagnosa ?? ''));
            if ($oldDiagLabel !== $newDiagLabel) {
                $otherChanged = true;
                $changes[] = '• Diagnosa: '.($oldDiagLabel !== '' ? $oldDiagLabel : '(Kosong)').' → '.($newDiagLabel !== '' ? $newDiagLabel : '(Kosong)');
            }
        }

        $newDokterId = $updateData['dicatat_oleh'] ?? $oldDokterId;
        if ($oldDokterId && $newDokterId && (int) $oldDokterId !== (int) $newDokterId) {
            $otherChanged = true;
            $changes[] = '• Dokter Pemeriksa: '.($oldDokterNama ?? '-')." → {$namaDokter}";
        }

        $newCatatan = trim((string) ($request->catatan ?? ''));
        if ($oldCatatan !== $newCatatan) {
            $otherChanged = true;
            $changes[] = '• Catatan: '.($oldCatatan !== '' ? $oldCatatan : '(Kosong)').' → '.($newCatatan !== '' ? $newCatatan : '(Kosong)');
        }

        if ($oldObatSignature !== $newObatSignature) {
            $obatChanged = true;
            $oldStr = ! empty($oldObatList) ? implode(', ', $oldObatList) : '(Tidak ada obat)';
            $newStr = ! empty($newObatList) ? implode(', ', $newObatList) : '(Tidak ada obat)';
            $changes[] = "• Resep Sebelumnya: {$oldStr}";
            $changes[] = "• Diubah Menjadi: {$newStr}";
        }

        if (! empty($changes)) {
            $aksiLog = match (true) {
                $tanggalChanged && ! $obatChanged && ! $otherChanged => 'UPDATE_TANGGAL_PRB',
                $obatChanged => 'UPDATE_RESEP_PRB',
                default => 'UPDATE_RIWAYAT_PRB',
            };

            $logLines = array_merge(
                ["Memperbarui riwayat kunjungan ({$diagInfo}) pasien {$namaPasien} oleh {$namaDokter}:"],
                $changes
            );
            LogAktivitas::catat($aksiLog, implode("\n", $logLines));
        }

        return redirect()->route('admin.prb.show', $riwayat->pasien_prb_id)->with('success', 'Data riwayat pengambilan obat berhasil diperbarui.');
    }

    public function destroyRiwayat($riwayat_id)
    {
        if (! auth()->user()?->canCatatPengambilan()) {
            abort(403, 'Akses riwayat obat khusus untuk dokter.');
        }

        $riwayat = RiwayatPengambilanObatPrb::findOrFail($riwayat_id);

        if (! auth()->user()?->isAdmin() && $riwayat->isFarmasiSudah()) {
            return redirect()->route('admin.prb.show', $riwayat->pasien_prb_id)
                ->with('error', 'Data riwayat obat tidak dapat dihapus karena status obat di menu farmasi sudah selesai.');
        }

        $pasien_prb_id = $riwayat->pasien_prb_id;
        $namaPasien = $riwayat->pasienPrb?->pasien?->nama ?? 'Pasien';
        $tglInfo = $riwayat->tanggal_diambil ? $riwayat->tanggal_diambil->translatedFormat('d M Y') : ($riwayat->tanggal_jatuh_tempo ? $riwayat->tanggal_jatuh_tempo->translatedFormat('d M Y') : '-');
        $diagInfo = $riwayat->diagnosa_lengkap ?? 'PRB';
        $targetGroupKey = strtoupper((string) $riwayat->diagnosa_group_key);

        $obatHapus = $riwayat->obatPrb->map(function ($o) {
            $detail = $o->nama_obat;
            if ($o->signa) {
                $detail .= " ({$o->signa})";
            }
            if ($o->jumlah_obat) {
                $detail .= " [{$o->jumlah_obat} butir]";
            }

            return $detail;
        })->implode(', ');

        $deletedNextDueLabel = null;
        if ($nextPending = $this->findLinkedNextPending($riwayat)) {
            $deletedNextDueLabel = $nextPending->tanggal_jatuh_tempo
                ? $nextPending->tanggal_jatuh_tempo->translatedFormat('d M Y')
                : null;
            $nextPending->delete();
        }

        $riwayat->obatPrb()->delete();
        $riwayat->delete();

        $logHapus = "Menghapus riwayat resep obat ({$diagInfo}) pasien {$namaPasien} tanggal {$tglInfo}";
        if ($deletedNextDueLabel) {
            $logHapus .= " beserta jadwal jatuh tempo selanjutnya ({$deletedNextDueLabel})";
        }
        if ($obatHapus) {
            $logHapus .= ":\n• Rincian Obat: {$obatHapus}";
        }

        LogAktivitas::catat('HAPUS_RESEP_PRB', $logHapus);

        $successMessage = $deletedNextDueLabel
            ? "Riwayat pengambilan obat beserta jadwal jatuh tempo selanjutnya ({$deletedNextDueLabel}) berhasil dihapus."
            : 'Riwayat pengambilan obat berhasil dihapus.';

        return redirect()->route('admin.prb.show', $pasien_prb_id)->with('success', $successMessage);
    }

    /**
     * Hapus beberapa riwayat / jadwal kunjungan PRB sekaligus (Khusus Admin murni)
     */
    public function bulkDestroyRiwayat(Request $request, $id)
    {
        if (! auth()->user()?->isAdmin() || auth()->user()?->isDokter()) {
            abort(403, 'Akses ditolak. Hanya Administrator yang berhak menghapus beberapa riwayat sekaligus.');
        }

        $validated = $request->validate([
            'ids' => 'required|array|min:1',
            'ids.*' => 'integer',
        ], [
            'ids.required' => 'Pilih minimal 1 riwayat kunjungan yang ingin dihapus.',
            'ids.min' => 'Pilih minimal 1 riwayat kunjungan yang ingin dihapus.',
        ]);

        $prb = PasienPrb::with('pasien')->findOrFail($id);

        $rows = RiwayatPengambilanObatPrb::with('obatPrb')
            ->where('pasien_prb_id', $prb->id)
            ->whereIn('id', $validated['ids'])
            ->get();

        if ($rows->isEmpty()) {
            return redirect()->route('admin.prb.show', $prb->id)
                ->with('error', 'Tidak ada riwayat kunjungan yang valid untuk dihapus.');
        }

        $deletedDetails = [];
        \DB::transaction(function () use ($rows, &$deletedDetails): void {
            foreach ($rows as $row) {
                $tglLabel = $row->tanggal_diambil
                    ? $row->tanggal_diambil->translatedFormat('d M Y')
                    : ($row->tanggal_jatuh_tempo ? 'JT '.$row->tanggal_jatuh_tempo->translatedFormat('d M Y') : '-');
                $diagLabel = $row->diagnosa_lengkap ?? 'PRB';
                $deletedDetails[] = "{$tglLabel} ({$diagLabel})";

                $row->obatPrb()->delete();
                $row->delete();
            }
        });

        $count = count($deletedDetails);
        $namaPasien = $prb->pasien?->nama ?? 'Pasien';
        $detailText = implode(', ', $deletedDetails);

        LogAktivitas::catat(
            'HAPUS_RESEP_PRB',
            "Menghapus massal {$count} riwayat/jadwal kunjungan PRB pasien {$namaPasien}: {$detailText}"
        );

        return redirect()->route('admin.prb.show', $prb->id)
            ->with('success', "{$count} riwayat kunjungan berhasil dihapus.");
    }

    private function normalizePhoneNumber($phone)
    {
        if (empty($phone)) {
            return null;
        }

        // Remove spaces, dashes, parentheses, plus
        $phone = preg_replace('/[\s\-\(\)\+]+/', '', $phone);

        // Replace leading 0 with 62
        if (str_starts_with($phone, '0')) {
            $phone = '62'.substr($phone, 1);
        }

        return $phone;
    }

    public function toggleStatus($id)
    {
        if (! auth()->user()?->canKelolaPasien()) {
            abort(403, 'Anda tidak memiliki hak untuk mengubah status keaktifan pasien.');
        }

        $prb = PasienPrb::findOrFail($id);
        $prb->status_keaktifan = $prb->status_keaktifan === 'aktif' ? 'tidak_aktif' : 'aktif';
        $prb->save();

        $namaPasien = $prb->pasien?->nama ?? 'Pasien';
        $statusBaru = $prb->status_keaktifan === 'aktif' ? 'Aktif' : 'Tidak Aktif';
        LogAktivitas::catat('UBAH_STATUS_PRB', "Mengubah status keaktifan PRB pasien {$namaPasien} menjadi {$statusBaru}");

        return redirect()->back()->with('success', 'Status keaktifan pasien berhasil diubah menjadi: '.($prb->status_keaktifan == 'aktif' ? 'Aktif' : 'Tidak Aktif'));
    }

    public function toggleEarlyPickup($id)
    {
        if (! auth()->user()?->isAdmin() || auth()->user()?->isDokter()) {
            abort(403, 'Akses ditolak. Hanya Administrator yang berhak mengatur izin pengambilan lebih awal.');
        }

        $prb = PasienPrb::with('pasien')->findOrFail($id);
        $prb->allow_early_pickup = ! $prb->allow_early_pickup;
        $prb->save();

        $namaPasien = $prb->pasien?->nama ?? 'Pasien';
        $statusLabel = $prb->allow_early_pickup ? 'Diaktifkan' : 'Dinonaktifkan';
        LogAktivitas::catat('IZIN_DARURAT_PRB', "{$statusLabel} izin pengambilan obat lebih awal (darurat) untuk pasien {$namaPasien}.");

        return redirect()->back()->with('success', "Izin pengambilan obat lebih awal (darurat) berhasil {$statusLabel}.");
    }

    private function findSameDayRiwayatForDiagnosa(PasienPrb $prb, string $tanggalDiambil, string $kodeDiagnosa, string $diagnosa): ?RiwayatPengambilanObatPrb
    {
        $sameDayRows = $prb->riwayatPengambilan()
            ->whereDate('tanggal_diambil', Carbon::parse($tanggalDiambil)->toDateString())
            ->get();

        if ($sameDayRows->isEmpty()) {
            return null;
        }

        $targetKey = $kodeDiagnosa !== ''
            ? strtoupper($kodeDiagnosa)
            : strtoupper($diagnosa);

        $match = $sameDayRows->first(fn ($row): bool => strtoupper((string) $row->diagnosa_group_key) === $targetKey);
        if ($match) {
            return $match;
        }

        if ($kodeDiagnosa !== '') {
            $prbDiag = strtoupper(trim((string) ($prb->diagnosa ?? '')));
            $diagUpper = strtoupper($diagnosa);

            return $sameDayRows->first(function ($row) use ($diagUpper, $prbDiag): bool {
                if (! empty($row->kode_diagnosa)) {
                    return false;
                }
                $rowDiag = strtoupper(trim((string) ($row->diagnosa ?? '')));

                return $rowDiag === $diagUpper || ($rowDiag === '' && $diagUpper === $prbDiag);
            });
        }

        return null;
    }

    private function findPendingRiwayatForDiagnosa(PasienPrb $prb, string $kodeDiagnosa, string $diagnosa): ?RiwayatPengambilanObatPrb
    {
        $pendingRows = $prb->riwayatPengambilan()
            ->whereNull('tanggal_diambil')
            ->orderBy('tanggal_jatuh_tempo', 'asc')
            ->get();

        if ($pendingRows->isEmpty()) {
            return null;
        }

        $targetKey = $kodeDiagnosa !== ''
            ? strtoupper($kodeDiagnosa)
            : strtoupper($diagnosa);

        $match = $pendingRows->first(fn ($row): bool => strtoupper((string) $row->diagnosa_group_key) === $targetKey);
        if ($match) {
            return $match;
        }

        if ($kodeDiagnosa !== '') {
            $prbDiag = strtoupper(trim((string) ($prb->diagnosa ?? '')));
            $diagUpper = strtoupper($diagnosa);

            return $pendingRows->first(function ($row) use ($diagUpper, $prbDiag): bool {
                if (! empty($row->kode_diagnosa)) {
                    return false;
                }
                $rowDiag = strtoupper(trim((string) ($row->diagnosa ?? '')));

                return $rowDiag === $diagUpper || ($rowDiag === '' && $diagUpper === $prbDiag);
            });
        }

        return null;
    }

    private function findLinkedNextPending(RiwayatPengambilanObatPrb $riwayat): ?RiwayatPengambilanObatPrb
    {
        if ($riwayat->tanggal_diambil === null) {
            return null;
        }

        $targetGroupKey = strtoupper((string) $riwayat->diagnosa_group_key);

        return RiwayatPengambilanObatPrb::where('pasien_prb_id', $riwayat->pasien_prb_id)
            ->where('id', '!=', $riwayat->id)
            ->whereNull('tanggal_diambil')
            ->whereDoesntHave('obatPrb')
            ->whereDate('tanggal_jatuh_tempo', '>=', $riwayat->tanggal_diambil->toDateString())
            ->orderBy('tanggal_jatuh_tempo', 'asc')
            ->get()
            ->first(fn ($row): bool => strtoupper((string) $row->diagnosa_group_key) === $targetGroupKey);
    }

    /**
     * Hapus data pasien PRB (Khusus Administrator)
     */
    public function destroy($id)
    {
        if (! auth()->user()?->isAdmin()) {
            abort(403, 'Akses ditolak. Hanya Administrator yang berhak menghapus data pasien PRB.');
        }

        $prb = PasienPrb::with(['pasien', 'riwayatPengambilan.obatPrb'])->findOrFail($id);

        $namaPasien = $prb->pasien?->nama ?? 'Pasien';
        $nikPasien = $prb->pasien?->nik ?? '-';
        $pasien = $prb->pasien;

        // Hapus seluruh riwayat pengambilan obat dan rincian obat PRB
        foreach ($prb->riwayatPengambilan as $riwayat) {
            $riwayat->obatPrb()->delete();
            $riwayat->delete();
        }

        // Hapus data keikutsertaan PRB pasien
        $prb->delete();

        // Jika data pasien tidak memiliki data riwayat medis/layanan lain (misal pasien dummy/baru di PRB)
        // maka hapus master data pasien agar bersih
        if ($pasien) {
            $hasOtherRecords = $pasien->pemeriksaans()->exists()
                || $pasien->jadwalLayanan()->exists()
                || Persetujuan::where('pasien_id', $pasien->id)->exists();

            if (! $hasOtherRecords) {
                $pasien->delete();
            }
        }

        LogAktivitas::catat('HAPUS_PASIEN_PRB', "Menghapus data pasien PRB {$namaPasien} (NIK: {$nikPasien})");

        return redirect()->route('admin.prb.index')->with('success', "Data pasien PRB {$namaPasien} berhasil dihapus.");
    }

    /**
     * @return array<int, array{kode: string, nama: string}>
     */
    private function getPresetDiagnosaPrb(): array
    {
        return [
            ['kode' => 'E11', 'nama' => 'Diabetes Melitus'],
            ['kode' => 'E11.7', 'nama' => 'Diabetes Melitus dengan Komplikasi'],
            ['kode' => 'E11.8', 'nama' => 'Diabetes melitus tipe 2 dengan komplikasi yang tidak dirinci'],
            ['kode' => 'I10', 'nama' => 'Hipertensi'],
            ['kode' => 'I11.9', 'nama' => 'HHD'],
            ['kode' => 'I25', 'nama' => 'Penyakit Jantung'],
            ['kode' => 'J45', 'nama' => 'Asma Bronkial'],
            ['kode' => 'J44', 'nama' => 'PPOK'],
            ['kode' => 'I69', 'nama' => 'Stroke / Pasca Stroke'],
            ['kode' => 'F20', 'nama' => 'Skizofrenia'],
            ['kode' => 'G40', 'nama' => 'Epilepsi'],
            ['kode' => 'M32', 'nama' => 'SLE'],
        ];
    }

    private function buildProgramPasien(PasienPrb $prb, ?int $excludeRiwayatId = null)
    {
        $riwayatDenganObat = $prb->riwayatPengambilan()
            ->when($excludeRiwayatId, function ($q) use ($excludeRiwayatId) {
                return $q->where('id', '!=', $excludeRiwayatId);
            })
            ->whereHas('obatPrb')
            ->with('obatPrb')
            ->orderByDesc('tanggal_jatuh_tempo')
            ->get();

        $programPasien = $riwayatDenganObat->groupBy(function ($r) {
            return $r->diagnosa_group_key;
        })->reject(function ($items, $key) {
            $last = $items->first();
            $diagText = strtoupper(trim((string) ($last->diagnosa ?: $key)));

            return strtoupper(trim((string) $key)) === 'LAINNYA' || $diagText === 'LAINNYA';
        })->map(function ($items, $key) {
            $last = $items->first();

            return [
                'key' => $key,
                'kode' => $last->kode_diagnosa ?: '',
                'diagnosa' => $last->diagnosa ?: $key,
                'label' => $last->diagnosa_lengkap,
                'count_riwayat' => $items->count(),
                'last_date' => $last->tanggal_diambil ? $last->tanggal_diambil->format('d/m/Y') : ($last->tanggal_jatuh_tempo ? $last->tanggal_jatuh_tempo->format('d/m/Y') : '-'),
                'obat_list' => $last->obatPrb->map(function ($o) {
                    return [
                        'nama' => $o->nama_obat,
                        'kategori' => $o->kategori,
                        'signa' => $o->signa ?? '1 x 1',
                        'jumlah_hari' => $o->jumlah_hari ?? 30,
                        'jumlah_obat' => $o->jumlah_obat ?? 30,
                        'aturan_minum' => $o->aturan_minum ?? 'Sesudah Makan',
                    ];
                })->values()->toArray(),
            ];
        })->values();

        if ($programPasien->isEmpty() && ! empty($prb->diagnosa) && strtoupper(trim((string) $prb->diagnosa)) !== 'LAINNYA') {
            $programPasien->push([
                'key' => strtoupper(trim($prb->diagnosa)),
                'kode' => '',
                'diagnosa' => $prb->diagnosa,
                'label' => $prb->diagnosa,
                'count_riwayat' => 0,
                'last_date' => '-',
                'obat_list' => [],
            ]);
        }

        return $programPasien;
    }

    public function downloadResepPdf(Request $request)
    {
        $pasienNama = $request->input('pasien_nama', 'Pasien');
        $pasienUmur = $request->input('pasien_umur', '-');
        $pasienNoRm = $request->input('pasien_no_rm', '-');
        $pasienAlamat = $request->input('pasien_alamat', '-');
        $dokter = $request->input('dokter') ?: (auth()->user()->name ?? 'dr. Dokter Pemeriksa');
        $sip = $request->input('sip') ?: (auth()->user()->sip ?? 'SIP. -');
        $kota = $request->input('kota', 'Surabaya');
        $tanggal = $request->input('tanggal', now()->format('d/m/Y'));
        $catatan = $request->input('catatan', '');
        $filter = $request->input('filter', 'all');
        $formatNomor = $request->input('format_nomor', 'romawi');

        $rawObat = $request->input('obat_list');
        if (is_string($rawObat)) {
            $rawObat = json_decode($rawObat, true) ?: [];
        } elseif (! is_array($rawObat)) {
            $rawObat = [];
        }

        // Filter daftar obat sesuai pilihan
        $filteredObat = array_values(array_filter($rawObat, function ($item) use ($filter) {
            $kategori = strtolower($item['kategori'] ?? 'prb');
            if ($filter === 'prb') {
                return $kategori === 'prb';
            }
            if ($filter === 'simbok') {
                return $kategori !== 'prb';
            }

            return true;
        }));

        $obatList = array_map(function ($item) use ($formatNomor) {
            $jumlah = (int) ($item['jumlah_obat'] ?? $item['jumlah'] ?? 30);
            $signa = $item['signa'] ?? '1 x 1';

            // Bersihkan keterangan dalam kurung seperti (Sesudah Makan) dari signa
            $cleanSigna = trim(preg_replace('/\s*\(.*?\)\s*/', '', $signa));
            if ($cleanSigna !== '') {
                $signaFormatted = preg_match('/^s[\.\s]/i', $cleanSigna) ? $cleanSigna : 'S. '.$cleanSigna;
            } else {
                $signaFormatted = 'S. 1 x 1';
            }

            $jumlahFormatted = ($formatNomor === 'angka') ? (string) $jumlah : $this->toRomanNumeral($jumlah);

            return [
                'nama' => $item['nama'] ?? ($item['nama_obat'] ?? '-'),
                'kategori' => $item['kategori'] ?? 'PRB',
                'signa_bersih' => $signaFormatted,
                'jumlah_angka' => $jumlah,
                'jumlah_romawi' => $jumlahFormatted,
            ];
        }, $filteredObat);

        // Logo Surabaya Base64
        $logoBase64 = '';
        $logoPath = public_path('images/surabaya-city.png');
        if (! file_exists($logoPath)) {
            $logoPath = public_path('surabaya-city.png');
        }
        if (file_exists($logoPath)) {
            $type = pathinfo($logoPath, PATHINFO_EXTENSION);
            $data = file_get_contents($logoPath);
            $logoBase64 = 'data:image/'.$type.';base64,'.base64_encode($data);
        }

        // Paraf Base64 (Penutup Akhir & Pembatas Obat)
        $parafAkhirBase64 = '';
        $parafAkhirPath = public_path('images/paraf_akhir.png');
        if (file_exists($parafAkhirPath)) {
            $parafAkhirBase64 = 'data:image/png;base64,'.base64_encode(file_get_contents($parafAkhirPath));
        }

        $parafKecilBase64 = '';
        $parafKecilPath = public_path('images/paraf_kecil.png');
        if (file_exists($parafKecilPath)) {
            $parafKecilBase64 = 'data:image/png;base64,'.base64_encode(file_get_contents($parafKecilPath));
        }

        $cleanPasien = preg_replace('/[^a-zA-Z0-9_\-]/', '_', $pasienNama);
        $filename = 'Resep_'.$cleanPasien.'_'.date('Ymd_His').'.pdf';

        $pdf = Pdf::loadView('admin.prb.resep_pdf', [
            'dokter' => $dokter,
            'sip' => $sip,
            'kota' => $kota,
            'tanggal' => $tanggal,
            'obatList' => $obatList,
            'catatan' => $catatan,
            'pasien' => [
                'nama' => $pasienNama,
                'umur' => $pasienUmur,
                'no_rm' => $pasienNoRm,
                'alamat' => $pasienAlamat,
            ],
            'pasien_nama' => $pasienNama,
            'pasien_umur' => $pasienUmur,
            'pasien_no_rm' => $pasienNoRm,
            'pasien_alamat' => $pasienAlamat,
            'logoBase64' => $logoBase64,
            'parafAkhirBase64' => $parafAkhirBase64,
            'parafKecilBase64' => $parafKecilBase64,
            'filename' => $filename,
        ])->setPaper([0, 0, 311.81, 453.54], 'portrait');

        return $pdf->download($filename);
    }

    private function toRomanNumeral(int $num): string
    {
        if ($num <= 0) {
            return (string) $num;
        }

        $map = [
            'M' => 1000,
            'CM' => 900,
            'D' => 500,
            'CD' => 400,
            'C' => 100,
            'XC' => 90,
            'L' => 50,
            'XL' => 40,
            'X' => 10,
            'IX' => 9,
            'V' => 5,
            'IV' => 4,
            'I' => 1,
        ];

        $roman = '';
        foreach ($map as $r => $val) {
            while ($num >= $val) {
                $roman .= $r;
                $num -= $val;
            }
        }

        return $roman;
    }

    /**
     * Pesan error validasi Bahasa Indonesia untuk pencatatan & pembaruan riwayat PRB.
     *
     * @return array<string, string>
     */
    private function riwayatValidationMessages(): array
    {
        return [
            'tanggal_diambil.required' => 'Tanggal pelayanan / diambil wajib diisi.',
            'tanggal_diambil.date' => 'Format tanggal pelayanan / diambil tidak valid.',
            'tanggal_jatuh_tempo.required' => 'Jadwal jatuh tempo (berikutnya) wajib diisi.',
            'tanggal_jatuh_tempo.date' => 'Format jadwal jatuh tempo tidak valid.',
            'obat.required' => 'Daftar obat wajib diisi minimal 1 obat sebelum menyimpan.',
            'obat.array' => 'Format daftar obat tidak valid.',
            'obat.min' => 'Daftar obat wajib diisi minimal 1 obat sebelum menyimpan.',
            'obat.*.nama.required' => 'Nama obat wajib diisi.',
            'obat.*.kategori.required' => 'Kategori obat wajib dipilih.',
            'obat.*.kategori.in' => 'Kategori obat harus PRB atau Non-PRB.',
            'obat.*.jumlah_hari.integer' => 'Jumlah hari harus berupa angka.',
            'obat.*.jumlah_hari.min' => 'Jumlah hari minimal 1.',
            'obat.*.jumlah_obat.integer' => 'Jumlah obat harus berupa angka.',
            'obat.*.jumlah_obat.min' => 'Jumlah obat minimal 1.',
        ];
    }

    /**
     * Pastikan pasien memiliki nomor telepon / WhatsApp sebelum resep disimpan.
     * Jika nomor HP pasien kosong dan dikirim dari popup form resep, otomatis simpan ke profil pasien.
     */
    private function validateAndSyncPasienNoHp(Request $request, ?Pasien $pasien)
    {
        $existingDigits = preg_replace('/[^0-9]/', '', (string) ($pasien?->no_hp ?? ''));
        if (strlen($existingDigits) >= 8) {
            return null;
        }

        $inputHp = trim((string) $request->input('no_hp_pasien', ''));
        $inputDigits = preg_replace('/[^0-9]/', '', $inputHp);

        if (strlen($inputDigits) < 8) {
            return back()
                ->withErrors(['no_hp_pasien' => 'Nomor telepon / WhatsApp pasien wajib diisi (minimal 8 digit) sebelum menyimpan resep.'])
                ->withInput();
        }

        if ($pasien) {
            $pasien->update([
                'no_hp' => $this->normalizePhoneNumber($inputHp),
            ]);
        }

        return null;
    }

    /**
     * Pertahankan riwayat lama berstatus LAINNYA tetap sebagai LAINNYA agar tidak
     * ikut berubah label menjadi diagnosa baru atau terpecah menjadi dua grup.
     * Jika diagnosa induk sudah spesifik (bukan LAINNYA) dengan nama yang sama,
     * riwayat lama tanpa kode ICD-10 tetap disatukan.
     */
    private function syncLegacyDiagnosa(PasienPrb $prb, string $effectiveDiagnosa, ?string $kodeDiagnosa): void
    {
        if ($effectiveDiagnosa === '') {
            return;
        }

        $prbDiag = trim((string) $prb->diagnosa);
        $wasLainnyaOrEmpty = strtoupper($prbDiag) === 'LAINNYA' || $prbDiag === '';
        $kodeClean = $kodeDiagnosa ? trim($kodeDiagnosa) : null;

        if ($wasLainnyaOrEmpty) {
            // Kunci riwayat lama yang masih NULL/kosong agar tetap berlabel 'LAINNYA'
            // dan tidak ikut mewarisi diagnosa baru pasien.
            $prb->riwayatPengambilan()
                ->where(function ($q) {
                    $q->whereNull('kode_diagnosa')->orWhere('kode_diagnosa', '');
                })
                ->where(function ($q) {
                    $q->whereNull('diagnosa')->orWhere('diagnosa', '');
                })
                ->update([
                    'diagnosa' => 'LAINNYA',
                ]);

            $prb->update(['diagnosa' => $effectiveDiagnosa]);

            return;
        }

        $prb->riwayatPengambilan()
            ->where(function ($q) {
                $q->whereNull('kode_diagnosa')->orWhere('kode_diagnosa', '');
            })
            ->where(function ($q) use ($effectiveDiagnosa, $prbDiag) {
                $q->whereRaw('UPPER(TRIM(diagnosa)) = ?', [strtoupper($effectiveDiagnosa)]);
                if (strtoupper($effectiveDiagnosa) === strtoupper($prbDiag)) {
                    $q->orWhereNull('diagnosa')->orWhere('diagnosa', '');
                }
            })
            ->update([
                'kode_diagnosa' => $kodeClean,
                'diagnosa' => $effectiveDiagnosa,
            ]);
    }
}
