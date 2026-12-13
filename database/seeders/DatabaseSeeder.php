<?php

namespace Database\Seeders;

use App\Enums\StatusPemesanan;
use App\Models\AturanTarif;
use App\Models\Pemesanan;
use App\Models\Rental;
use App\Models\Unit;
use App\Models\User;
use App\Services\PembersihGambar;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        User::updateOrCreate(
            ['email' => 'admin@rentra.test'],
            ['name' => 'Admin Rentra', 'role' => 'admin', 'password' => Hash::make((string) env('ADMIN_SEED_PASSWORD', 'password'))],
        );

        $user = User::updateOrCreate(
            ['email' => 'demo@rentra.test'],
            ['name' => 'Demo Pemilik', 'role' => 'pemilik', 'password' => Hash::make((string) env('DEMO_PASSWORD', 'password'))],
        );

        $rental = Rental::updateOrCreate(
            ['slug' => 'demo-kamera'],
            [
                'user_id' => $user->id,
                'nama' => 'Demo Kamera Rental',
                'no_wa' => '6281234567890',
                'info_rekening' => 'BCA 1234567890 a.n. Demo Rentra',
                'durasi_tahan_menit' => 60,
                'persen_dp' => 50,
            ],
        );

        $unit = [
            ['nama' => 'Sony A7 III Kit 28-70mm', 'kategori' => 'Kamera', 'tarif_per_hari' => 350000, 'tarif_per_jam' => 50000],
            ['nama' => 'Lensa Sony 35mm f/1.8', 'kategori' => 'Lensa', 'tarif_per_hari' => 100000, 'tarif_per_jam' => 20000],
            ['nama' => 'DJI Mini 4 Pro', 'kategori' => 'Drone', 'tarif_per_hari' => 400000, 'tarif_per_jam' => 75000],
        ];

        foreach ($unit as $data) {
            $model = Unit::updateOrCreate(
                ['rental_id' => $rental->id, 'nama' => $data['nama']],
                ['kategori' => $data['kategori'], 'aktif' => true],
            );

            AturanTarif::updateOrCreate(
                ['unit_id' => $model->id],
                [
                    'tarif_per_hari' => $data['tarif_per_hari'],
                    'tarif_per_jam' => $data['tarif_per_jam'],
                    'minimal_sewa_jam' => 3,
                    'toleransi_menit' => 15,
                ],
            );

            $jalurFoto = $this->buatFotoDemo($data['nama'], $data['kategori']);
            if ($jalurFoto !== null) {
                $model->update(['jalur_foto' => $jalurFoto]);
            }
        }

        $kamera = $rental->unit()->where('nama', 'Sony A7 III Kit 28-70mm')->firstOrFail();

        Pemesanan::updateOrCreate(
            ['kode' => 'DEMO000001'],
            [
                'unit_id' => $kamera->id,
                'rental_id' => $rental->id,
                'nama_penyewa' => 'Budi Santoso',
                'wa' => '6281111111111',
                'mulai' => now()->addDays(2)->setTime(9, 0),
                'selesai' => now()->addDays(4)->setTime(9, 0),
                'total' => 700000,
                'dp_nominal' => 350000,
                'status' => StatusPemesanan::Terkonfirmasi,
                'tahan_sampai' => null,
            ],
        );

        $lensa = $rental->unit()->where('nama', 'Lensa Sony 35mm f/1.8')->firstOrFail();

        Pemesanan::updateOrCreate(
            ['kode' => 'DEMO000002'],
            [
                'unit_id' => $lensa->id,
                'rental_id' => $rental->id,
                'nama_penyewa' => 'Siti Aminah',
                'wa' => '6282222222222',
                'mulai' => now()->subDays(2)->setTime(9, 0),
                'selesai' => now()->subDay()->setTime(9, 0),
                'total' => 100000,
                'dp_nominal' => 50000,
                'status' => StatusPemesanan::Terlambat,
                'tahan_sampai' => null,
            ],
        );
    }

    /**
     * Buat foto demo sederhana dengan GD: gradasi warna per kategori,
     * lingkaran lensa di tengah, dan nama unit. Mengembalikan jalur relatif
     * pada disk public, atau null bila GD tidak tersedia.
     */
    private function buatFotoDemo(string $nama, string $kategori): ?string
    {
        if (! function_exists('imagecreatetruecolor')) {
            return null;
        }

        $palet = match ($kategori) {
            'Lensa' => [[146, 64, 14], [217, 119, 6]],
            'Drone' => [[30, 41, 59], [71, 85, 105]],
            default => [[15, 118, 110], [45, 212, 191]],
        };

        $lebar = 800;
        $tinggi = 500;
        $img = imagecreatetruecolor($lebar, $tinggi);
        if ($img === false) {
            return null;
        }

        for ($y = 0; $y < $tinggi; $y++) {
            $rasio = $y / $tinggi;
            $warna = imagecolorallocate($img,
                (int) round($palet[0][0] + ($palet[1][0] - $palet[0][0]) * $rasio),
                (int) round($palet[0][1] + ($palet[1][1] - $palet[0][1]) * $rasio),
                (int) round($palet[0][2] + ($palet[1][2] - $palet[0][2]) * $rasio),
            );
            imageline($img, 0, $y, $lebar, $y, $warna);
        }

        $putih = imagecolorallocate($img, 255, 255, 255);
        $redup = imagecolorallocatealpha($img, 255, 255, 255, 60);
        imagefilledellipse($img, (int) ($lebar / 2), (int) ($tinggi / 2) - 30, 220, 220, $putih);
        imagefilledellipse($img, (int) ($lebar / 2), (int) ($tinggi / 2) - 30, 150, 150, imagecolorallocate($img, $palet[0][0], $palet[0][1], $palet[0][2]));
        imagefilledellipse($img, (int) ($lebar / 2), (int) ($tinggi / 2) - 30, 60, 60, $redup);

        $teksNama = Str::upper($nama);
        $lebarTeks = imagefontwidth(5) * strlen($teksNama);
        imagestring($img, 5, (int) (($lebar - $lebarTeks) / 2), (int) ($tinggi / 2) + 110, $teksNama, $putih);
        $teksKategori = Str::upper($kategori);
        $lebarKat = imagefontwidth(4) * strlen($teksKategori);
        imagestring($img, 4, (int) (($lebar - $lebarKat) / 2), (int) ($tinggi / 2) + 145, $teksKategori, $putih);

        ob_start();
        imagepng($img, null, 6);
        $bytes = (string) ob_get_clean();
        imagedestroy($img);

        $jalur = 'unit/demo-'.Str::slug($nama).'.png';
        Storage::disk('public')->put($jalur, $bytes);

        $tmp = tempnam(sys_get_temp_dir(), 'demo-foto-');
        if ($tmp !== false) {
            file_put_contents($tmp, $bytes);
            try {
                $thumb = app(PembersihGambar::class)->bersihkan($tmp, 'image/png', 400);
                Storage::disk('public')->put('unit/thumb-'.basename($jalur), $thumb);
            } catch (\InvalidArgumentException) {
                // Thumbnail opsional; tampilan memakai foto asli.
            } finally {
                @unlink($tmp);
            }
        }

        return $jalur;
    }
}
