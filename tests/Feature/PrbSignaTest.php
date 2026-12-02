<?php

namespace Tests\Feature;

use App\Models\MasterObat;
use App\Models\Pasien;
use App\Models\PasienPrb;
use App\Models\Pengguna;
use App\Models\RiwayatPengambilanObatPrb;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

class PrbSignaTest extends TestCase
{
    use RefreshDatabase;

    private Pengguna $admin;

    private PasienPrb $pasienPrb;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = Pengguna::create([
            'nama' => 'Dokter Penguji',
            'email' => 'dokter@prolanis.test',
            'password' => Hash::make('password123'),
            'peran' => 'admin',
            'is_active' => true,
        ]);

        $pasien = Pasien::create([
            'nik' => '3507123456780001',
            'nama' => 'Bapak Hartono Signa',
            'tanggal_lahir' => '1965-08-17',
            'no_hp' => '081234567890',
            'status_keaktifan' => 'aktif',
        ]);

        $this->pasienPrb = PasienPrb::create([
            'pasien_id' => $pasien->id,
            'status_keaktifan' => 'aktif',
            'tanggal_terdaftar' => Carbon::now()->toDateString(),
        ]);
    }

    public function test_can_store_riwayat_with_signa_and_calculated_qty_and_auto_registers_master_obat(): void
    {
        $tanggalAmbil = Carbon::now()->toDateString();
        $tanggalJatuhTempo = Carbon::now()->addDays(30)->toDateString();

        $response = $this->actingAs($this->admin)->post(
            route('admin.prb.riwayat.store', $this->pasienPrb->id),
            [
                'tanggal_diambil' => $tanggalAmbil,
                'tanggal_jatuh_tempo' => $tanggalJatuhTempo,
                'obat' => [
                    [
                        'nama' => 'Glimepiride 2mg Baru',
                        'kategori' => 'prb',
                        'signa' => '1 x 1',
                        'jumlah_hari' => 30,
                        'jumlah_obat' => 30,
                        'aturan_minum' => 'Sebelum Makan',
                    ],
                    [
                        'nama' => 'Metformin 500mg',
                        'kategori' => 'prb',
                        'signa' => '3 x 1',
                        'jumlah_hari' => 30,
                        'jumlah_obat' => 90,
                        'aturan_minum' => 'Sesudah Makan',
                    ],
                ],
            ]
        );

        $response->assertRedirect(route('admin.prb.show', $this->pasienPrb->id));
        $response->assertSessionHas('success');

        // Verifikasi obat tersimpan lengkap dengan signa & qty
        $this->assertDatabaseHas('obat_prbs', [
            'nama_obat' => 'Glimepiride 2mg Baru',
            'kategori' => 'prb',
            'signa' => '1 x 1',
            'jumlah_hari' => 30,
            'jumlah_obat' => 30,
            'aturan_minum' => 'Sebelum Makan',
        ]);

        $this->assertDatabaseHas('obat_prbs', [
            'nama_obat' => 'Metformin 500mg',
            'kategori' => 'prb',
            'signa' => '3 x 1',
            'jumlah_hari' => 30,
            'jumlah_obat' => 90,
            'aturan_minum' => 'Sesudah Makan',
        ]);

        // Verifikasi obat baru otomatis masuk ke katalog MasterObat
        $this->assertDatabaseHas('master_obats', [
            'nama_obat' => 'Glimepiride 2mg Baru',
            'kategori' => 'prb',
            'sumber' => 'manual',
            'is_active' => true,
        ]);

        // Verifikasi tampilan show memuat signa & qty
        $showResponse = $this->actingAs($this->admin)->get(route('admin.prb.show', $this->pasienPrb->id));
        $showResponse->assertStatus(200);
        $showResponse->assertSee('Glimepiride 2mg Baru');
        $showResponse->assertSee('1 x 1');
        $showResponse->assertSee('30 butir');
        $showResponse->assertSee('Sebelum Makan');
        $showResponse->assertSee('3 x 1');
        $showResponse->assertSee('90 butir');
    }

    public function test_can_update_riwayat_with_modified_signa_and_qty(): void
    {
        $riwayat = RiwayatPengambilanObatPrb::create([
            'pasien_prb_id' => $this->pasienPrb->id,
            'tanggal_jatuh_tempo' => Carbon::now()->toDateString(),
            'tanggal_diambil' => Carbon::now()->toDateString(),
            'sumber' => 'manual',
        ]);

        $riwayat->obatPrb()->create([
            'nama_obat' => 'Amlodipine 5mg',
            'kategori' => 'prb',
            'signa' => '1 x 1',
            'jumlah_hari' => 30,
            'jumlah_obat' => 30,
            'aturan_minum' => 'Malam Hari',
            'sumber' => 'manual',
        ]);

        $response = $this->actingAs($this->admin)->put(
            route('admin.prb.riwayat.update', $riwayat->id),
            [
                'tanggal_jatuh_tempo' => Carbon::now()->toDateString(),
                'tanggal_diambil' => Carbon::now()->toDateString(),
                'obat' => [
                    [
                        'nama' => 'Amlodipine 5mg',
                        'kategori' => 'prb',
                        'signa' => '2 x 1',
                        'jumlah_hari' => 30,
                        'jumlah_obat' => 60,
                        'aturan_minum' => 'Pagi Hari',
                    ],
                ],
            ]
        );

        $response->assertRedirect(route('admin.prb.show', $this->pasienPrb->id));

        $this->assertDatabaseHas('obat_prbs', [
            'riwayat_pengambilan_obat_prb_id' => $riwayat->id,
            'nama_obat' => 'Amlodipine 5mg',
            'signa' => '2 x 1',
            'jumlah_hari' => 30,
            'jumlah_obat' => 60,
            'aturan_minum' => 'Pagi Hari',
        ]);
    }

    public function test_can_download_resep_pdf_successfully(): void
    {
        $response = $this->actingAs($this->admin)->post(
            route('admin.prb.resep.download-pdf'),
            [
                'pasien_nama' => 'Bapak Hartono Signa',
                'pasien_umur' => '59 Thn',
                'pasien_no_rm' => '3507123456780001',
                'pasien_alamat' => 'Surabaya Barat',
                'dokter' => 'dr. Diah Miryati',
                'sip' => 'SIP. 198508212011012009',
                'kota' => 'Surabaya',
                'tanggal' => '09/11/2026',
                'catatan' => 'Minum obat secara teratur.',
                'filter' => 'all',
                'format_nomor' => 'romawi',
                'obat_list' => [
                    [
                        'nama' => 'ACARBOS 50mg',
                        'kategori' => 'prb',
                        'signa' => '1 x 1 (Sesudah Makan)',
                        'jumlah_obat' => 30,
                    ],
                    [
                        'nama' => 'Trihexyphendyil 2 mg',
                        'kategori' => 'prb',
                        'signa' => '1 x 0.5',
                        'jumlah_obat' => 15,
                    ],
                ],
            ]
        );

        $response->assertOk();
        $this->assertStringContainsString('application/pdf', $response->headers->get('content-type', ''));
        $this->assertStringContainsString('attachment;', $response->headers->get('content-disposition', ''));
        $this->assertStringStartsWith('%PDF-', $response->getContent());
    }

    public function test_cannot_store_riwayat_when_diagnosa_is_still_lainnya(): void
    {
        $this->pasienPrb->update(['diagnosa' => 'LAINNYA']);

        $response = $this->actingAs($this->admin)->post(
            route('admin.prb.riwayat.store', $this->pasienPrb->id),
            [
                'tanggal_diambil' => Carbon::now()->toDateString(),
                'tanggal_jatuh_tempo' => Carbon::now()->addDays(30)->toDateString(),
                'kode_diagnosa' => '',
                'diagnosa' => 'LAINNYA',
                'obat' => [
                    ['nama' => 'Amlodipine 10mg', 'kategori' => 'prb', 'signa' => '1 x 1', 'jumlah_hari' => 30, 'jumlah_obat' => 30],
                ],
            ]
        );

        $response->assertSessionHasErrors(['diagnosa']);
        $this->assertDatabaseCount('riwayat_pengambilan_obat_prbs', 0);

        $validResponse = $this->actingAs($this->admin)->post(
            route('admin.prb.riwayat.store', $this->pasienPrb->id),
            [
                'tanggal_diambil' => Carbon::now()->toDateString(),
                'tanggal_jatuh_tempo' => Carbon::now()->addDays(30)->toDateString(),
                'kode_diagnosa' => 'I10',
                'diagnosa' => 'Hipertensi',
                'obat' => [
                    ['nama' => 'Amlodipine 10mg', 'kategori' => 'prb', 'signa' => '1 x 1', 'jumlah_hari' => 30, 'jumlah_obat' => 30],
                ],
            ]
        );

        $validResponse->assertRedirect(route('admin.prb.show', $this->pasienPrb->id));
        $this->pasienPrb->refresh();
        $this->assertEquals('Hipertensi', $this->pasienPrb->diagnosa);
    }

    public function test_cannot_update_riwayat_when_diagnosa_is_still_lainnya(): void
    {
        $this->pasienPrb->update(['diagnosa' => 'LAINNYA']);

        $riwayat = $this->pasienPrb->riwayatPengambilan()->create([
            'tanggal_jatuh_tempo' => Carbon::now()->toDateString(),
            'tanggal_diambil' => Carbon::now()->toDateString(),
            'diagnosa' => 'LAINNYA',
            'sumber' => 'import',
        ]);

        $response = $this->actingAs($this->admin)->put(
            route('admin.prb.riwayat.update', $riwayat->id),
            [
                'tanggal_jatuh_tempo' => Carbon::now()->toDateString(),
                'tanggal_diambil' => Carbon::now()->toDateString(),
                'kode_diagnosa' => '',
                'diagnosa' => 'Lainnya',
                'obat' => [
                    ['nama' => 'Metformin 500mg', 'kategori' => 'prb', 'signa' => '2 x 1', 'jumlah_hari' => 30, 'jumlah_obat' => 60],
                ],
            ]
        );

        $response->assertSessionHasErrors(['diagnosa']);

        $validResponse = $this->actingAs($this->admin)->put(
            route('admin.prb.riwayat.update', $riwayat->id),
            [
                'tanggal_jatuh_tempo' => Carbon::now()->toDateString(),
                'tanggal_diambil' => Carbon::now()->toDateString(),
                'kode_diagnosa' => 'E11.8',
                'diagnosa' => 'Diabetes melitus tipe 2 dengan komplikasi yang tidak dirinci',
                'obat' => [
                    ['nama' => 'Metformin 500mg', 'kategori' => 'prb', 'signa' => '2 x 1', 'jumlah_hari' => 30, 'jumlah_obat' => 60],
                ],
            ]
        );

        $validResponse->assertRedirect(route('admin.prb.show', $this->pasienPrb->id));
        $riwayat->refresh();
        $this->assertEquals('E11.8', $riwayat->kode_diagnosa);
        $this->assertEquals('Diabetes melitus tipe 2 dengan komplikasi yang tidak dirinci', $riwayat->diagnosa);
    }

    public function test_replacing_lainnya_keeps_legacy_null_rows_as_lainnya_without_duplicating_new_diagnosa(): void
    {
        $this->pasienPrb->update(['diagnosa' => 'LAINNYA']);

        $legacy1 = $this->pasienPrb->riwayatPengambilan()->create([
            'tanggal_jatuh_tempo' => '2026-09-09',
            'tanggal_diambil' => '2026-09-09',
            'kode_diagnosa' => null,
            'diagnosa' => null,
            'sumber' => 'import',
        ]);
        $legacy2 = $this->pasienPrb->riwayatPengambilan()->create([
            'tanggal_jatuh_tempo' => '2026-10-09',
            'tanggal_diambil' => null,
            'kode_diagnosa' => null,
            'diagnosa' => null,
            'sumber' => 'import',
        ]);

        $this->actingAs($this->admin)->post(
            route('admin.prb.riwayat.store', $this->pasienPrb->id),
            [
                'tanggal_diambil' => '2026-11-25',
                'tanggal_jatuh_tempo' => '2026-12-25',
                'kode_diagnosa' => 'E11',
                'diagnosa' => 'Diabetes Melitus',
                'obat' => [
                    ['nama' => 'Metformin 500mg', 'kategori' => 'prb', 'signa' => '2 x 1', 'jumlah_hari' => 30, 'jumlah_obat' => 60],
                ],
            ]
        )->assertRedirect(route('admin.prb.show', $this->pasienPrb->id));

        $legacy1->refresh();
        $legacy2->refresh();

        // Riwayat lama tetap berlabel LAINNYA (tidak berubah jadi Diabetes Melitus)
        $this->assertNull($legacy1->kode_diagnosa);
        $this->assertEquals('LAINNYA', $legacy1->diagnosa);
        $this->assertNull($legacy2->kode_diagnosa);
        $this->assertEquals('LAINNYA', $legacy2->diagnosa);

        // Grup diagnosa terpisah tegas antara LAINNYA dan E11 (tidak ada duplikat Diabetes Melitus)
        $groupKeys = $this->pasienPrb->riwayatPengambilan()->get()->pluck('diagnosa_group_key')->unique()->values()->all();
        sort($groupKeys);
        $this->assertEquals(['E11', 'LAINNYA'], $groupKeys);
    }

    public function test_cannot_store_riwayat_without_pasien_no_hp_and_saves_no_hp_when_submitted(): void
    {
        $pasienTanpaHp = Pasien::create([
            'nik' => '3507123456780099',
            'nama' => 'Pasien Tanpa HP',
            'tanggal_lahir' => '1970-01-01',
            'no_hp' => null,
            'status_keaktifan' => 'aktif',
        ]);

        $prbTanpaHp = PasienPrb::create([
            'pasien_id' => $pasienTanpaHp->id,
            'diagnosa' => 'Hipertensi',
            'status_keaktifan' => 'aktif',
            'tanggal_terdaftar' => '2026-11-01',
        ]);

        // Ditolak jika no_hp pasien kosong dan no_hp_pasien tidak diisi
        $resFail = $this->actingAs($this->admin)->post(
            route('admin.prb.riwayat.store', $prbTanpaHp->id),
            [
                'tanggal_diambil' => '2026-11-26',
                'tanggal_jatuh_tempo' => '2026-12-26',
                'kode_diagnosa' => 'I10',
                'diagnosa' => 'Hipertensi',
                'no_hp_pasien' => '',
                'obat' => [
                    ['nama' => 'Amlodipine 10mg', 'kategori' => 'prb', 'signa' => '1 x 1', 'jumlah_hari' => 30, 'jumlah_obat' => 30],
                ],
            ]
        );
        $resFail->assertSessionHasErrors(['no_hp_pasien']);
        $this->assertDatabaseCount('riwayat_pengambilan_obat_prbs', 0);

        // Berhasil jika no_hp_pasien diisi lewat modal, dan no_hp profil pasien otomatis tersimpan
        $resOk = $this->actingAs($this->admin)->post(
            route('admin.prb.riwayat.store', $prbTanpaHp->id),
            [
                'tanggal_diambil' => '2026-11-26',
                'tanggal_jatuh_tempo' => '2026-12-26',
                'kode_diagnosa' => 'I10',
                'diagnosa' => 'Hipertensi',
                'no_hp_pasien' => '081234567899',
                'obat' => [
                    ['nama' => 'Amlodipine 10mg', 'kategori' => 'prb', 'signa' => '1 x 1', 'jumlah_hari' => 30, 'jumlah_obat' => 30],
                ],
            ]
        );
        $resOk->assertRedirect(route('admin.prb.show', $prbTanpaHp->id));

        $pasienTanpaHp->refresh();
        $this->assertEquals('6281234567899', $pasienTanpaHp->no_hp);
    }

    public function test_store_new_prb_patient_requires_numeric_16_digit_nik_and_no_hp(): void
    {
        // Gagal jika NIK bukan angka 16 digit atau no_hp kosong
        $resFail = $this->actingAs($this->admin)->post(route('admin.prb.store'), [
            'nik' => 'ABCD123456789012',
            'nama' => 'Pasien Baru Uji',
            'tanggal_lahir' => '1990-01-01',
            'jenis_kelamin' => 'L',
            'no_hp' => '',
        ]);
        $resFail->assertSessionHasErrors(['nik', 'no_hp']);

        // Berhasil jika NIK 16 digit angka dan no_hp terisi
        $resOk = $this->actingAs($this->admin)->post(route('admin.prb.store'), [
            'nik' => '3578010101900077',
            'nama' => 'Pasien Baru Uji Valid',
            'tanggal_lahir' => '1990-01-01',
            'jenis_kelamin' => 'L',
            'no_hp' => '081234567890',
        ]);
        $resOk->assertRedirect(route('admin.prb.index'));
        $this->assertDatabaseHas('pasien', [
            'nik' => '3578010101900077',
            'no_hp' => '6281234567890',
        ]);
    }

    public function test_cannot_store_or_update_riwayat_when_obat_list_is_empty(): void
    {
        $resStore = $this->actingAs($this->admin)->post(
            route('admin.prb.riwayat.store', $this->pasienPrb->id),
            [
                'tanggal_diambil' => Carbon::now()->toDateString(),
                'tanggal_jatuh_tempo' => Carbon::now()->addDays(30)->toDateString(),
                'kode_diagnosa' => 'I10',
                'diagnosa' => 'Hipertensi',
                'obat' => [],
            ]
        );

        $resStore->assertSessionHasErrors(['obat']);
        $this->assertDatabaseCount('riwayat_pengambilan_obat_prbs', 0);

        $riwayat = $this->pasienPrb->riwayatPengambilan()->create([
            'tanggal_jatuh_tempo' => Carbon::now()->addDays(30)->toDateString(),
            'tanggal_diambil' => Carbon::now()->toDateString(),
            'kode_diagnosa' => 'I10',
            'diagnosa' => 'Hipertensi',
            'sumber' => 'manual',
        ]);

        $resUpdate = $this->actingAs($this->admin)->put(
            route('admin.prb.riwayat.update', $riwayat->id),
            [
                'tanggal_diambil' => Carbon::now()->toDateString(),
                'tanggal_jatuh_tempo' => Carbon::now()->addDays(30)->toDateString(),
                'kode_diagnosa' => 'I10',
                'diagnosa' => 'Hipertensi',
                'obat' => [],
            ]
        );

        $resUpdate->assertSessionHasErrors(['obat']);
    }

    public function test_pengingat_filters_by_bulan_and_tahun(): void
    {
        $this->pasienPrb->riwayatPengambilan()->create([
            'tanggal_jatuh_tempo' => '2026-03-14',
            'tanggal_diambil' => null,
            'kode_diagnosa' => 'I10',
            'diagnosa' => 'Hipertensi',
            'sumber' => 'manual',
        ]);

        $this->pasienPrb->riwayatPengambilan()->create([
            'tanggal_jatuh_tempo' => '2027-03-14',
            'tanggal_diambil' => null,
            'kode_diagnosa' => 'I10',
            'diagnosa' => 'Hipertensi',
            'sumber' => 'manual',
        ]);

        $res2026 = $this->actingAs($this->admin)->get(route('admin.prb.pengingat', [
            'bulan' => 3,
            'tahun' => 2026,
        ]));
        $res2026->assertOk();
        $res2026->assertSee('14 Mar 2026');
        $res2026->assertDontSee('14 Mar 2027');

        $res2027 = $this->actingAs($this->admin)->get(route('admin.prb.pengingat', [
            'bulan' => 3,
            'tahun' => 2027,
        ]));
        $res2027->assertOk();
        $res2027->assertSee('14 Mar 2027');
        $res2027->assertDontSee('14 Mar 2026');
    }

    public function test_register_prb_hides_export_png_button_and_exports_excel(): void
    {
        $riwayat = $this->pasienPrb->riwayatPengambilan()->create([
            'tanggal_jatuh_tempo' => '2026-12-30',
            'tanggal_diambil' => '2026-11-30',
            'kode_diagnosa' => 'I10',
            'diagnosa' => 'Hipertensi',
            'sumber' => 'manual',
        ]);
        $riwayat->obatPrb()->create([
            'nama_obat' => 'Amlodipine 10mg',
            'kategori' => 'prb',
            'signa' => '1 x 1',
            'jumlah_hari' => 30,
            'jumlah_obat' => 30,
            'sumber' => 'manual',
        ]);

        $resRegister = $this->actingAs($this->admin)->get(route('admin.prb.register', [
            'mode' => 'harian',
            'tanggal' => '2026-11-30',
        ]));
        $resRegister->assertOk();
        $resRegister->assertDontSee('Export Gambar (PNG)');
        $resRegister->assertSee('Export Excel');
        $resRegister->assertSee(route('admin.prb.register.export'));

        $resExport = $this->actingAs($this->admin)->get(route('admin.prb.register.export', [
            'mode' => 'harian',
            'tanggal' => '2026-11-30',
        ]));
        $resExport->assertOk();
        $resExport->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');

        $tempFile = tempnam(sys_get_temp_dir(), 'reg_prb_');
        file_put_contents($tempFile, $resExport->streamedContent());
        $rows = IOFactory::load($tempFile)->getActiveSheet()->toArray();
        @unlink($tempFile);

        // Baris 4 (index 3) adalah header (5 kolom), baris 5 (index 4) adalah data pasien
        $this->assertCount(5, $rows);
        $this->assertCount(5, $rows[3]);
        $this->assertEquals($this->pasienPrb->pasien->nama, $rows[4][2]);
        $this->assertStringContainsString('Amlodipine 10mg', $rows[4][4]);
    }

    public function test_blocks_early_pickup_before_h_minus_1_unless_different_diagnosa_or_admin_enables_emergency(): void
    {
        // Pasien punya jadwal pending Hipertensi (I10) jatuh tempo 3 Des 2026 (H-1 = 2 Des 2026)
        $this->pasienPrb->riwayatPengambilan()->create([
            'tanggal_jatuh_tempo' => '2026-12-03',
            'tanggal_diambil' => null,
            'kode_diagnosa' => 'I10',
            'diagnosa' => 'Hipertensi',
            'sumber' => 'manual',
        ]);

        // 1. Dokter mencoba catat pengambilan tgl 1 Des 2026 (< H-1) untuk I10 -> DITOLAK
        $resBlocked = $this->actingAs($this->admin)->post(
            route('admin.prb.riwayat.store', $this->pasienPrb->id),
            [
                'tanggal_diambil' => '2026-12-01',
                'tanggal_jatuh_tempo' => '2027-01-01',
                'kode_diagnosa' => 'I10',
                'diagnosa' => 'Hipertensi',
                'obat' => [
                    ['nama' => 'Amlodipine 10mg', 'kategori' => 'prb', 'signa' => '1 x 1', 'jumlah_hari' => 30, 'jumlah_obat' => 30],
                ],
            ]
        );
        $resBlocked->assertSessionHasErrors(['tanggal_diambil']);

        // 2. Dokter mencatat tgl 1 Des 2026 untuk diagnosa BERBEDA (E11) -> DIPERBOLEHKAN
        $resDiffDiag = $this->actingAs($this->admin)->post(
            route('admin.prb.riwayat.store', $this->pasienPrb->id),
            [
                'tanggal_diambil' => '2026-12-01',
                'tanggal_jatuh_tempo' => '2027-01-01',
                'kode_diagnosa' => 'E11',
                'diagnosa' => 'Diabetes Melitus',
                'obat' => [
                    ['nama' => 'Metformin 500mg', 'kategori' => 'prb', 'signa' => '2 x 1', 'jumlah_hari' => 30, 'jumlah_obat' => 60],
                ],
            ]
        );
        $resDiffDiag->assertRedirect(route('admin.prb.show', $this->pasienPrb->id));

        // 3. Dokter mencoba catat H-1 (2 Des 2026) untuk I10 -> DIPERBOLEHKAN
        $resHMinus1 = $this->actingAs($this->admin)->post(
            route('admin.prb.riwayat.store', $this->pasienPrb->id),
            [
                'tanggal_diambil' => '2026-12-02',
                'tanggal_jatuh_tempo' => '2027-01-02',
                'kode_diagnosa' => 'I10',
                'diagnosa' => 'Hipertensi',
                'obat' => [
                    ['nama' => 'Amlodipine 10mg', 'kategori' => 'prb', 'signa' => '1 x 1', 'jumlah_hari' => 30, 'jumlah_obat' => 30],
                ],
            ]
        );
        $resHMinus1->assertRedirect(route('admin.prb.show', $this->pasienPrb->id));

        // Sekarang pending I10 jatuh tempo 2 Jan 2027 (H-1 = 1 Jan 2027).
        // 4. Dokter ($this->admin = 'Dokter Penguji') tidak boleh toggle izin darurat
        $this->actingAs($this->admin)->put(route('admin.prb.toggle-early-pickup', $this->pasienPrb->id))
            ->assertForbidden();

        // 5. Admin murni mengaktifkan izin darurat -> pengambilan sebelum H-1 oleh dokter berhasil, lalu dinonaktifkan lagi
        $pureAdmin = Pengguna::create([
            'nama' => 'Admin Murni',
            'email' => 'admin_murni@prolanis.test',
            'password' => Hash::make('password123'),
            'peran' => 'admin',
            'jabatan' => 'Admin',
            'is_active' => true,
        ]);

        $this->actingAs($pureAdmin)->put(route('admin.prb.toggle-early-pickup', $this->pasienPrb->id))
            ->assertRedirect();
        $this->assertTrue($this->pasienPrb->fresh()->allow_early_pickup);

        $resEmergency = $this->actingAs($this->admin)->post(
            route('admin.prb.riwayat.store', $this->pasienPrb->id),
            [
                'tanggal_diambil' => '2026-12-10',
                'tanggal_jatuh_tempo' => '2027-01-10',
                'kode_diagnosa' => 'I10',
                'diagnosa' => 'Hipertensi',
                'obat' => [
                    ['nama' => 'Amlodipine 10mg', 'kategori' => 'prb', 'signa' => '1 x 1', 'jumlah_hari' => 30, 'jumlah_obat' => 30],
                ],
            ]
        );
        $resEmergency->assertRedirect(route('admin.prb.show', $this->pasienPrb->id));

        $this->actingAs($pureAdmin)->put(route('admin.prb.toggle-early-pickup', $this->pasienPrb->id))
            ->assertRedirect();
        $this->assertFalse($this->pasienPrb->fresh()->allow_early_pickup);
    }

    public function test_deleting_riwayat_also_deletes_linked_next_pending_schedule_for_same_diagnosa(): void
    {
        // Simpan pengambilan 30 Nov 2026 (E11) -> otomatis membuat jadwal pending 30 Des 2026 (E11)
        $this->actingAs($this->admin)->post(
            route('admin.prb.riwayat.store', $this->pasienPrb->id),
            [
                'tanggal_diambil' => '2026-11-30',
                'tanggal_jatuh_tempo' => '2026-12-30',
                'kode_diagnosa' => 'E11',
                'diagnosa' => 'Diabetes Melitus',
                'obat' => [
                    ['nama' => 'Metformin 500mg', 'kategori' => 'prb', 'signa' => '2 x 1', 'jumlah_hari' => 30, 'jumlah_obat' => 60],
                ],
            ]
        )->assertRedirect(route('admin.prb.show', $this->pasienPrb->id));

        // Buat juga jadwal pending untuk diagnosa BERBEDA (I10) agar dipastikan tidak ikut terhapus
        $otherPending = $this->pasienPrb->riwayatPengambilan()->create([
            'tanggal_jatuh_tempo' => '2026-12-28',
            'tanggal_diambil' => null,
            'kode_diagnosa' => 'I10',
            'diagnosa' => 'Hipertensi',
            'sumber' => 'manual',
        ]);

        $takenE11 = $this->pasienPrb->riwayatPengambilan()
            ->where('kode_diagnosa', 'E11')
            ->whereNotNull('tanggal_diambil')
            ->firstOrFail();

        $pendingE11 = $this->pasienPrb->riwayatPengambilan()
            ->where('kode_diagnosa', 'E11')
            ->whereNull('tanggal_diambil')
            ->firstOrFail();

        // Hapus riwayat 30 Nov 2026 (E11) -> jadwal pending 30 Des 2026 (E11) harus ikut terhapus
        $this->actingAs($this->admin)->delete(route('admin.prb.riwayat.destroy', $takenE11->id))
            ->assertRedirect(route('admin.prb.show', $this->pasienPrb->id));

        $this->assertDatabaseMissing('riwayat_pengambilan_obat_prbs', ['id' => $takenE11->id]);
        $this->assertDatabaseMissing('riwayat_pengambilan_obat_prbs', ['id' => $pendingE11->id]);
        $this->assertDatabaseHas('riwayat_pengambilan_obat_prbs', ['id' => $otherPending->id]);
    }

    public function test_updating_riwayat_also_updates_linked_next_pending_schedule(): void
    {
        $this->actingAs($this->admin)->post(
            route('admin.prb.riwayat.store', $this->pasienPrb->id),
            [
                'tanggal_diambil' => '2027-01-05',
                'tanggal_jatuh_tempo' => '2027-02-04',
                'kode_diagnosa' => 'E11',
                'diagnosa' => 'Diabetes Melitus',
                'obat' => [
                    ['nama' => 'Metformin 500mg', 'kategori' => 'prb', 'signa' => '2 x 1', 'jumlah_hari' => 30, 'jumlah_obat' => 60],
                ],
            ]
        )->assertRedirect(route('admin.prb.show', $this->pasienPrb->id));

        $taken = $this->pasienPrb->riwayatPengambilan()->whereNotNull('tanggal_diambil')->firstOrFail();
        $pending = $this->pasienPrb->riwayatPengambilan()->whereNull('tanggal_diambil')->firstOrFail();

        // Edit pengambilan 5 Jan -> 6 Jan dan jatuh tempo berikutnya 4 Feb -> 5 Feb
        $this->actingAs($this->admin)->put(
            route('admin.prb.riwayat.update', $taken->id),
            [
                'tanggal_diambil' => '2027-01-06',
                'tanggal_jatuh_tempo' => '2027-02-05',
                'kode_diagnosa' => 'E11',
                'diagnosa' => 'Diabetes Melitus',
                'obat' => [
                    ['nama' => 'Metformin 500mg', 'kategori' => 'prb', 'signa' => '2 x 1', 'jumlah_hari' => 30, 'jumlah_obat' => 60],
                ],
            ]
        )->assertRedirect(route('admin.prb.show', $this->pasienPrb->id));

        $taken->refresh();
        $pending->refresh();

        $this->assertEquals('2027-01-06', $taken->tanggal_diambil?->toDateString());
        $this->assertEquals('2027-01-06', $taken->tanggal_jatuh_tempo?->toDateString());
        $this->assertEquals('2027-02-05', $pending->tanggal_jatuh_tempo?->toDateString());
    }

    public function test_admin_can_select_dokter_when_storing_and_updating_riwayat(): void
    {
        $pureAdmin = Pengguna::create([
            'nama' => 'Admin Pencatat',
            'email' => 'admin_pencatat@prolanis.test',
            'password' => Hash::make('password123'),
            'peran' => 'admin',
            'jabatan' => 'Admin',
            'is_active' => true,
        ]);

        $dokterKedua = Pengguna::create([
            'nama' => 'dr. Diah Miryati',
            'email' => 'diah@prolanis.test',
            'password' => Hash::make('password123'),
            'peran' => 'admin',
            'jabatan' => 'Dokter Umum',
            'is_active' => true,
        ]);

        $resCreate = $this->actingAs($pureAdmin)->get(route('admin.prb.riwayat.create', $this->pasienPrb->id));
        $resCreate->assertOk();
        $resCreate->assertSee('Dokter Pemeriksa / Pencatat Resep');
        $resCreate->assertSee('dr. Diah Miryati');

        $this->actingAs($pureAdmin)->post(
            route('admin.prb.riwayat.store', $this->pasienPrb->id),
            [
                'tanggal_diambil' => '2026-12-02',
                'tanggal_jatuh_tempo' => '2027-01-01',
                'kode_diagnosa' => 'I10',
                'diagnosa' => 'Hipertensi',
                'dokter_id' => $dokterKedua->id,
                'obat' => [
                    ['nama' => 'Amlodipine 10mg', 'kategori' => 'prb', 'signa' => '1 x 1', 'jumlah_hari' => 30, 'jumlah_obat' => 30],
                ],
            ]
        )->assertRedirect(route('admin.prb.show', $this->pasienPrb->id));

        $riwayat = $this->pasienPrb->riwayatPengambilan()->whereNotNull('tanggal_diambil')->firstOrFail();
        $this->assertEquals($dokterKedua->id, $riwayat->dicatat_oleh);

        // Update dengan dokter lain ($this->admin = 'Dokter Penguji')
        $this->actingAs($pureAdmin)->put(
            route('admin.prb.riwayat.update', $riwayat->id),
            [
                'tanggal_diambil' => '2026-12-02',
                'tanggal_jatuh_tempo' => '2027-01-01',
                'kode_diagnosa' => 'I10',
                'diagnosa' => 'Hipertensi',
                'dokter_id' => $this->admin->id,
                'obat' => [
                    ['nama' => 'Amlodipine 10mg', 'kategori' => 'prb', 'signa' => '1 x 1', 'jumlah_hari' => 30, 'jumlah_obat' => 30],
                ],
            ]
        )->assertRedirect(route('admin.prb.show', $this->pasienPrb->id));

        $this->assertEquals($this->admin->id, $riwayat->fresh()->dicatat_oleh);
    }
}
