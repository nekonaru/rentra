<?php

namespace Tests\Feature;

use App\Enums\StatusPemesanan;
use App\Models\AturanTarif;
use App\Models\Pemesanan;
use App\Models\Rental;
use App\Models\Unit;
use App\Models\User;
use App\Services\LayananInvoice;
use App\Services\PengelolaUnit;
use App\Support\NomorWa;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class V3PenyempurnaanTest extends TestCase
{
    use RefreshDatabase;

    public function test_normalisasi_nomor_wa(): void
    {
        $this->assertSame('6281234567890', NomorWa::normalisasi('0812-3456-7890'));
        $this->assertSame('6281234567890', NomorWa::normalisasi('+62 812 3456 7890'));
        $this->assertSame('6281234567890', NomorWa::normalisasi('81234567890'));
        $this->assertSame('6281234567890', NomorWa::normalisasi('6281234567890'));
        $this->assertSame('', NomorWa::normalisasi('abc'));
        $this->assertSame('0812-3456-7890', NomorWa::formatLokal('6281234567890'));
    }

    public function test_pesan_validasi_berbahasa_indonesia(): void
    {
        $pemilik = User::factory()->create();
        Rental::factory()->for($pemilik)->create(['slug' => 'lokalisasi']);

        $response = $this->actingAs($pemilik)->put(route('pengaturan.perbarui'), [
            'nama' => '',
            'no_wa' => '628777111222',
            'durasi_tahan_menit' => 90,
            'batas_verifikasi_jam' => 24,
            'persen_dp' => 30,
        ]);

        $response->assertSessionHasErrors('nama');
        $pesan = session('errors')->first('nama');
        $this->assertStringContainsString('wajib diisi', $pesan);
        $this->assertStringContainsString('Nama rental', $pesan);
    }

    public function test_pengaturan_menerima_nomor_wa_format_lokal(): void
    {
        $pemilik = User::factory()->create();
        Rental::factory()->for($pemilik)->create(['slug' => 'wa-lokal']);

        $this->actingAs($pemilik)->put(route('pengaturan.perbarui'), [
            'nama' => 'Rental Wa Lokal',
            'no_wa' => '0812-3456-7890',
            'durasi_tahan_menit' => 60,
            'batas_verifikasi_jam' => 24,
            'persen_dp' => 50,
        ])->assertRedirect(route('pengaturan.edit'));

        $this->assertSame('6281234567890', $pemilik->rental->fresh()->no_wa);
    }

    public function test_booking_publik_menerima_nomor_wa_format_lokal(): void
    {
        $rental = Rental::factory()->for(User::factory())->create(['slug' => 'wa-publik']);
        $unit = Unit::factory()->for($rental)->create();
        AturanTarif::factory()->for($unit)->create();

        $mulai = now()->addDays(2)->setTime(9, 0);
        $selesai = now()->addDays(3)->setTime(9, 0);

        $this->post(route('publik.pemesanan.simpan', [$rental->slug, $unit->id]), [
            'nama_penyewa' => 'Penyewa Uji',
            'wa' => '0812 3456 7890',
            'mulai' => $mulai->format('Y-m-d H:i:s'),
            'selesai' => $selesai->format('Y-m-d H:i:s'),
        ])->assertRedirect();

        $this->assertDatabaseHas('pemesanan', [
            'nama_penyewa' => 'Penyewa Uji',
            'wa' => '6281234567890',
        ]);
    }

    public function test_halaman_404_berbahasa_indonesia(): void
    {
        $this->get('/halaman-yang-pasti-tidak-ada-xyz')
            ->assertStatus(404)
            ->assertSee('Halaman tidak ditemukan');
    }

    public function test_foto_unit_rusak_ditolak_tanpa_membuat_unit(): void
    {
        Storage::fake('public');
        $rental = Rental::factory()->for(User::factory())->create(['slug' => 'foto-rusak']);

        $path = tempnam(sys_get_temp_dir(), 'foto-rusak-');
        file_put_contents($path, "\xFF\xD8\xFF\xE0".str_repeat('x', 64));
        $foto = new UploadedFile($path, 'rusak.jpg', 'image/jpeg', null, true);

        try {
            app(PengelolaUnit::class)->buat($rental->id, [
                'nama' => 'Unit Foto Rusak',
                'tarif_per_hari' => 100000,
                'tarif_per_jam' => 10000,
            ], $foto);

            $this->fail('Foto rusak seharusnya ditolak.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('foto', $e->errors());
        }

        $this->assertDatabaseMissing('unit', ['nama' => 'Unit Foto Rusak']);
    }

    public function test_logo_rental_dibersihkan_dan_tersimpan(): void
    {
        Storage::fake('public');
        $pemilik = User::factory()->create();
        Rental::factory()->for($pemilik)->create(['slug' => 'logo-bersih']);

        $this->actingAs($pemilik)->put(route('pengaturan.perbarui'), [
            'nama' => 'Rental Logo',
            'no_wa' => '628777111222',
            'durasi_tahan_menit' => 60,
            'batas_verifikasi_jam' => 24,
            'persen_dp' => 50,
            'logo' => UploadedFile::fake()->image('logo.png', 120, 120),
        ])->assertRedirect(route('pengaturan.edit'));

        $rental = $pemilik->rental->fresh();
        $this->assertNotNull($rental->logo_path);
        Storage::disk('public')->assertExists($rental->logo_path);
    }

    public function test_pencarian_pemesanan_berdasarkan_nama(): void
    {
        $pemilik = User::factory()->create();
        $rental = Rental::factory()->for($pemilik)->create(['slug' => 'cari-pemesanan']);
        $unit = Unit::factory()->for($rental)->create();
        Pemesanan::factory()->for($unit)->terkonfirmasi()->create([
            'rental_id' => $rental->id, 'nama_penyewa' => 'Budi Santoso', 'wa' => '6281234567890',
        ]);
        Pemesanan::factory()->for($unit)->terkonfirmasi()->create([
            'rental_id' => $rental->id, 'nama_penyewa' => 'Siti Rahayu',
        ]);

        $response = $this->actingAs($pemilik)->get(route('pemesanan.index', ['q' => 'Budi']))
            ->assertOk()
            ->assertSee('Budi Santoso')
            ->assertSee('0812-3456-7890')
            ->assertDontSee('Siti Rahayu');

        $this->assertCount(1, $response->viewData('berjalan'));
    }

    public function test_terima_dp_kedua_ditolak_dan_invoice_tetap(): void
    {
        $pemilik = User::factory()->create();
        $rental = Rental::factory()->for($pemilik)->create(['slug' => 'terima-dobel']);
        $unit = Unit::factory()->for($rental)->create();
        $p = Pemesanan::factory()->for($unit)->create([
            'rental_id' => $rental->id,
            'status' => StatusPemesanan::MenungguVerifikasi,
            'nomor_invoice' => null,
        ]);

        $this->actingAs($pemilik)->post(route('verifikasi.terima', $p))->assertSessionHas('status');
        $invoice = $p->fresh()->nomor_invoice;
        $this->assertNotNull($invoice);

        $this->actingAs($pemilik)->post(route('verifikasi.terima', $p))->assertForbidden();
        $this->assertSame($invoice, $p->fresh()->nomor_invoice);
        $this->assertSame(1, $p->riwayatStatus()->where('status', StatusPemesanan::Terkonfirmasi->value)->count());
    }

    public function test_backup_memangkas_file_lebih_dari_30_hari(): void
    {
        Storage::fake('local');
        Process::fake();

        Storage::disk('local')->put('backups/rentra-20200101-000000.sql', 'lama');
        Storage::disk('local')->put('backups/rentra-baru.sql', 'baru');
        touch(Storage::disk('local')->path('backups/rentra-20200101-000000.sql'), now()->subDays(31)->timestamp);

        $this->assertSame(0, Artisan::call('rentra:backup'));

        Storage::disk('local')->assertMissing('backups/rentra-20200101-000000.sql');
        Storage::disk('local')->assertExists('backups/rentra-baru.sql');
    }

    public function test_foto_unit_diskalakan_maksimum_1600px(): void
    {
        Storage::fake('public');
        $rental = Rental::factory()->for(User::factory())->create(['slug' => 'foto-besar']);
        $foto = UploadedFile::fake()->image('besar.jpg', 2000, 1000);

        $unit = app(PengelolaUnit::class)->buat($rental->id, [
            'nama' => 'Unit Foto Besar',
            'tarif_per_hari' => 100000,
            'tarif_per_jam' => 10000,
            'minimal_sewa_jam' => 3,
            'toleransi_menit' => 0,
        ], $foto);

        $info = getimagesize(Storage::disk('public')->path($unit->jalur_foto));
        $this->assertSame(1600, $info[0]);
        $this->assertSame(800, $info[1]);
        $this->assertSame('image/webp', $info['mime']);
        $this->assertTrue(str_ends_with($unit->jalur_foto, '.webp'));

        $thumb = 'unit/thumb-'.basename($unit->jalur_foto);
        Storage::disk('public')->assertExists($thumb);
        $infoThumb = getimagesize(Storage::disk('public')->path($thumb));
        $this->assertSame(400, $infoThumb[0]);
    }

    public function test_halaman_publik_memakai_thumbnail_bila_ada(): void
    {
        Storage::fake('public');
        $rental = Rental::factory()->for(User::factory())->create(['slug' => 'thumb-publik']);
        $unit = Unit::factory()->for($rental)->create(['nama' => 'Unit Thumb', 'jalur_foto' => 'unit/abc.jpg']);
        AturanTarif::factory()->for($unit)->create();
        Storage::disk('public')->put('unit/abc.jpg', 'asli');
        Storage::disk('public')->put('unit/thumb-abc.jpg', 'mini');

        $this->get('/thumb-publik')
            ->assertOk()
            ->assertSee('thumb-abc.jpg');
    }

    public function test_hapus_unit_menghapus_berkas_foto_dan_thumbnail(): void
    {
        Storage::fake('public');
        $pemilik = User::factory()->create();
        $rental = Rental::factory()->for($pemilik)->create(['slug' => 'hapus-berkas']);
        $unit = app(PengelolaUnit::class)->buat($rental->id, [
            'nama' => 'Unit Sekali Pakai',
            'tarif_per_hari' => 100000,
            'tarif_per_jam' => 10000,
            'minimal_sewa_jam' => 3,
            'toleransi_menit' => 0,
        ], UploadedFile::fake()->image('foto.jpg', 800, 600));

        $jalur = $unit->jalur_foto;
        $thumb = 'unit/thumb-'.basename($jalur);
        Storage::disk('public')->assertExists($thumb);

        $this->actingAs($pemilik)->delete(route('unit.destroy', $unit))->assertRedirect(route('unit.index'));

        Storage::disk('public')->assertMissing($jalur);
        Storage::disk('public')->assertMissing($thumb);
    }

    public function test_halaman_503_berbahasa_indonesia(): void
    {
        $this->assertStringContainsString('pemeliharaan', view('errors.503')->render());
    }

    public function test_bukti_dp_tenant_lain_tidak_bisa_diunduh(): void
    {
        Storage::fake('local');
        $pemilikA = User::factory()->create();
        $rentalA = Rental::factory()->for($pemilikA)->create(['slug' => 'bukti-a']);
        $unitA = Unit::factory()->for($rentalA)->create();
        $p = Pemesanan::factory()->for($unitA)->create([
            'rental_id' => $rentalA->id,
            'jalur_bukti' => 'bukti/RAHASIA.png',
        ]);
        Storage::disk('local')->put('bukti/RAHASIA.png', 'isi-bukti');

        $pemilikB = User::factory()->create();
        Rental::factory()->for($pemilikB)->create(['slug' => 'bukti-b']);

        $this->actingAs($pemilikB)->get(route('pemesanan.bukti', $p))->assertForbidden();
    }

    public function test_invoice_tenant_lain_ditolak(): void
    {
        $pemilikA = User::factory()->create();
        $rentalA = Rental::factory()->for($pemilikA)->create(['slug' => 'invoice-a']);
        $unitA = Unit::factory()->for($rentalA)->create();
        $p = Pemesanan::factory()->for($unitA)->terkonfirmasi()->create([
            'rental_id' => $rentalA->id,
            'nomor_invoice' => 'INV/'.now()->format('Y').'/0001',
        ]);

        $pemilikB = User::factory()->create();
        Rental::factory()->for($pemilikB)->create(['slug' => 'invoice-b']);

        $this->actingAs($pemilikB)->get(route('invoice.tampil', $p))->assertForbidden();
    }

    public function test_invoice_urutan_melewati_9999(): void
    {
        $rental = Rental::factory()->for(User::factory())->create(['slug' => 'invoice-besar']);
        $unit = Unit::factory()->for($rental)->create();
        Pemesanan::factory()->for($unit)->create([
            'rental_id' => $rental->id,
            'nomor_invoice' => 'INV/'.now()->format('Y').'/10000',
        ]);
        $target = Pemesanan::factory()->for($unit)->create([
            'rental_id' => $rental->id,
            'nomor_invoice' => null,
        ]);

        $nomor = app(LayananInvoice::class)->hasilkan($target);

        $this->assertSame('INV/'.now()->format('Y').'/10001', $nomor);
    }

    public function test_seeder_demo_membuat_foto_unit_dan_thumbnail(): void
    {
        Storage::fake('public');

        $this->seed(DatabaseSeeder::class);

        $kamera = Unit::where('nama', 'Sony A7 III Kit 28-70mm')->firstOrFail();
        $this->assertNotNull($kamera->jalur_foto);
        Storage::disk('public')->assertExists($kamera->jalur_foto);
        Storage::disk('public')->assertExists('unit/thumb-'.basename($kamera->jalur_foto));
        $this->assertSame(3, Unit::where('rental_id', $kamera->rental_id)->whereNotNull('jalur_foto')->count());
    }

    public function test_seeder_menghormati_kata_sandi_akun_demo_dari_env(): void
    {
        $_ENV['DEMO_PASSWORD'] = 'rahasia-demo-123';
        $_SERVER['DEMO_PASSWORD'] = 'rahasia-demo-123';
        putenv('DEMO_PASSWORD=rahasia-demo-123');

        try {
            $this->seed(DatabaseSeeder::class);
            $this->assertTrue(Auth::attempt([
                'email' => 'demo@rentra.test',
                'password' => 'rahasia-demo-123',
            ]));
        } finally {
            unset($_ENV['DEMO_PASSWORD'], $_SERVER['DEMO_PASSWORD']);
            putenv('DEMO_PASSWORD');
        }
    }

    public function test_kalender_ics_mengescape_koma_dan_titik_koma(): void
    {
        $rental = Rental::factory()->for(User::factory())->create(['slug' => 'ics-aman']);
        $unit = Unit::factory()->for($rental)->create(['nama' => 'Kamera, Lensa; Pro']);
        Pemesanan::factory()->for($unit)->create([
            'rental_id' => $rental->id,
            'kode' => 'KODEICS123',
        ]);

        $response = $this->get('/pemesanan/KODEICS123/kalender')->assertOk();

        $this->assertStringContainsString('Kamera\\, Lensa\\; Pro', $response->getContent());
    }

    public function test_dashboard_dengan_query_terbatas(): void
    {
        $pemilik = User::factory()->create();
        $rental = Rental::factory()->for($pemilik)->create(['slug' => 'query-dashboard']);
        $unit = Unit::factory()->for($rental)->create();
        Pemesanan::factory()->for($unit)->count(3)->create([
            'rental_id' => $rental->id,
            'status' => StatusPemesanan::Terkonfirmasi,
        ]);

        DB::enableQueryLog();
        $this->actingAs($pemilik)->get(route('dashboard'))->assertOk();
        $jumlah = count(DB::getQueryLog());
        DB::disableQueryLog();

        $this->assertLessThanOrEqual(25, $jumlah, "Dashboard menjalankan {$jumlah} query (ambang 25).");
    }

    public function test_badge_jumlah_verifikasi_tampil_di_navigasi(): void
    {
        $pemilik = User::factory()->create();
        $rental = Rental::factory()->for($pemilik)->create(['slug' => 'badge-verifikasi']);
        $unit = Unit::factory()->for($rental)->create();
        Pemesanan::factory()->for($unit)->count(2)->create([
            'rental_id' => $rental->id,
            'status' => StatusPemesanan::MenungguVerifikasi,
        ]);

        $this->actingAs($pemilik)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('aria-label="Verifikasi, 2 menunggu"', false);
    }

    public function test_input_dengan_error_ditandai_aria_invalid(): void
    {
        User::factory()->create(['email' => 'pemilik-uji@rentra.test', 'password' => bcrypt('rahasia-benaran-123')]);

        $this->from('/login')->post('/login', [
            'email' => 'pemilik-uji@rentra.test',
            'password' => 'salah-total',
        ]);

        $this->get('/login')->assertOk()->assertSee('aria-invalid="true"', false);
    }
}
