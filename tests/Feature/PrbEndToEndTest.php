<?php

namespace Tests\Feature;

use App\Imports\PrbImport;
use App\Models\LogAktivitas;
use App\Models\Pasien;
use App\Models\PasienPrb;
use App\Models\Pengguna;
use App\Models\RiwayatPengambilanObatPrb;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PrbEndToEndTest extends TestCase
{
    use RefreshDatabase;

    private Pengguna $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = Pengguna::create([
            'nama' => 'Admin Penguji',
            'email' => 'admin@prolanis.test',
            'password' => Hash::make('password123'),
            'peran' => 'admin',
            'is_active' => true,
        ]);
    }

    /**
     * Langkah 31: Uji alur end-to-end
     * 1. Import data PRB
     * 2. Tandai riwayat sebagai jatuh tempo hari ini/terlambat
     * 3. Buka dashboard pengingat
     * 4. Hubungi via WA (tandai diingatkan)
     * 5. Catat pengambilan obat baru (dengan kategori obat PRB & Non-PRB) dan tentukan jatuh tempo berikutnya
     * 6. Pastikan pasien hilang dari dashboard pengingat begitu tanggal_diambil terisi
     */
    public function test_complete_prb_end_to_end_lifecycle(): void
    {
        // === LANGKAH 1: Simulasi Import Data PRB ===
        $import = new PrbImport;
        $import->array([
            [
                'nik' => '3507111122220001',
                'nama' => 'Ibu Siti Khadijah',
                'no_index' => 'RM-PRB-001',
                'no_kartu' => '0001234567890',
                'tanggal' => Carbon::now()->subDays(30)->format('d-m-Y'),
                'tanggal_lahir' => '15-05-1965',
                'jk' => 'P',
                'hp' => '08123456789',
                'alamat' => 'Jl. Merpati Putih No. 12',
                'kelurahan' => 'Kepanjen',
                'kecamatan' => 'Kepanjen',
                'kota' => 'Malang',
                'keluhan' => 'Ambil obat PRB rutin',
            ],
        ]);

        $this->assertEquals(1, $import->summary['pasien_baru']);
        $this->assertEquals(1, $import->summary['riwayat_baru']);

        $pasien = Pasien::where('nik', '3507111122220001')->first();
        $this->assertNotNull($pasien);
        $this->assertEquals('Ibu Siti Khadijah', $pasien->nama);

        $pasienPrb = PasienPrb::where('pasien_id', $pasien->id)->first();
        $this->assertNotNull($pasienPrb);
        $this->assertEquals('aktif', $pasienPrb->status_keaktifan);

        // === LANGKAH 2: Tandai riwayat sebagai jatuh tempo (misal terlambat 2 hari) ===
        // Buat jadwal pengambilan obat yang sudah lewat tanggal jatuh temponya
        $riwayatJatuhTempo = RiwayatPengambilanObatPrb::create([
            'pasien_prb_id' => $pasienPrb->id,
            'tanggal_jatuh_tempo' => Carbon::now()->subDays(2)->toDateString(),
            'tanggal_diambil' => null, // Belum diambil
            'sumber' => 'manual',
            'dicatat_oleh' => $this->admin->id,
        ]);

        // Pastikan accessor model bekerja sesuai spesifikasi
        $this->assertEquals('Belum Ambil (Terlambat)', $riwayatJatuhTempo->status['label']);
        $this->assertEquals(2, $riwayatJatuhTempo->selisih_hari);

        // === LANGKAH 3: Buka Dashboard Pengingat WA ===
        $responseDashboard = $this->actingAs($this->admin)->get(route('admin.prb.pengingat'));
        $responseDashboard->assertStatus(200);
        $responseDashboard->assertSee('Ibu Siti Khadijah');
        $responseDashboard->assertSee('3507111122220001');
        $responseDashboard->assertSee('Telat 2 Hari');
        // Pastikan nomor WhatsApp ternormalisasi ke format 62xxx
        $responseDashboard->assertSee('wa.me/628123456789');

        // === LANGKAH 4: Hubungi via WA (Tandai sudah diingatkan) ===
        $this->assertNull($riwayatJatuhTempo->terakhir_diingatkan);

        $responseTandai = $this->actingAs($this->admin)->postJson(
            route('admin.prb.pengingat.tandai', $riwayatJatuhTempo->id)
        );

        $responseTandai->assertStatus(200);
        $responseTandai->assertJson(['success' => true]);

        $riwayatJatuhTempo->refresh();
        $this->assertNotNull($riwayatJatuhTempo->terakhir_diingatkan);

        // === LANGKAH 5: Catat Pengambilan Obat Baru (Obat PRB & Non-PRB) + Jatuh Tempo Berikutnya ===
        $tanggalAmbilHariIni = Carbon::now()->toDateString();
        $tanggalJatuhTempoBerikutnya = Carbon::now()->addDays(30)->toDateString();

        $responseCatat = $this->actingAs($this->admin)->post(
            route('admin.prb.riwayat.store', $pasienPrb->id),
            [
                'tanggal_diambil' => $tanggalAmbilHariIni,
                'tanggal_jatuh_tempo' => $tanggalJatuhTempoBerikutnya,
                'obat' => [
                    [
                        'nama' => 'Amlodipine 10mg',
                        'kategori' => 'prb',
                    ],
                    [
                        'nama' => 'Metformin 500mg',
                        'kategori' => 'prb',
                    ],
                    [
                        'nama' => 'Vitamin B Kompleks',
                        'kategori' => 'non_prb',
                    ],
                ],
            ]
        );

        $responseCatat->assertRedirect(route('admin.prb.show', $pasienPrb->id));
        $responseCatat->assertSessionHas('success');

        // Verifikasi riwayat yang sebelumnya pending kini terisi tanggal_diambil
        $riwayatJatuhTempo->refresh();
        $this->assertEquals($tanggalAmbilHariIni, $riwayatJatuhTempo->tanggal_diambil->toDateString());

        // Verifikasi rincian obat tersimpan sesuai kategori
        $this->assertCount(3, $riwayatJatuhTempo->obatPrb);
        $this->assertEquals(2, $riwayatJatuhTempo->obatPrb()->where('kategori', 'prb')->count());
        $this->assertEquals(1, $riwayatJatuhTempo->obatPrb()->where('kategori', 'non_prb')->count());

        // Verifikasi riwayat siklus berikutnya dibuat dengan benar
        $riwayatBerikutnya = RiwayatPengambilanObatPrb::where('pasien_prb_id', $pasienPrb->id)
            ->whereNull('tanggal_diambil')
            ->first();

        $this->assertNotNull($riwayatBerikutnya);
        $this->assertEquals($tanggalJatuhTempoBerikutnya, $riwayatBerikutnya->tanggal_jatuh_tempo->toDateString());
        $this->assertEquals('Belum Jatuh Tempo', $riwayatBerikutnya->status['label']);

        // === LANGKAH 6: Pastikan Pasien HILANG dari Dashboard Pengingat ===
        $responseDashboardAfter = $this->actingAs($this->admin)->get(route('admin.prb.pengingat'));
        $responseDashboardAfter->assertStatus(200);
        $responseDashboardAfter->assertDontSee('Telat 2 Hari');
        $responseDashboardAfter->assertSee('Tidak ada pasien PRB yang perlu dihubungi');
    }

    /**
     * Uji fitur nonaktifkan pasien PRB dan dampaknya ke dashboard pengingat
     */
    public function test_deactivated_prb_patient_is_excluded_from_reminders(): void
    {
        $pasien = Pasien::create([
            'nik' => '3507999988880001',
            'nama' => 'Bapak Bambang Nonaktif',
            'tanggal_lahir' => '1960-01-01',
            'no_hp' => '08987654321',
        ]);

        $pasienPrb = PasienPrb::create([
            'pasien_id' => $pasien->id,
            'status_keaktifan' => 'aktif',
            'tanggal_terdaftar' => Carbon::now()->subMonths(2)->toDateString(),
        ]);

        // Buat riwayat terlambat
        RiwayatPengambilanObatPrb::create([
            'pasien_prb_id' => $pasienPrb->id,
            'tanggal_jatuh_tempo' => Carbon::now()->subDay()->toDateString(),
            'tanggal_diambil' => null,
            'sumber' => 'manual',
        ]);

        // Saat aktif, pasien harus muncul di dashboard pengingat
        $response1 = $this->actingAs($this->admin)->get(route('admin.prb.pengingat'));
        $response1->assertSee('Bapak Bambang Nonaktif');

        // Nonaktifkan pasien PRB
        $responseToggle = $this->actingAs($this->admin)->put(route('admin.prb.toggle-status', $pasienPrb->id));
        $responseToggle->assertRedirect();
        $this->assertEquals('tidak_aktif', $pasienPrb->fresh()->status_keaktifan);

        // Setelah dinonaktifkan, pasien TIDAK boleh muncul di pengingat meskipun telat
        $response2 = $this->actingAs($this->admin)->get(route('admin.prb.pengingat'));
        $response2->assertDontSee('Bapak Bambang Nonaktif');

        // Filter di index PRB
        $responseIndexAktif = $this->actingAs($this->admin)->get(route('admin.prb.index', ['status' => 'aktif']));
        $responseIndexAktif->assertDontSee('Bapak Bambang Nonaktif');

        $responseIndexTidakAktif = $this->actingAs($this->admin)->get(route('admin.prb.index', ['status' => 'tidak_aktif']));
        $responseIndexTidakAktif->assertSee('Bapak Bambang Nonaktif');
    }

    /**
     * Uji sinkronisasi otomatis saat pasien dinonaktifkan dari modul Prolanis utama
     */
    public function test_prb_status_syncs_when_patient_deactivated_from_prolanis(): void
    {
        $pasien = Pasien::create([
            'nik' => '3507555566660001',
            'nama' => 'Ibu Wati Sync',
            'tanggal_lahir' => '1970-03-15',
            'no_hp' => '081234567890',
            'status_keaktifan' => 'aktif',
        ]);

        $pasienPrb = PasienPrb::create([
            'pasien_id' => $pasien->id,
            'status_keaktifan' => 'aktif',
            'tanggal_terdaftar' => Carbon::now()->toDateString(),
        ]);

        // Nonaktifkan dari controller Pasien Prolanis
        $this->actingAs($this->admin)->put(route('admin.pasien.toggle-status', $pasien->id), [
            'alasan' => 'Meninggal Dunia',
        ]);

        $this->assertEquals('tidak_aktif', $pasien->fresh()->status_keaktifan);
        // Status PRB juga harus otomatis sinkron menjadi tidak_aktif
        $this->assertEquals('tidak_aktif', $pasienPrb->fresh()->status_keaktifan);
    }

    public function test_same_day_duplicate_diagnosa_is_rejected_but_different_diagnosa_is_allowed(): void
    {
        $pasien = Pasien::create([
            'nik' => '3507123412340001',
            'nama' => 'Bapak Andi Anti Dobel',
            'tanggal_lahir' => '1968-07-10',
            'no_hp' => '081234567891',
            'status_keaktifan' => 'aktif',
        ]);

        $pasienPrb = PasienPrb::create([
            'pasien_id' => $pasien->id,
            'status_keaktifan' => 'aktif',
            'kode_diagnosa' => 'I11.9',
            'diagnosa' => 'HHD',
            'tanggal_terdaftar' => Carbon::now()->subMonth()->toDateString(),
        ]);

        $tanggalAmbil = '2026-12-26';
        $jatuhTempoBerikutnya = '2027-01-25';

        // Jadwal pending awal
        $pendingAwal = RiwayatPengambilanObatPrb::create([
            'pasien_prb_id' => $pasienPrb->id,
            'tanggal_jatuh_tempo' => '2026-12-23',
            'tanggal_diambil' => null,
            'kode_diagnosa' => 'I11.9',
            'diagnosa' => 'HHD',
            'sumber' => 'manual',
            'dicatat_oleh' => $this->admin->id,
        ]);

        // Input pertama: berhasil
        $first = $this->actingAs($this->admin)->post(
            route('admin.prb.riwayat.store', $pasienPrb->id),
            [
                'tanggal_diambil' => $tanggalAmbil,
                'tanggal_jatuh_tempo' => $jatuhTempoBerikutnya,
                'kode_diagnosa' => 'I11.9',
                'diagnosa' => 'HHD',
                'obat' => [
                    ['nama' => 'Amlodipin 10 mg', 'kategori' => 'prb', 'signa' => '1 x 1', 'jumlah_hari' => 30, 'jumlah_obat' => 30],
                ],
            ]
        );

        $first->assertRedirect(route('admin.prb.show', $pasienPrb->id));
        $this->assertEquals(1, $pasienPrb->riwayatPengambilan()->whereNotNull('tanggal_diambil')->count());
        $this->assertEquals(1, $pasienPrb->riwayatPengambilan()->whereNull('tanggal_diambil')->count());

        // Simulasikan pending lama agar cek 10 detik saja tidak menangkapnya
        $pendingAwal->refresh();
        $pendingAwal->forceFill(['created_at' => now()->subDays(30)])->saveQuietly();

        // Input kedua: tanggal & diagnosa sama -> harus DITOLAK
        $second = $this->actingAs($this->admin)->from(route('admin.prb.riwayat.create', $pasienPrb->id))->post(
            route('admin.prb.riwayat.store', $pasienPrb->id),
            [
                'tanggal_diambil' => $tanggalAmbil,
                'tanggal_jatuh_tempo' => $jatuhTempoBerikutnya,
                'kode_diagnosa' => 'I11.9',
                'diagnosa' => 'HHD',
                'obat' => [
                    ['nama' => 'Amlodipin 10 mg', 'kategori' => 'prb', 'signa' => '1 x 1', 'jumlah_hari' => 30, 'jumlah_obat' => 30],
                ],
            ]
        );

        $second->assertSessionHasErrors(['tanggal_diambil']);
        $this->assertEquals(1, $pasienPrb->riwayatPengambilan()->whereNotNull('tanggal_diambil')->count());
        $this->assertEquals(1, $pasienPrb->riwayatPengambilan()->whereNull('tanggal_diambil')->count());

        // Input ketiga: tanggal sama tapi DIAGNOSA BERBEDA -> tetap DIPERBOLEHKAN
        $third = $this->actingAs($this->admin)->post(
            route('admin.prb.riwayat.store', $pasienPrb->id),
            [
                'tanggal_diambil' => $tanggalAmbil,
                'tanggal_jatuh_tempo' => $jatuhTempoBerikutnya,
                'kode_diagnosa' => 'E11',
                'diagnosa' => 'Diabetes Melitus',
                'obat' => [
                    ['nama' => 'Metformin 500 mg', 'kategori' => 'prb', 'signa' => '2 x 1', 'jumlah_hari' => 30, 'jumlah_obat' => 60],
                ],
            ]
        );

        $third->assertRedirect(route('admin.prb.show', $pasienPrb->id));
        $third->assertSessionHas('success');
        $this->assertEquals(2, $pasienPrb->riwayatPengambilan()->whereNotNull('tanggal_diambil')->count());
    }

    public function test_show_orders_pending_schedule_above_completed_when_due_dates_match(): void
    {
        $pasien = Pasien::create([
            'nik' => '3507987698760002',
            'nama' => 'Ibu Urutan Rapi',
            'tanggal_lahir' => '1964-02-20',
            'no_hp' => '081234567892',
            'status_keaktifan' => 'aktif',
        ]);

        $pasienPrb = PasienPrb::create([
            'pasien_id' => $pasien->id,
            'status_keaktifan' => 'aktif',
            'kode_diagnosa' => 'I11.9',
            'diagnosa' => 'HHD',
            'tanggal_terdaftar' => '2026-11-01',
        ]);

        // Baris sudah diambil (id lebih kecil, tanggal_jatuh_tempo sama)
        $completed = RiwayatPengambilanObatPrb::create([
            'pasien_prb_id' => $pasienPrb->id,
            'tanggal_jatuh_tempo' => '2027-01-25',
            'tanggal_diambil' => '2026-12-26',
            'kode_diagnosa' => 'I11.9',
            'diagnosa' => 'HHD',
            'sumber' => 'manual',
            'dicatat_oleh' => $this->admin->id,
        ]);

        // Baris pending selanjutnya (id lebih besar, tanggal_jatuh_tempo sama)
        $pending = RiwayatPengambilanObatPrb::create([
            'pasien_prb_id' => $pasienPrb->id,
            'tanggal_jatuh_tempo' => '2027-01-25',
            'tanggal_diambil' => null,
            'kode_diagnosa' => 'I11.9',
            'diagnosa' => 'HHD',
            'sumber' => 'manual',
            'dicatat_oleh' => $this->admin->id,
        ]);

        $response = $this->actingAs($this->admin)->get(route('admin.prb.show', $pasienPrb->id));
        $response->assertStatus(200);

        $orderedIds = $response->viewData('riwayat')->pluck('id')->all();
        $this->assertSame([$pending->id, $completed->id], $orderedIds);
    }

    public function test_simbok_medicine_picker_is_only_visible_to_pure_admin(): void
    {
        $dokter = Pengguna::create([
            'nama' => 'dr. Uji Simbok',
            'nik' => '3507111199990001',
            'password' => Hash::make('password123'),
            'peran' => 'petugas',
            'jabatan' => 'Dokter Umum',
            'is_active' => true,
        ]);

        $pasien = Pasien::create([
            'nik' => '3507222299990001',
            'nama' => 'Pasien Uji Simbok',
            'tanggal_lahir' => '1970-01-01',
            'no_hp' => '081234567893',
            'status_keaktifan' => 'aktif',
        ]);

        $pasienPrb = PasienPrb::create([
            'pasien_id' => $pasien->id,
            'status_keaktifan' => 'aktif',
            'kode_diagnosa' => 'I11.9',
            'diagnosa' => 'HHD',
            'tanggal_terdaftar' => '2026-12-01',
        ]);

        $riwayat = RiwayatPengambilanObatPrb::create([
            'pasien_prb_id' => $pasienPrb->id,
            'tanggal_jatuh_tempo' => '2026-12-26',
            'tanggal_diambil' => '2026-12-26',
            'kode_diagnosa' => 'I11.9',
            'diagnosa' => 'HHD',
            'sumber' => 'manual',
            'dicatat_oleh' => $dokter->id,
        ]);

        // Dokter tidak melihat tab SIMBOK maupun radio Non-PRB (SIMBOK) pada modal tambah obat baru
        // serta tidak melihat pilihan kategori obat saat cetak resep (langsung terkunci ke PRB)
        $this->actingAs($dokter)
            ->get(route('admin.prb.riwayat.create', $pasienPrb->id))
            ->assertOk()
            ->assertDontSee('SIMBOK (<span', false)
            ->assertDontSee('Katalog Umum / Apotek')
            ->assertDontSee('Pilih Kategori Obat yang Dicetak')
            ->assertSee('cetakFilter: "prb"', false);

        $this->actingAs($dokter)
            ->get(route('admin.prb.riwayat.edit', $riwayat->id))
            ->assertOk()
            ->assertDontSee('SIMBOK (<span', false)
            ->assertDontSee('Katalog Umum / Apotek')
            ->assertDontSee('Pilih Kategori Obat yang Dicetak')
            ->assertSee('cetakFilter: "prb"', false);

        $this->actingAs($dokter)
            ->get(route('admin.prb.show', $pasienPrb->id))
            ->assertOk()
            ->assertDontSee('Pilih Kategori Obat yang Dicetak')
            ->assertSee('cetakFilter: "prb"', false);

        // Admin murni tetap melihat tab SIMBOK, opsi Non-PRB (SIMBOK), dan pilihan kategori cetak
        $this->actingAs($this->admin)
            ->get(route('admin.prb.riwayat.create', $pasienPrb->id))
            ->assertOk()
            ->assertSee('SIMBOK (<span', false)
            ->assertSee('Katalog Umum / Apotek')
            ->assertSee('Pilih Kategori Obat yang Dicetak')
            ->assertSee('cetakFilter: "all"', false);

        $this->actingAs($this->admin)
            ->get(route('admin.prb.riwayat.edit', $riwayat->id))
            ->assertOk()
            ->assertSee('SIMBOK (<span', false)
            ->assertSee('Katalog Umum / Apotek')
            ->assertSee('Pilih Kategori Obat yang Dicetak')
            ->assertSee('cetakFilter: "all"', false);

        $this->actingAs($this->admin)
            ->get(route('admin.prb.show', $pasienPrb->id))
            ->assertOk()
            ->assertSee('Pilih Kategori Obat yang Dicetak')
            ->assertSee('cetakFilter: "all"', false);
    }

    public function test_only_pure_admin_can_bulk_delete_selected_prb_history_rows(): void
    {
        $dokter = Pengguna::create([
            'nama' => 'dr. Bukan Admin Bulk',
            'nik' => '3507111188880001',
            'password' => Hash::make('password123'),
            'peran' => 'petugas',
            'jabatan' => 'Dokter Umum',
            'is_active' => true,
        ]);

        $pasien = Pasien::create([
            'nik' => '3507333388880001',
            'nama' => 'Pasien Uji Bulk Delete',
            'tanggal_lahir' => '1970-01-01',
            'no_hp' => '081234567894',
            'status_keaktifan' => 'aktif',
        ]);

        $pasienPrb = PasienPrb::create([
            'pasien_id' => $pasien->id,
            'status_keaktifan' => 'aktif',
            'kode_diagnosa' => 'E11',
            'diagnosa' => 'Diabetes Melitus',
            'tanggal_terdaftar' => '2026-08-01',
        ]);

        $row1 = RiwayatPengambilanObatPrb::create([
            'pasien_prb_id' => $pasienPrb->id,
            'tanggal_jatuh_tempo' => '2026-09-01',
            'tanggal_diambil' => '2026-09-01',
            'kode_diagnosa' => 'E11',
            'diagnosa' => 'Diabetes Melitus',
            'sumber' => 'manual',
            'dicatat_oleh' => $this->admin->id,
        ]);
        $row2 = RiwayatPengambilanObatPrb::create([
            'pasien_prb_id' => $pasienPrb->id,
            'tanggal_jatuh_tempo' => '2026-10-01',
            'tanggal_diambil' => '2026-10-01',
            'kode_diagnosa' => 'E11',
            'diagnosa' => 'Diabetes Melitus',
            'sumber' => 'manual',
            'dicatat_oleh' => $this->admin->id,
        ]);
        $rowKeep = RiwayatPengambilanObatPrb::create([
            'pasien_prb_id' => $pasienPrb->id,
            'tanggal_jatuh_tempo' => '2026-11-01',
            'tanggal_diambil' => null,
            'kode_diagnosa' => 'E11',
            'diagnosa' => 'Diabetes Melitus',
            'sumber' => 'manual',
            'dicatat_oleh' => $this->admin->id,
        ]);

        // Pasien lain (tidak boleh ikut terhapus meski ID dikirim)
        $otherPasien = Pasien::create([
            'nik' => '3507444488880002',
            'nama' => 'Pasien Lain',
            'tanggal_lahir' => '1972-02-02',
            'no_hp' => '081234567895',
            'status_keaktifan' => 'aktif',
        ]);
        $otherPrb = PasienPrb::create([
            'pasien_id' => $otherPasien->id,
            'status_keaktifan' => 'aktif',
            'kode_diagnosa' => 'I10',
            'diagnosa' => 'Hipertensi',
            'tanggal_terdaftar' => '2026-08-01',
        ]);
        $otherRow = RiwayatPengambilanObatPrb::create([
            'pasien_prb_id' => $otherPrb->id,
            'tanggal_jatuh_tempo' => '2026-10-01',
            'tanggal_diambil' => '2026-10-01',
            'kode_diagnosa' => 'I10',
            'diagnosa' => 'Hipertensi',
            'sumber' => 'manual',
            'dicatat_oleh' => $this->admin->id,
        ]);

        // Dokter tidak melihat ceklis dan ditolak 403
        $this->actingAs($dokter)
            ->get(route('admin.prb.show', $pasienPrb->id))
            ->assertOk()
            ->assertDontSee('Hapus Terpilih');

        $this->actingAs($dokter)
            ->delete(route('admin.prb.riwayat.bulk-destroy', $pasienPrb->id), ['ids' => [$row1->id]])
            ->assertForbidden();

        // Admin murni melihat ceklis dan hanya menghapus baris yang dipilih pada pasien tersebut
        $this->actingAs($this->admin)
            ->get(route('admin.prb.show', $pasienPrb->id))
            ->assertOk()
            ->assertSee('Hapus Terpilih');

        $response = $this->actingAs($this->admin)->delete(
            route('admin.prb.riwayat.bulk-destroy', $pasienPrb->id),
            ['ids' => [$row1->id, $row2->id, $otherRow->id]]
        );

        $response->assertRedirect(route('admin.prb.show', $pasienPrb->id));
        $response->assertSessionHas('success', '2 riwayat kunjungan berhasil dihapus.');

        $this->assertDatabaseMissing('riwayat_pengambilan_obat_prbs', ['id' => $row1->id]);
        $this->assertDatabaseMissing('riwayat_pengambilan_obat_prbs', ['id' => $row2->id]);
        $this->assertDatabaseHas('riwayat_pengambilan_obat_prbs', ['id' => $rowKeep->id]);
        $this->assertDatabaseHas('riwayat_pengambilan_obat_prbs', ['id' => $otherRow->id]);
    }

    public function test_update_riwayat_log_only_records_fields_that_actually_changed(): void
    {
        $pasien = Pasien::create([
            'nik' => '3507555511119999',
            'nama' => 'Pasien Uji Log Update',
            'tanggal_lahir' => '1971-04-12',
            'no_hp' => '081234567896',
            'status_keaktifan' => 'aktif',
        ]);

        $pasienPrb = PasienPrb::create([
            'pasien_id' => $pasien->id,
            'status_keaktifan' => 'aktif',
            'kode_diagnosa' => 'I10',
            'diagnosa' => 'Hipertensi',
            'tanggal_terdaftar' => '2026-11-01',
        ]);

        $riwayat = RiwayatPengambilanObatPrb::create([
            'pasien_prb_id' => $pasienPrb->id,
            'tanggal_jatuh_tempo' => '2026-12-28',
            'tanggal_diambil' => '2026-12-28',
            'kode_diagnosa' => 'I10',
            'diagnosa' => 'Hipertensi',
            'sumber' => 'manual',
            'dicatat_oleh' => $this->admin->id,
        ]);
        $riwayat->obatPrb()->create([
            'nama_obat' => 'Amlodipin 10 mg',
            'kategori' => 'prb',
            'signa' => '1 x 1',
            'jumlah_hari' => 30,
            'jumlah_obat' => 30,
            'sumber' => 'manual',
        ]);

        $pending = RiwayatPengambilanObatPrb::create([
            'pasien_prb_id' => $pasienPrb->id,
            'tanggal_jatuh_tempo' => '2027-01-27',
            'tanggal_diambil' => null,
            'kode_diagnosa' => 'I10',
            'diagnosa' => 'Hipertensi',
            'sumber' => 'manual',
            'dicatat_oleh' => $this->admin->id,
        ]);

        // 1. Update HANYA tanggal (obat sama persis)
        $this->actingAs($this->admin)->put(route('admin.prb.riwayat.update', $riwayat->id), [
            'tanggal_diambil' => '2026-12-29',
            'tanggal_jatuh_tempo' => '2027-01-28',
            'kode_diagnosa' => 'I10',
            'diagnosa' => 'Hipertensi',
            'obat' => [
                [
                    'nama' => 'Amlodipin 10 mg',
                    'kategori' => 'prb',
                    'signa' => '1 x 1',
                    'jumlah_hari' => 30,
                    'jumlah_obat' => 30,
                ],
            ],
        ])->assertRedirect(route('admin.prb.show', $pasienPrb->id));

        $logTanggal = LogAktivitas::where('aksi', 'UPDATE_TANGGAL_PRB')->latest('id')->first();
        $this->assertNotNull($logTanggal);
        $this->assertStringContainsString('Tanggal Diambil:', $logTanggal->deskripsi);
        $this->assertStringContainsString('Jatuh Tempo Berikutnya:', $logTanggal->deskripsi);
        $this->assertStringNotContainsString('Resep Sebelumnya:', $logTanggal->deskripsi);
        $this->assertStringNotContainsString('Diubah Menjadi:', $logTanggal->deskripsi);

        // 2. Update OBAT saja (tanggal sama)
        $this->actingAs($this->admin)->put(route('admin.prb.riwayat.update', $riwayat->id), [
            'tanggal_diambil' => '2026-12-29',
            'tanggal_jatuh_tempo' => '2027-01-28',
            'kode_diagnosa' => 'I10',
            'diagnosa' => 'Hipertensi',
            'obat' => [
                [
                    'nama' => 'Amlodipin 5 mg',
                    'kategori' => 'prb',
                    'signa' => '1 x 1',
                    'jumlah_hari' => 30,
                    'jumlah_obat' => 30,
                ],
            ],
        ])->assertRedirect(route('admin.prb.show', $pasienPrb->id));

        $logObat = LogAktivitas::where('aksi', 'UPDATE_RESEP_PRB')->latest('id')->first();
        $this->assertNotNull($logObat);
        $this->assertStringContainsString('Resep Sebelumnya:', $logObat->deskripsi);
        $this->assertStringContainsString('Diubah Menjadi:', $logObat->deskripsi);
        $this->assertStringNotContainsString('Tanggal Diambil:', $logObat->deskripsi);
        $this->assertStringNotContainsString('Jatuh Tempo Berikutnya:', $logObat->deskripsi);
        $this->assertNotNull($pending->fresh());
    }
}
