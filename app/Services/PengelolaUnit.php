<?php

namespace App\Services;

use App\Models\AturanTarif;
use App\Models\FotoUnit;
use App\Models\Unit;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class PengelolaUnit
{
    public function __construct(private readonly PembersihGambar $pembersihGambar) {}

    /**
     * @param  array<string, mixed>  $data  Field unit yang sudah tervalidasi beserta kunci tarif_*.
     * @param  array<int, UploadedFile>  $fotoTambahan
     */
    public function buat(int $rentalId, array $data, ?UploadedFile $foto = null, array $fotoTambahan = []): Unit
    {
        return DB::transaction(function () use ($rentalId, $data, $foto, $fotoTambahan) {
            $unit = Unit::create([
                'rental_id' => $rentalId,
                'nama' => $data['nama'],
                'kategori' => $data['kategori'] ?? null,
                'spesifikasi' => $data['spesifikasi'] ?? null,
                'merek' => $data['merek'] ?? null,
                'tahun' => $data['tahun'] ?? null,
                'kode_internal' => $data['kode_internal'] ?? null,
                'aktif' => $data['aktif'] ?? true,
                'jalur_foto' => $foto !== null ? $this->simpanFotoBersih($foto) : null,
            ]);

            $this->simpanAturanTarif($unit, $data);
            $this->simpanGaleri($unit, $fotoTambahan);

            return $unit;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  array<int, UploadedFile>  $fotoTambahan
     */
    public function perbarui(Unit $unit, array $data, ?UploadedFile $foto = null, array $fotoTambahan = []): Unit
    {
        // Bersihkan foto baru lebih dulu: bila gagal, foto lama tidak ikut hilang.
        $jalurBaru = $foto !== null ? $this->simpanFotoBersih($foto) : null;

        return DB::transaction(function () use ($unit, $data, $fotoTambahan, $jalurBaru) {
            if (! empty($data['hapus_foto']) && $unit->jalur_foto !== null) {
                $this->hapusBerkasFoto($unit->jalur_foto);
                $unit->jalur_foto = null;
            }

            if ($jalurBaru !== null) {
                if ($unit->jalur_foto !== null) {
                    $this->hapusBerkasFoto($unit->jalur_foto);
                }
                $unit->jalur_foto = $jalurBaru;
            }

            $unit->fill([
                'nama' => $data['nama'],
                'kategori' => $data['kategori'] ?? null,
                'spesifikasi' => $data['spesifikasi'] ?? null,
                'merek' => $data['merek'] ?? null,
                'tahun' => $data['tahun'] ?? null,
                'kode_internal' => $data['kode_internal'] ?? null,
                'aktif' => $data['aktif'] ?? false,
            ])->save();

            $this->simpanAturanTarif($unit, $data);
            $this->simpanGaleri($unit, $fotoTambahan);

            return $unit;
        });
    }

    /**
     * @param  array<int, UploadedFile>  $fotos
     */
    private function simpanGaleri(Unit $unit, array $fotos): void
    {
        if ($fotos === []) {
            return;
        }

        // Bersihkan semua foto dulu sebelum satu pun baris galeri dibuat.
        $jalurBersih = array_map(fn (UploadedFile $foto) => $this->simpanFotoBersih($foto), $fotos);

        $urutan = (int) ($unit->foto()->max('urutan') ?? -1) + 1;
        foreach ($jalurBersih as $jalur) {
            FotoUnit::create([
                'unit_id' => $unit->id,
                'jalur' => $jalur,
                'urutan' => $urutan++,
            ]);
        }
    }

    private function simpanFotoBersih(UploadedFile $foto): string
    {
        $mime = $foto->getMimeType();
        if (! in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true)) {
            throw ValidationException::withMessages([
                'foto' => 'Format gambar tidak didukung. Gunakan JPG, PNG, atau WebP.',
            ]);
        }

        try {
            $bersih = $this->pembersihGambar->bersihkan($foto->getRealPath(), $mime, 1600);
        } catch (\InvalidArgumentException $e) {
            throw ValidationException::withMessages([
                'foto' => 'Gambar tidak valid atau rusak. '.$e->getMessage(),
            ]);
        }

        $ekstensi = match ($mime) {
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
        };
        $nama = 'unit/'.uniqid('', true).'.'.$ekstensi;
        Storage::disk('public')->put($nama, $bersih);

        $this->buatThumbnail($nama, $bersih, $mime);

        return $nama;
    }

    private function buatThumbnail(string $nama, string $bersih, string $mime): void
    {
        $tmp = tempnam(sys_get_temp_dir(), 'thumb-');
        if ($tmp === false) {
            return;
        }
        file_put_contents($tmp, $bersih);

        try {
            $thumb = $this->pembersihGambar->bersihkan($tmp, $mime, 400);
            Storage::disk('public')->put('unit/thumb-'.basename($nama), $thumb);
        } catch (\InvalidArgumentException) {
            // Thumbnail bersifat opsional; tampilan memakai foto asli bila thumbnail gagal.
        } finally {
            @unlink($tmp);
        }
    }

    public function hapusBerkasFoto(?string $jalur): void
    {
        if ($jalur === null || $jalur === '') {
            return;
        }

        Storage::disk('public')->delete($jalur);

        if (str_starts_with($jalur, 'unit/')) {
            Storage::disk('public')->delete('unit/thumb-'.basename($jalur));
        }
    }

    public function hapusBerkasUnit(Unit $unit): void
    {
        $this->hapusBerkasFoto($unit->jalur_foto);

        foreach ($unit->foto()->get(['jalur']) as $foto) {
            $this->hapusBerkasFoto($foto->jalur);
        }
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function simpanAturanTarif(Unit $unit, array $data): void
    {
        AturanTarif::updateOrCreate(
            ['unit_id' => $unit->id],
            [
                'tarif_per_hari' => $data['tarif_per_hari'],
                'tarif_per_jam' => $data['tarif_per_jam'],
                'tarif_weekend' => $data['tarif_weekend'] ?? null,
                'minimal_sewa_jam' => $data['minimal_sewa_jam'],
                'toleransi_menit' => $data['toleransi_menit'],
            ],
        );
    }
}
