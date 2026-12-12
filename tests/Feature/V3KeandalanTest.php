<?php

namespace Tests\Feature;

use App\Models\Pengumuman;
use App\Models\Rental;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;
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

    public function test_admin_index_tampil_saat_pemilik_pernah_aktif(): void
    {
        $admin = User::factory()->admin()->create();
        $pemilik = User::factory()->create(['terakhir_aktif_at' => now()->subHours(3)]);
        $rental = Rental::factory()->for($pemilik)->create(['nama' => 'Rental Aktif Uji']);

        $this->actingAs($admin)->get(route('admin.index'))
            ->assertOk()
            ->assertSee('Rental Aktif Uji');
    }

    public function test_backup_membuat_zip_dengan_jalur_relatif(): void
    {
        Storage::fake('local');
        Process::fake();
        Storage::disk('local')->put('bukti/DEMO000001/bukti.png', 'satu');
        Storage::disk('local')->put('bukti/DEMO000002/bukti.png', 'dua');

        $this->assertSame(0, Artisan::call('rentra:backup'));

        $zipTerakhir = collect(Storage::disk('local')->files('backups'))
            ->first(fn ($f) => str_ends_with($f, '-bukti.zip'));
        $this->assertNotNull($zipTerakhir);

        $zip = new \ZipArchive;
        $zip->open(Storage::disk('local')->path($zipTerakhir));
        $nama = [];
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $nama[] = $zip->getNameIndex($i);
        }
        $zip->close();

        $this->assertContains('bukti/DEMO000001/bukti.png', $nama);
        $this->assertContains('bukti/DEMO000002/bukti.png', $nama);
    }

    public function test_backup_tetap_membuat_zip_saat_bukti_kosong(): void
    {
        Storage::fake('local');
        Process::fake();

        $this->assertSame(0, Artisan::call('rentra:backup'));

        $zipTerakhir = collect(Storage::disk('local')->files('backups'))
            ->first(fn ($f) => str_ends_with($f, '-bukti.zip'));
        $this->assertNotNull($zipTerakhir);
        $this->assertTrue(Storage::disk('local')->exists($zipTerakhir));
    }
}
