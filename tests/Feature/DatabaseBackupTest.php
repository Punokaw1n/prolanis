<?php

namespace Tests\Feature;

use App\Models\Pasien;
use App\Models\PasienPrb;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DatabaseBackupTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $dokter;

    private User $farmasi;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::create([
            'nama' => 'Admin Backup',
            'username' => 'admin_backup',
            'password' => bcrypt('password'),
            'peran' => 'admin',
            'jabatan' => 'Admin',
            'is_active' => true,
        ]);

        $this->dokter = User::create([
            'nama' => 'dr. Dokter Backup',
            'username' => 'dokter_backup',
            'password' => bcrypt('password'),
            'peran' => 'admin',
            'jabatan' => 'Dokter Umum',
            'is_active' => true,
        ]);

        $this->farmasi = User::create([
            'nama' => 'Farmasi Backup',
            'username' => 'farmasi_backup',
            'password' => bcrypt('password'),
            'peran' => 'petugas',
            'jabatan' => 'Apoteker',
            'is_active' => true,
        ]);
    }

    public function test_only_pure_admin_sees_and_can_download_database_backup(): void
    {
        Pasien::create([
            'nik' => '3578010101900088',
            'nama' => 'Pasien Backup Uji',
            'tanggal_lahir' => '1990-01-01',
            'no_hp' => '6281234567890',
        ]);

        $this->actingAs($this->admin)->get(route('admin.log.index'))
            ->assertOk()
            ->assertSee('Backup Database (.sql)');

        $this->actingAs($this->admin)->get(route('admin.dashboard'))
            ->assertOk()
            ->assertDontSee('Backup Database (.sql)');

        $this->actingAs($this->dokter)->get(route('admin.database.backup'))
            ->assertForbidden();

        $this->actingAs($this->farmasi)->get(route('admin.database.backup'))
            ->assertForbidden();

        $response = $this->actingAs($this->admin)->get(route('admin.database.backup'));
        $response->assertOk();
        $response->assertHeader('content-disposition');

        $sql = $response->streamedContent();
        $this->assertStringContainsString('DROP TABLE IF EXISTS', $sql);
        $this->assertStringContainsString('INSERT INTO', $sql);
        $this->assertStringContainsString('Pasien Backup Uji', $sql);

        $this->assertDatabaseHas('log_aktivitas', [
            'aksi' => 'BACKUP_DATABASE',
        ]);
    }

    public function test_dashboard_displays_prb_pickup_and_new_patient_charts(): void
    {
        $pasien = Pasien::create([
            'nik' => '3578010101900099',
            'nama' => 'Pasien Chart Uji',
            'tanggal_lahir' => '1990-01-01',
            'no_hp' => '6281234567891',
        ]);

        $prb = PasienPrb::create([
            'pasien_id' => $pasien->id,
            'diagnosa' => 'Hipertensi',
            'status_keaktifan' => 'aktif',
            'tanggal_terdaftar' => now()->toDateString(),
        ]);

        $prb->riwayatPengambilan()->create([
            'tanggal_jatuh_tempo' => now()->addDays(30)->toDateString(),
            'tanggal_diambil' => now()->toDateString(),
            'kode_diagnosa' => 'I10',
            'diagnosa' => 'Hipertensi',
            'sumber' => 'manual',
        ]);

        $response = $this->actingAs($this->admin)->get(route('admin.dashboard'));
        $response->assertOk();
        $response->assertSee('Pasien Mengambil Obat PRB');
        $response->assertSee('Pasien PRB Baru Ditambahkan');
        $response->assertSee('chartBerobatPrb');
        $response->assertSee('chartPasienPrbBaru');
        $response->assertSee('Hari Ini: 1');
    }
}
