<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('catatan_bbm', function (Blueprint $table) {
            $table->date('tgl_pengembalian')->nullable()->change();
            $table->decimal('total', 14, 2)->nullable()->change();
            $table->string('foto_struk', 255)->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('catatan_bbm', function (Blueprint $table) {
            $table->date('tgl_pengembalian')->nullable(false)->change();
            $table->decimal('total', 14, 2)->nullable(false)->change();
            $table->string('foto_struk', 255)->nullable(false)->change();
        });
    }
};
