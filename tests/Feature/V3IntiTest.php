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

class V3IntiTest extends TestCase
{
    use RefreshDatabase;

    private function buat(?User $pemilik = null): Pemesanan
    {
        $pemilik ??= User::factory()->create();
        $rental = Rental::factory()->for($pemilik)->create(['slug' => 'kamera-'.fake()->unique()->numberBetween(1, 99999), 'durasi_tahan_menit' => 60, 'batas_verifikasi_jam' => 24]);
        $unit = Unit::factory()->for($rental)->create();
        AturanTarif::factory()->for($unit)->create();

        return Pemesanan::factory()->for($unit)->create([
            'rental_id' => $rental->id,
            'status' => StatusPemesanan::Ditahan,
            'tahan_sampai' => now()->addMinutes(10),
            // Tanggal jauh dan deterministik supaya test blok/reschedule tidak flaky terhadap tanggal acak factory.
            'mulai' => now()->addDays(90)->setTime(9, 0),
            'selesai' => now()->addDays(92)->setTime(9, 0),
        ]);
    }

    public function test_reschedule_menolak_jadwal_bentrok(): void
    {
        $p = $this->buat();
        $unit = $p->unit;
        $rental = $p->rental;

        Pemesanan::factory()->for($unit)->create([
            'rental_id' => $rental->id,
            'status' => StatusPemesanan::Terkonfirmasi,
            'mulai' => now()->addDays(5)->setTime(10, 0),
            'selesai' => now()->addDays(5)->setTime(14, 0),
        ]);

        $this->actingAs($rental->user)->patch(route('pemesanan.reschedule', $p), [
            'mulai' => now()->addDays(5)->setTime(11, 0)->format('Y-m-d H:i:s'),
            'selesai' => now()->addDays(5)->setTime(13, 0)->format('Y-m-d H:i:s'),
        ])->assertSessionHasErrors('mulai');
    }

    public function test_reschedule_berhasil_dan_tercatat(): void
    {
        $p = $this->buat();
        $mulai = now()->addDays(7)->setTime(9, 0)->format('Y-m-d H:i:s');
        $selesai = now()->addDays(7)->setTime(17, 0)->format('Y-m-d H:i:s');

        $this->actingAs($p->rental->user)->patch(route('pemesanan.reschedule', $p), [
            'mulai' => $mulai,
            'selesai' => $selesai,
        ])->assertSessionHas('status');

        $p->refresh();
        $this->assertSame($mulai, $p->mulai->format('Y-m-d H:i:s'));
        $this->assertTrue($p->riwayatStatus()->where('keterangan', 'like', 'Reschedule%')->exists());
    }

    public function test_perpanjang_hold(): void
    {
        $p = $this->buat();
        $this->actingAs($p->rental->user)->post(route('pemesanan.perpanjang-hold', $p))->assertSessionHas('status');

        $p->refresh();
        $this->assertSame(1, $p->perpanjangan_hold);
        $this->assertTrue($p->tahan_sampai->gt(now()->addMinutes(50)));
    }

    public function test_verifikasi_per_bukti(): void
    {
        $p = $this->buat();
        $bukti = $p->buktiDp()->create(['jalur' => 'bukti/x.png', 'nominal' => 100000]);

        $this->actingAs($p->rental->user)->post(route('verifikasi.bukti', $bukti), [
            'status' => 'diterima',
        ])->assertSessionHas('status');

        $this->assertSame('diterima', $bukti->fresh()->status);
    }

    public function test_verifikasi_bukti_tenant_lain_ditolak(): void
    {
        $p = $this->buat();
        $bukti = $p->buktiDp()->create(['jalur' => 'bukti/x.png', 'nominal' => 100000]);
        $lain = $this->buat(User::factory()->create())->rental;

        $this->actingAs($lain->user)->post(route('verifikasi.bukti', $bukti), [
            'status' => 'diterima',
        ])->assertForbidden();

        $this->assertSame('menunggu', $bukti->fresh()->status);
    }

    public function test_blok_berulang(): void
    {
        $p = $this->buat();
        $rental = $p->rental;

        $this->actingAs($rental->user)->post(route('blok.simpan'), [
            'unit_id' => $p->unit_id,
            'mulai' => now()->addDay()->setTime(9, 0)->format('Y-m-d H:i:s'),
            'selesai' => now()->addDay()->setTime(12, 0)->format('Y-m-d H:i:s'),
            'pengulangan' => 'mingguan',
            'sampai_tanggal' => now()->addWeeks(3)->format('Y-m-d'),
        ])->assertSessionHas('status');

        $this->assertGreaterThanOrEqual(3, $p->unit->blok()->count());
    }
}
