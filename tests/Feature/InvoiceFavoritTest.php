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

class InvoiceFavoritTest extends TestCase
{
    use RefreshDatabase;

    private function buatPemesanan(?User $pemilik = null, string $slug = 'kamera-kita'): Pemesanan
    {
        $pemilik ??= User::factory()->create();
        $rental = Rental::factory()->for($pemilik)->create(['slug' => $slug]);
        $unit = Unit::factory()->for($rental)->create();
        AturanTarif::factory()->for($unit)->create();

        return Pemesanan::factory()->for($unit)->create([
            'rental_id' => $rental->id,
            'status' => StatusPemesanan::MenungguVerifikasi,
        ]);
    }

    public function test_invoice_terbit_saat_dp_diterima(): void
    {
        $pemilik = User::factory()->create();
        $pemesanan = $this->buatPemesanan($pemilik);

        $this->actingAs($pemilik)->post(route('verifikasi.terima', $pemesanan))->assertSessionHas('status');

        $pemesanan->refresh();
        $this->assertNotNull($pemesanan->nomor_invoice);
        $this->assertStringStartsWith('INV/'.now()->format('Y').'/', $pemesanan->nomor_invoice);

        $this->actingAs($pemilik)->get(route('invoice.tampil', $pemesanan))
            ->assertOk()
            ->assertSee($pemesanan->nomor_invoice);
    }

    public function test_nomor_invoice_berurutan(): void
    {
        $pertama = $this->buatPemesanan(User::factory()->create(), 'kamera-satu');
        $kedua = $this->buatPemesanan(User::factory()->create(), 'kamera-dua');

        $this->actingAs($pertama->rental->user)->post(route('verifikasi.terima', $pertama));
        $this->actingAs($kedua->rental->user)->post(route('verifikasi.terima', $kedua));

        $nomor1 = (int) substr($pertama->fresh()->nomor_invoice, -4);
        $nomor2 = (int) substr($kedua->fresh()->nomor_invoice, -4);
        $this->assertSame($nomor1 + 1, $nomor2);
    }

    public function test_favorit_tersinkron_ke_akun(): void
    {
        $pemilik = User::factory()->create();
        $rental = Rental::factory()->for($pemilik)->create(['slug' => 'kamera-kita']);
        $unit = Unit::factory()->for($rental)->create();
        AturanTarif::factory()->for($unit)->create();

        $this->actingAs($pemilik)->postJson(route('favorit.simpan'), [
            'unit_id' => $unit->id,
            'aktif' => true,
        ])->assertOk();

        $this->actingAs($pemilik)->getJson(route('favorit.daftar'))
            ->assertOk()
            ->assertJsonFragment(['ids' => [$unit->id]]);

        $this->actingAs($pemilik)->postJson(route('favorit.sinkron'), [
            'ids' => [$unit->id],
        ])->assertOk();

        $this->assertDatabaseHas('favorit', ['user_id' => $pemilik->id, 'unit_id' => $unit->id]);
    }
}
