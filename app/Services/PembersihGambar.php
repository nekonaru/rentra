<?php

namespace App\Services;

use InvalidArgumentException;

/**
 * Re-encode gambar dari upload supaya EXIF/metadata (mis. lokasi GPS)
 * dan payload yang disisipkan hilang. Menolak file yang bukan gambar asli
 * atau yang dimensinya tidak wajar.
 */
class PembersihGambar
{
    /** Lebar/tinggi maksimum gambar (piksel). */
    private const BATAS_DIMENSI = 4000;

    /**
     * Bersihkan gambar dan kembalikan konten file baru (bytes).
     *
     * @throws InvalidArgumentException
     */
    /**
     * Format keluaran: JPEG dikonversi ke WebP bila diminta (hemat ~50%),
     * format lain dipertahankan apa adanya.
     */
    public static function formatKeluar(string $mime, bool $keWebp = false): string
    {
        return $keWebp && $mime === 'image/jpeg' ? 'image/webp' : $mime;
    }

    public static function ekstensiKeluar(string $mime, bool $keWebp = false): string
    {
        return match (self::formatKeluar($mime, $keWebp)) {
            'image/webp' => 'webp',
            'image/png' => 'png',
            default => 'jpg',
        };
    }

    public function bersihkan(string $pathAsli, string $mime, ?int $maksLebar = null, bool $keWebp = false): string
    {
        $info = @getimagesize($pathAsli);
        if ($info === false || ! isset($info[0], $info[1], $info['mime'])) {
            throw new InvalidArgumentException('File bukan gambar asli.');
        }
        if ($info[0] > self::BATAS_DIMENSI || $info[1] > self::BATAS_DIMENSI) {
            throw new InvalidArgumentException('Dimensi gambar terlalu besar.');
        }

        $image = match ($mime) {
            'image/jpeg' => @imagecreatefromjpeg($pathAsli),
            'image/png' => @imagecreatefrompng($pathAsli),
            'image/webp' => @imagecreatefromwebp($pathAsli),
            default => false,
        };

        if ($image === false) {
            throw new InvalidArgumentException('Gambar rusak atau tidak bisa dibaca.');
        }

        if ($maksLebar !== null && $info[0] > $maksLebar) {
            $tinggiBaru = max(1, (int) round($info[1] * ($maksLebar / $info[0])));
            $kecil = @imagescale($image, $maksLebar, $tinggiBaru);
            if ($kecil !== false) {
                imagedestroy($image);
                $image = $kecil;
            }
        }

        if ($mime === 'image/png') {
            imagealphablending($image, false);
            imagesavealpha($image, true);
        }

        $formatKeluar = self::formatKeluar($mime, $keWebp);

        ob_start();
        if ($formatKeluar === 'image/webp') {
            imagewebp($image, null, $mime === 'image/jpeg' ? 80 : 90);
        } elseif ($formatKeluar === 'image/jpeg') {
            imagejpeg($image, null, 90);
        } else {
            imagepng($image, null, 9);
        }
        $bersih = (string) ob_get_clean();
        imagedestroy($image);

        return $bersih;
    }
}
