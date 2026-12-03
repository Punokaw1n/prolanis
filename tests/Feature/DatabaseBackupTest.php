<?php

namespace Tests\Feature;

use App\Models\Pasien;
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
}
