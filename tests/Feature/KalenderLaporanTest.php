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

class KalenderLaporanTest extends TestCase
{
    use RefreshDatabase;

    public function test_pemilik_bisa_melihat_kalender(): void
    {
        $pemilik = User::factory()->create();
        $rental = Rental::factory()->for($pemilik)->create(['slug' => 'kamera-kita']);
        $unit = Unit::factory()->for($rental)->create();
        AturanTarif::factory()->for($unit)->create();
        Pemesanan::factory()->for($unit)->terkonfirmasi()->create(['rental_id' => $rental->id]);

        $this->actingAs($pemilik)->get(route('kalender.index'))->assertOk()->assertSee('Kalender');
    }

    public function test_kalender_tidak_menampilkan_pemesanan_rental_lain(): void
    {
        $pemilikA = User::factory()->create();
        $rentalA = Rental::factory()->for($pemilikA)->create(['slug' => 'rental-a']);
        $unitA = Unit::factory()->for($rentalA)->create();
        AturanTarif::factory()->for($unitA)->create();

        $pemilikB = User::factory()->create();
        $rentalB = Rental::factory()->for($pemilikB)->create(['slug' => 'rental-b']);
        $unitB = Unit::factory()->for($rentalB)->create();
        AturanTarif::factory()->for($unitB)->create();
        Pemesanan::factory()->for($unitB)->terkonfirmasi()->create(['rental_id' => $rentalB->id, 'nama_penyewa' => 'Penyewa Rahasia']);

        $this->actingAs($pemilikA)->get(route('kalender.index'))->assertOk()->assertDontSee('Penyewa Rahasia');
    }

    public function test_pemilik_bisa_melihat_halaman_laporan(): void
    {
        $pemilik = User::factory()->create();
        $rental = Rental::factory()->for($pemilik)->create(['slug' => 'kamera-kita']);
        $unit = Unit::factory()->for($rental)->create();
        AturanTarif::factory()->for($unit)->create();
        Pemesanan::factory()->for($unit)->create([
            'rental_id' => $rental->id,
            'status' => StatusPemesanan::Selesai,
            'mulai' => now()->subDays(5),
            'selesai' => now()->subDays(3),
        ]);

        $this->actingAs($pemilik)->get(route('laporan.index'))->assertOk()->assertSee('Laporan');
    }

    public function test_laporan_filter_periode_menghitung_omzet_rentang(): void
    {
        $pemilik = User::factory()->create();
        $rental = Rental::factory()->for($pemilik)->create(['slug' => 'kamera-periode']);
        $unit = Unit::factory()->for($rental)->create();

        Pemesanan::factory()->for($unit)->create([
            'rental_id' => $rental->id,
            'status' => StatusPemesanan::Selesai,
            'mulai' => now()->subDays(31),
            'selesai' => now()->subDays(30),
            'total' => 1500000,
        ]);
        Pemesanan::factory()->for($unit)->create([
            'rental_id' => $rental->id,
            'status' => StatusPemesanan::Selesai,
            'mulai' => now()->subDays(3),
            'selesai' => now()->subDays(2),
            'total' => 2000000,
        ]);

        $response = $this->actingAs($pemilik)->get(route('laporan.index', [
            'dari' => now()->subDays(40)->format('Y-m-d'),
            'sampai' => now()->subDays(20)->format('Y-m-d'),
        ]))->assertOk()->assertSee('Omzet periode')->assertSee('1.500.000');

        $this->assertTrue($response->viewData('filterAktif'));
        $this->assertSame(1500000.0, $response->viewData('statistik')['omzetPeriode']);
    }

    public function test_laporan_rentang_lebih_dari_24_bulan_ditolak(): void
    {
        $pemilik = User::factory()->create();
        Rental::factory()->for($pemilik)->create(['slug' => 'kamera-rentang']);

        $this->actingAs($pemilik)->get(route('laporan.index', [
            'dari' => '2020-01-01',
            'sampai' => '2026-01-01',
        ]))->assertSessionHasErrors('sampai');
    }

    public function test_ekspor_csv_menghormati_filter_periode(): void
    {
        $pemilik = User::factory()->create();
        $rental = Rental::factory()->for($pemilik)->create(['slug' => 'kamera-ekspor']);
        $unit = Unit::factory()->for($rental)->create();

        $dalam = Pemesanan::factory()->for($unit)->create([
            'rental_id' => $rental->id,
            'mulai' => now()->subDays(10),
            'selesai' => now()->subDays(9),
        ]);
        $luar = Pemesanan::factory()->for($unit)->create([
            'rental_id' => $rental->id,
            'mulai' => now()->subDays(90),
            'selesai' => now()->subDays(89),
        ]);

        $response = $this->actingAs($pemilik)->get(route('pemesanan.ekspor', [
            'dari' => now()->subDays(20)->format('Y-m-d'),
            'sampai' => now()->format('Y-m-d'),
        ]))->assertOk();

        $csv = $response->streamedContent();
        $this->assertStringContainsString($dalam->kode, $csv);
        $this->assertStringNotContainsString($luar->kode, $csv);
    }
}
