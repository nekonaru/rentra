<?php

namespace Tests\Feature;

use App\Models\Pengumuman;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

class V3KeandalanTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_bisa_melihat_kesehatan_sistem(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->get(route('admin.kesehatan'))
            ->assertOk()
            ->assertSee('Job tertunda')
            ->assertSee('rentra:backup');
    }

    public function test_pemilik_tidak_bisa_melihat_kesehatan_sistem(): void
    {
        $pemilik = User::factory()->create();

        $this->actingAs($pemilik)->get(route('admin.kesehatan'))->assertForbidden();
    }

    public function test_pengumuman_terjadwal_belum_tampil_sebelum_waktunya(): void
    {
        Pengumuman::create([
            'judul' => 'Promo berikutnya',
            'isi' => 'Segera hadir',
            'ditampilkan_dari' => now()->addDay(),
        ]);

        $this->assertSame(0, Pengumuman::aktif()->count());

        Pengumuman::query()->update(['ditampilkan_dari' => now()->subDay()]);

        $this->assertSame(1, Pengumuman::aktif()->count());
    }

    public function test_waktu_terakhir_aktif_tercatat_saat_login(): void
    {
        $pemilik = User::factory()->create(['terakhir_aktif_at' => null]);

        $this->post(route('login'), [
            'email' => $pemilik->email,
            'password' => 'password',
        ]);

        $this->assertNotNull($pemilik->fresh()->terakhir_aktif_at);
    }

    public function test_perintah_backup_terdaftar(): void
    {
        $this->assertArrayHasKey('rentra:backup', Artisan::all());
    }
}
