<?php

namespace Tests\Feature;

use App\Enums\StatusPemesanan;
use App\Models\AturanTarif;
use App\Models\Pemesanan;
use App\Models\Rental;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HalamanPublikTest extends TestCase
{
    use RefreshDatabase;

    public function test_halaman_unit_publik_tampil_dan_unit_nonaktif_disembunyikan(): void
    {
        $rental = Rental::factory()->for(User::factory())->create(['slug' => 'kamera-kita']);
        $unit = Unit::factory()->for($rental)->create(['nama' => 'Sony A7 III']);
        AturanTarif::factory()->for($unit)->create();
        Unit::factory()->for($rental)->create(['nama' => 'Canon Lama', 'aktif' => false]);

        $this->get('/kamera-kita')
            ->assertOk()
            ->assertSee('Sony A7 III')
            ->assertDontSee('Canon Lama');

        $this->get("/kamera-kita/{$unit->id}")
            ->assertOk()
            ->assertSee('Sony A7 III')
            ->assertSee(': tersedia')
            ->assertSee('autocomplete="tel"', false)
            ->assertSee('autocomplete="name"', false);
    }

    public function test_halaman_publik_mengirim_meta_open_graph(): void
    {
        $rental = Rental::factory()->for(User::factory())->create(['slug' => 'kamera-og', 'nama' => 'Kamera OG']);
        $unit = Unit::factory()->for($rental)->create(['nama' => 'Sony OG', 'jalur_foto' => 'unit/og.jpg']);
        AturanTarif::factory()->for($unit)->create();

        $this->get("/kamera-og/{$unit->id}")
            ->assertOk()
            ->assertSee('property="og:title"', false)
            ->assertSee('Sony OG - Kamera OG')
            ->assertSee('property="og:image"', false)
            ->assertSee('unit/og.jpg');
    }

    public function test_halaman_unit_menampilkan_unit_lain_satu_rental(): void
    {
        $rental = Rental::factory()->for(User::factory())->create(['slug' => 'kamera-lain']);
        $unitA = Unit::factory()->for($rental)->create(['nama' => 'Sony Utama']);
        $unitB = Unit::factory()->for($rental)->create(['nama' => 'Lensa Cadangan']);
        AturanTarif::factory()->for($unitA)->create();
        AturanTarif::factory()->for($unitB)->create();

        $this->get("/kamera-lain/{$unitA->id}")
            ->assertOk()
            ->assertSee('Unit lain di rental ini')
            ->assertSee('Lensa Cadangan')
            ->assertSee('/kamera-lain/'.$unitB->id, false);
    }

    public function test_tombol_pesan_navigasi_mengarah_ke_form_di_halaman_unit(): void
    {
        $rental = Rental::factory()->for(User::factory())->create(['slug' => 'kamera-nav']);
        $unit = Unit::factory()->for($rental)->create(['nama' => 'Sony Nav']);
        AturanTarif::factory()->for($unit)->create();

        $this->get("/kamera-nav/{$unit->id}")
            ->assertOk()
            ->assertSee('href="#form-pemesanan"', false);

        $this->get('/kamera-nav')
            ->assertOk()
            ->assertSee('Pilih unit dulu untuk booking');
    }

    public function test_layout_memuat_skrip_init_tema(): void
    {
        $this->get('/')->assertOk()->assertSee('tema-init.js', false);
        $this->get('/login')->assertOk()->assertSee('tema-init.js', false);
    }

    public function test_beranda_menawarkan_tautan_demo(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('Lihat demo toko kamera')
            ->assertSee('/demo-kamera', false);
    }

    public function test_meta_description_halaman_unit_spesifik(): void
    {
        $rental = Rental::factory()->for(User::factory())->create(['slug' => 'meta-unit', 'nama' => 'Rental Meta']);
        $unit = Unit::factory()->for($rental)->create(['nama' => 'Sony Meta']);
        AturanTarif::factory()->for($unit)->create(['tarif_per_hari' => 250000]);

        $this->get("/meta-unit/{$unit->id}")
            ->assertOk()
            ->assertSee('Sewa Sony Meta di Rental Meta', false)
            ->assertSee('tarif mulai Rp 250.000 per hari', false);
    }

    public function test_halaman_unit_nonaktif_mengembalikan_404(): void
    {
        $rental = Rental::factory()->for(User::factory())->create(['slug' => 'kamera-kita']);
        $unit = Unit::factory()->for($rental)->create(['aktif' => false]);

        $this->get("/kamera-kita/{$unit->id}")->assertNotFound();
    }

    public function test_unit_dari_rental_lain_mengembalikan_404(): void
    {
        $rentalA = Rental::factory()->for(User::factory())->create(['slug' => 'rental-a']);
        $rentalB = Rental::factory()->for(User::factory())->create(['slug' => 'rental-b']);
        $unitB = Unit::factory()->for($rentalB)->create();

        $this->get("/rental-a/{$unitB->id}")->assertNotFound();
    }

    public function test_pratinjau_harga_mengembalikan_total_dari_server(): void
    {
        $rental = Rental::factory()->for(User::factory())->create(['slug' => 'kamera-kita', 'persen_dp' => 50]);
        $unit = Unit::factory()->for($rental)->create();
        AturanTarif::factory()->for($unit)->create([
            'tarif_per_hari' => 350000,
            'tarif_per_jam' => 50000,
            'minimal_sewa_jam' => 3,
            'toleransi_menit' => 15,
        ]);

        $mulai = now()->addDay()->setTime(9, 0);
        $selesai = now()->addDays(3)->setTime(9, 0);

        $response = $this->postJson('/kamera-kita/'.$unit->id.'/pratinjau-harga', [
            'mulai' => $mulai->format('Y-m-d H:i:s'),
            'selesai' => $selesai->format('Y-m-d H:i:s'),
        ]);

        $response->assertOk()->assertJsonStructure(['hari', 'sisa_jam', 'jam_part', 'total', 'dp_nominal', 'tersedia']);
        $this->assertSame(700_000.0, (float) $response->json('total'));
        $this->assertTrue($response->json('tersedia'));
    }

    public function test_pratinjau_harga_menolak_rentang_tidak_valid(): void
    {
        $rental = Rental::factory()->for(User::factory())->create(['slug' => 'kamera-kita']);
        $unit = Unit::factory()->for($rental)->create();
        AturanTarif::factory()->for($unit)->create();

        $this->postJson('/kamera-kita/'.$unit->id.'/pratinjau-harga', [
            'mulai' => now()->addDay()->format('Y-m-d H:i:s'),
            'selesai' => now()->addDay()->subHour()->format('Y-m-d H:i:s'),
        ])->assertStatus(422);
    }

    public function test_ketersediaan_mengabaikan_hold_yang_sudah_kedaluwarsa(): void
    {
        $rental = Rental::factory()->for(User::factory())->create(['slug' => 'kamera-kita']);
        $unit = Unit::factory()->for($rental)->create();
        AturanTarif::factory()->for($unit)->create();

        Pemesanan::factory()->for($unit)->create([
            'rental_id' => $rental->id,
            'status' => StatusPemesanan::Ditahan,
            'tahan_sampai' => now()->subMinute(),
            'mulai' => now()->addDay()->setTime(9, 0),
            'selesai' => now()->addDay()->setTime(21, 0),
        ]);

        $response = $this->postJson('/kamera-kita/'.$unit->id.'/pratinjau-harga', [
            'mulai' => now()->addDay()->setTime(9, 0)->format('Y-m-d H:i:s'),
            'selesai' => now()->addDay()->setTime(21, 0)->format('Y-m-d H:i:s'),
        ]);

        $this->assertTrue($response->json('tersedia'));
    }

    public function test_ketersediaan_mendeteksi_bentrok_dengan_pemesanan_terkonfirmasi(): void
    {
        $rental = Rental::factory()->for(User::factory())->create(['slug' => 'kamera-kita']);
        $unit = Unit::factory()->for($rental)->create();
        AturanTarif::factory()->for($unit)->create();

        Pemesanan::factory()->for($unit)->terkonfirmasi()->create([
            'rental_id' => $rental->id,
            'mulai' => now()->addDay()->setTime(9, 0),
            'selesai' => now()->addDay()->setTime(21, 0),
        ]);

        $response = $this->postJson('/kamera-kita/'.$unit->id.'/pratinjau-harga', [
            'mulai' => now()->addDay()->setTime(12, 0)->format('Y-m-d H:i:s'),
            'selesai' => now()->addDay()->setTime(15, 0)->format('Y-m-d H:i:s'),
        ]);

        $this->assertFalse($response->json('tersedia'));
    }
}
