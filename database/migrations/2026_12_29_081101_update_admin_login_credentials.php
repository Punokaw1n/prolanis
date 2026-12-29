<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('pengguna')
            ->where('email', 'admin@prolanis.com')
            ->update([
                'email' => 'admin_kalijudan',
                'password' => Hash::make('pkmkalijudan!'),
                'updated_at' => now(),
            ]);
    }

    public function down(): void
    {
        DB::table('pengguna')
            ->where('email', 'admin_kalijudan')
            ->update([
                'email' => 'admin@prolanis.com',
                'password' => Hash::make('password'),
                'updated_at' => now(),
            ]);
    }
};
