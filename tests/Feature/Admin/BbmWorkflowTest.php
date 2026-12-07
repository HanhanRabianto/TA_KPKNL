<?php

namespace Tests\Feature\Admin;

use App\Models\CatatanBbm;
use App\Models\Kendaraan;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BbmWorkflowTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::dropIfExists('catatan_bbm');
        Schema::dropIfExists('pengembalian');
        Schema::dropIfExists('peminjaman');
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
            $table->string('tipe')->default('Minibus');
            $table->unsignedTinyInteger('kapasitas')->default(7);
            $table->string('status')->default('Tersedia');
            $table->date('stnk_berlaku')->nullable();
            $table->date('bpkb_berlaku')->nullable();
            $table->timestamps();
        });

        Schema::create('peminjaman', function (Blueprint $table) {
            $table->id();
            $table->string('status');
        });

        Schema::create('pengembalian', function (Blueprint $table) {
            $table->id();
            $table->string('status');
        });

        Schema::create('catatan_bbm', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kendaraan_id')->constrained('kendaraan');
            $table->date('tgl_pemberian');
            $table->date('tgl_pengembalian');
            $table->string('petugas', 100);
            $table->unsignedSmallInteger('jumlah_kupon');
            $table->decimal('total', 14, 2);
            $table->string('foto_struk', 255);
            $table->timestamps();
        });

        $migration = require database_path('migrations/2026_12_03_010309_make_return_fields_nullable_on_catatan_bbm_table.php');
        $migration->up();
    }

    protected function tearDown(): void
    {
        Schema::dropIfExists('catatan_bbm');
        Schema::dropIfExists('pengembalian');
        Schema::dropIfExists('peminjaman');
        Schema::dropIfExists('kendaraan');
        Schema::dropIfExists('pengguna');

        parent::tearDown();
    }

    public function test_coupon_issue_is_saved_before_return_details_are_filled(): void
    {
        $admin = $this->createAdmin();
        $vehicle = $this->createVehicle();

        $this->actingAs($admin)
            ->post(route('admin.bbm.store'), [
                'kendaraan_id' => $vehicle->id,
                'tgl_pemberian' => '2026-11-30',
                'petugas' => 'Petugas BBM',
                'jumlah_kupon' => 4,
            ])
            ->assertRedirect(route('admin.bbm.index'));

        $this->assertDatabaseHas('catatan_bbm', [
            'kendaraan_id' => $vehicle->id,
            'tgl_pemberian' => '2026-11-30 00:00:00',
            'petugas' => 'Petugas BBM',
            'jumlah_kupon' => 4,
            'tgl_pengembalian' => null,
            'total' => null,
            'foto_struk' => null,
        ]);

        $bbm = CatatanBbm::firstOrFail();

        $this->actingAs($admin)
            ->get(route('admin.bbm.index'))
            ->assertOk()
            ->assertSee('Belum dikembalikan')
            ->assertSee('Isi Pengembalian');

        $this->actingAs($admin)
            ->get(route('admin.bbm.pengembalian', $bbm))
            ->assertOk()
            ->assertSee('Tanggal pengembalian kupon')
            ->assertSee('Foto struk SPBU (opsional');

        $this->actingAs($admin)
            ->patch(route('admin.bbm.pengembalian.simpan', $bbm), [
                'tgl_pengembalian' => '2026-12-01',
                'total' => 275000,
            ])
            ->assertRedirect(route('admin.bbm.index'));

        $this->assertDatabaseHas('catatan_bbm', [
            'id' => $bbm->id,
            'tgl_pengembalian' => '2026-12-01 00:00:00',
            'total' => 275000,
            'foto_struk' => null,
        ]);
    }

    public function test_return_date_cannot_be_before_the_coupon_issue_date(): void
    {
        $admin = $this->createAdmin();
        $bbm = $this->createPendingRecord($admin);

        $response = $this->actingAs($admin)
            ->patch(route('admin.bbm.pengembalian.simpan', $bbm), [
                'tgl_pengembalian' => '2026-11-29',
                'total' => 275000,
            ]);

        $response->assertSessionHasErrors([
            'tgl_pengembalian' => 'Tanggal pengembalian kupon tidak boleh sebelum tanggal pemberian.',
        ]);

        $this->assertDatabaseHas('catatan_bbm', [
            'id' => $bbm->id,
            'tgl_pengembalian' => null,
            'total' => null,
        ]);
    }

    public function test_receipt_photo_is_saved_when_provided(): void
    {
        Storage::fake();

        $admin = $this->createAdmin();
        $bbm = $this->createPendingRecord($admin);

        $this->actingAs($admin)
            ->patch(route('admin.bbm.pengembalian.simpan', $bbm), [
                'tgl_pengembalian' => '2026-12-01',
                'total' => 275000,
                'foto_struk' => UploadedFile::fake()->image('struk.png'),
            ])
            ->assertRedirect(route('admin.bbm.index'));

        $bbm->refresh();

        $this->assertNotNull($bbm->foto_struk);
        Storage::assertExists($bbm->foto_struk);
    }

    public function test_completed_return_cannot_be_submitted_again(): void
    {
        $admin = $this->createAdmin();
        $bbm = $this->createPendingRecord($admin);

        $this->actingAs($admin)
            ->patch(route('admin.bbm.pengembalian.simpan', $bbm), [
                'tgl_pengembalian' => '2026-12-01',
                'total' => 275000,
            ])
            ->assertRedirect(route('admin.bbm.index'));

        $this->actingAs($admin)
            ->patch(route('admin.bbm.pengembalian.simpan', $bbm), [
                'tgl_pengembalian' => '2026-12-02',
                'total' => 300000,
            ])
            ->assertNotFound();

        $this->assertDatabaseHas('catatan_bbm', [
            'id' => $bbm->id,
            'tgl_pengembalian' => '2026-12-01 00:00:00',
            'total' => 275000,
        ]);
    }

    private function createAdmin(): User
    {
        return User::create([
            'nama_seksi' => 'Admin',
            'username' => 'admin-bbm',
            'password' => 'password',
            'peran' => 'admin',
            'aktif' => true,
        ]);
    }

    private function createVehicle(): Kendaraan
    {
        return Kendaraan::create([
            'plat' => 'D 1234 AB',
            'jenis' => 'Toyota Avanza',
            'tipe' => 'Minibus',
            'kapasitas' => 7,
            'status' => 'Tersedia',
        ]);
    }

    private function createPendingRecord(User $admin): CatatanBbm
    {
        $vehicle = $this->createVehicle();

        $this->actingAs($admin)
            ->post(route('admin.bbm.store'), [
                'kendaraan_id' => $vehicle->id,
                'tgl_pemberian' => '2026-11-30',
                'petugas' => 'Petugas BBM',
                'jumlah_kupon' => 4,
            ])
            ->assertRedirect(route('admin.bbm.index'));

        return CatatanBbm::firstOrFail();
    }
}
