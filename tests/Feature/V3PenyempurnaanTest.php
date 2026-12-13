<?php

namespace Tests\Feature;

use App\Models\AturanTarif;
use App\Models\Rental;
use App\Models\Unit;
use App\Models\User;
use App\Services\PengelolaUnit;
use App\Support\NomorWa;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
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
}
