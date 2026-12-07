<?php

namespace Tests\Feature\Admin;

use App\Models\Kendaraan;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class KendaraanPenghapusanTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::dropIfExists('pengembalian');
        Schema::dropIfExists('peminjaman');
        Schema::dropIfExists('servis');
        Schema::dropIfExists('pembayaran_pajak');
        Schema::dropIfExists('catatan_bbm');
        Schema::dropIfExists('kendaraan');
        Schema::dropIfExists('pengguna');

        Schema::create('pengguna', function (Blueprint $table) {
            $table->id();
            $table->string('nama_seksi');
            $table->string('username')->unique();
            $table->string('password');
            $table->string('peran')->default('pegawai');
            $table->boolean('aktif')->default(true);
            $table->rememberToken();
            $table->timestamps();
        });

        Schema::create('kendaraan', function (Blueprint $table) {
            $table->id();
            $table->string('plat')->unique();
            $table->string('jenis');
            $table->string('status')->default('Tersedia');
            $table->date('stnk_berlaku')->nullable();
            $table->date('bpkb_berlaku')->nullable();
            $table->timestamps();
        });

        Schema::create('peminjaman', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kendaraan_id')->constrained('kendaraan')->restrictOnDelete();
            $table->string('status')->default('menunggu');
        });

        Schema::create('pengembalian', function (Blueprint $table) {
            $table->id();
            $table->foreignId('peminjaman_id')->constrained('peminjaman')->cascadeOnDelete();
            $table->string('status')->default('menunggu');
        });

        foreach (['servis', 'pembayaran_pajak', 'catatan_bbm'] as $tableName) {
            Schema::create($tableName, function (Blueprint $table) {
                $table->id();
                $table->foreignId('kendaraan_id')->constrained('kendaraan')->cascadeOnDelete();
            });
        }
    }

    protected function tearDown(): void
    {
        Schema::dropIfExists('pengembalian');
        Schema::dropIfExists('peminjaman');
        Schema::dropIfExists('servis');
        Schema::dropIfExists('pembayaran_pajak');
        Schema::dropIfExists('catatan_bbm');
        Schema::dropIfExists('kendaraan');
        Schema::dropIfExists('pengguna');

        parent::tearDown();
    }

    public function test_admin_can_delete_vehicle_and_all_its_history(): void
    {
        $admin = User::create([
            'nama_seksi' => 'Admin',
            'username' => 'admin-kendaraan',
            'password' => 'password',
            'peran' => 'admin',
            'aktif' => true,
        ]);
        $vehicle = Kendaraan::create([
            'plat' => 'D 1234 AB',
            'jenis' => 'Toyota Avanza',
            'status' => 'Sedang dipakai',
        ]);
        $loanId = DB::table('peminjaman')->insertGetId([
            'kendaraan_id' => $vehicle->id,
        ]);
        DB::table('pengembalian')->insert([
            'peminjaman_id' => $loanId,
        ]);
        foreach (['servis', 'pembayaran_pajak', 'catatan_bbm'] as $tableName) {
            DB::table($tableName)->insert([
                'kendaraan_id' => $vehicle->id,
            ]);
        }

        $response = $this->actingAs($admin)->delete(route('admin.kendaraan.destroy', $vehicle));

        $response->assertRedirect(route('admin.kendaraan.index'));
        $this->assertDatabaseMissing('kendaraan', ['id' => $vehicle->id]);
        $this->assertDatabaseMissing('peminjaman', ['id' => $loanId]);
        $this->assertDatabaseMissing('pengembalian', ['peminjaman_id' => $loanId]);
        foreach (['servis', 'pembayaran_pajak', 'catatan_bbm'] as $tableName) {
            $this->assertDatabaseMissing($tableName, ['kendaraan_id' => $vehicle->id]);
        }
    }

    public function test_vehicle_form_does_not_offer_the_removed_status(): void
    {
        $admin = User::create([
            'nama_seksi' => 'Admin',
            'username' => 'admin-form-kendaraan',
            'password' => 'password',
            'peran' => 'admin',
            'aktif' => true,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.kendaraan.create'))
            ->assertOk()
            ->assertDontSee('Tidak tersedia');
    }

    public function test_migration_normalizes_vehicles_with_the_removed_status(): void
    {
        $vehicle = Kendaraan::create([
            'plat' => 'D 5678 CD',
            'jenis' => 'Toyota Avanza',
            'status' => 'Tidak tersedia',
        ]);
        $migration = require database_path('migrations/2026_12_06_180406_hapus_status_tidak_tersedia_dari_kendaraan.php');

        $migration->up();

        $this->assertDatabaseHas('kendaraan', [
            'id' => $vehicle->id,
            'status' => 'Tersedia',
        ]);
    }
}
