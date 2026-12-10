<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('pengguna')
            ->where('nama', 'Admin Test')
            ->update(['nama' => 'Administrator Kalijudan']);
    }

    public function down(): void
    {
        DB::table('pengguna')
            ->where('nama', 'Administrator Kalijudan')
            ->update(['nama' => 'Admin Test']);
    }
};
