<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {

        DB::table('kendaraan')->where('status', 'Tidak tersedia')->update(['status' => 'Tersedia']);

        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE kendaraan MODIFY status ENUM('Tersedia','Sedang dipakai','Sedang diservis','Rusak') NOT NULL DEFAULT 'Tersedia'");
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE kendaraan MODIFY status ENUM('Tersedia','Tidak tersedia','Sedang dipakai','Sedang diservis','Rusak') NOT NULL DEFAULT 'Tersedia'");
        }
    }
};
