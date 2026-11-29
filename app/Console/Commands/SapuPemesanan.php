<?php

namespace App\Console\Commands;

use App\Services\LayananPemesanan;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;

class SapuPemesanan extends Command
{
    /**
     * @var string
     */
    protected $signature = 'pemesanan:sapu';

    /**
     * @var string
     */
    protected $description = 'Kedaluwarsakan pemesanan yang hold-nya habis dan tandai yang terlambat';

    public function handle(LayananPemesanan $layananPemesanan): int
    {
        $diperbarui = $layananPemesanan->sapuKedaluwarsa();

        Cache::put('pemesanan:sapu:terakhir', now()->translatedFormat('d M Y H:i').' WIB', 1440);

        $this->info("pemesanan:sapu selesai. {$diperbarui} pemesanan diperbarui.");

        return self::SUCCESS;
    }
}
