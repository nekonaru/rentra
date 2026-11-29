<?php

namespace Tests\Feature;

use App\Models\AturanTarif;
use App\Models\Pemesanan;
use App\Models\Rental;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class V3LanjutanTest extends TestCase
{
    use RefreshDatabase;

    private function buat(?User $pemilik = null): Rental
    {
        $pemilik ??= User::factory()->create();
        $rental = Rental::factory()->for($pemilik)->create(['slug' => 'rental-'.fake()->unique()->numberBetween(1, 99999)]);
        $unit = Unit::factory()->for($rental)->create();
        AturanTarif::factory()->for($unit)->create(['tarif_per_hari' => 350000, 'tarif_per_jam' => 50000]);
        $unit2 = Unit::factory()->for($rental)->create();
        AturanTarif::factory()->for($unit2)->create(['tarif_per_hari' => 350000, 'tarif_per_jam' => 50000]);

        return $rental;
    }

    public function test_tarif_musim_mengubah_preview(): void
    {
        $rental = $this->buat();
        $unit = $rental->unit()->first();
        $mulai = now()->addDays(3)->setTime(9, 0);
        $selesai = now()->addDays(4)->setTime(9, 0);

        $rental->tarifMusim()->create([
            'nama' => 'Musim Ramai',
            'mulai' => $mulai->copy()->subDay(),
            'selesai' => $mulai->copy()->addDay(),
            'tarif_per_hari' => 500000,
        ]);

        $response = $this->postJson('/'.$rental->slug.'/'.$unit->id.'/pratinjau-harga', [
            'mulai' => $mulai->format('Y-m-d H:i:s'),
            'selesai' => $selesai->format('Y-m-d H:i:s'),
        ]);

        $response->assertOk();
        $this->assertSame(500000.0, (float) $response->json('total'));
    }

    public function test_tarif_massal(): void
    {
        $rental = $this->buat();
        $ids = $rental->unit()->pluck('id')->all();

        $this->actingAs($rental->user)->post(route('unit.simpan-tarif-massal'), [
            'ids' => $ids,
            'tarif_per_hari' => 600000,
            'tarif_per_jam' => 90000,
        ])->assertSessionHas('status');

        $this->assertSame(2, AturanTarif::where('tarif_per_hari', 600000)->count());
    }

    public function test_slot_jam_menampilkan_jam_terisi(): void
    {
        $rental = $this->buat();
        $unit = $rental->unit()->first();
        Pemesanan::factory()->for($unit)->terkonfirmasi()->create([
            'rental_id' => $rental->id,
            'mulai' => now()->addDay()->setTime(10, 0),
            'selesai' => now()->addDay()->setTime(13, 0),
        ]);

        $response = $this->getJson('/'.$rental->slug.'/'.$unit->id.'/slot-jam?tanggal='.now()->addDay()->format('Y-m-d'));

        $response->assertOk();
        $sibuk = $response->json('sibuk');
        $this->assertContains('10:00', $sibuk);
        $this->assertContains('11:00', $sibuk);
        $this->assertContains('12:00', $sibuk);
    }

    public function test_admin_log_tercatat(): void
    {
        $admin = User::factory()->admin()->create();
        $rental = $this->buat(User::factory()->create());

        $this->actingAs($admin)->post(route('admin.tenant.tangguhkan', $rental));

        $this->assertDatabaseHas('log_admin', ['admin_id' => $admin->id, 'aktivitas' => 'Menangguhkan tenant']);
        $this->actingAs($admin)->get(route('admin.log'))->assertOk()->assertSee('Menangguhkan tenant');
    }
}
