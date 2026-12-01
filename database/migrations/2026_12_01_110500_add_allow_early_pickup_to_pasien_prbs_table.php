<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pasien_prbs', function (Blueprint $table): void {
            $table->boolean('allow_early_pickup')->default(false)->after('status_keaktifan');
        });
    }

    public function down(): void
    {
        Schema::table('pasien_prbs', function (Blueprint $table): void {
            $table->dropColumn('allow_early_pickup');
        });
    }
};
