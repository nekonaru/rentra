<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;
use ZipArchive;

class RentraBackup extends Command
{
    protected $signature = 'rentra:backup';

    protected $description = 'Backup database dan bukti DP ke storage/app/backups';

    public function handle(): int
    {
        $nama = 'rentra-'.now()->format('Ymd-His');
        Storage::disk('local')->makeDirectory('backups');

        $koneksi = config('database.connections.mysql');
        $sqlPath = Storage::disk('local')->path("backups/{$nama}.sql");
        $perintah = sprintf(
            '%s --single-transaction --host=%s --port=%s --user=%s %s > "%s"',
            escapeshellarg((string) ($koneksi['dump_path'] ?? 'mysqldump')),
            escapeshellarg((string) $koneksi['host']),
            escapeshellarg((string) $koneksi['port']),
            escapeshellarg((string) $koneksi['username']),
            escapeshellarg((string) $koneksi['database']),
            $sqlPath,
        );

        // Kata sandi lewat environment, bukan argumen, agar tidak terlihat di daftar proses.
        $hasil = Process::env(['MYSQL_PWD' => (string) ($koneksi['password'] ?? '')])->run($perintah);
        if ($hasil->failed()) {
            $this->error('Gagal backup database: '.$hasil->errorOutput());
            $this->info('Petunjuk: atur DB_DUMP_PATH di .env ke mysqldump XAMPP bila perlu.');

            return self::FAILURE;
        }

        $zipPath = Storage::disk('local')->path("backups/{$nama}-bukti.zip");
        $zip = new ZipArchive;
        if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            $this->error('Gagal membuat arsip bukti DP: '.$zipPath);

            return self::FAILURE;
        }

        $jumlahBukti = 0;
        $folder = Storage::disk('local')->path('bukti');
        if (is_dir($folder)) {
            $files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($folder, \FilesystemIterator::SKIP_DOTS));
            foreach ($files as $file) {
                if (! $file->isFile()) {
                    continue;
                }
                $relatif = str_replace('\\', '/', substr($file->getPathname(), strlen($folder)));
                $zip->addFile($file->getPathname(), 'bukti/'.ltrim($relatif, '/'));
                $jumlahBukti++;
            }
        }

        if ($jumlahBukti === 0) {
            // ZipArchive tidak menulis file sama sekali bila tidak ada entri.
            $zip->addFromString('TIDAK-ADA-BUKTI.txt', 'Tidak ada file bukti DP saat backup dijalankan.');
        }
        $zip->close();

        if (! file_exists($zipPath)) {
            $this->error('Arsip bukti DP tidak tercipta: '.$zipPath);

            return self::FAILURE;
        }

        $this->info("Backup selesai: backups/{$nama}.sql dan backups/{$nama}-bukti.zip ({$jumlahBukti} file bukti).");

        $dibuang = $this->pangkasBackupLama();
        if ($dibuang > 0) {
            $this->info("{$dibuang} file backup lebih dari 30 hari dihapus.");
        }

        return self::SUCCESS;
    }

    private function pangkasBackupLama(): int
    {
        $batas = now()->subDays(30)->timestamp;
        $dibuang = 0;

        foreach (Storage::disk('local')->files('backups') as $file) {
            $namaFile = basename($file);
            if (! str_starts_with($namaFile, 'rentra-')) {
                continue;
            }
            if (Storage::disk('local')->lastModified($file) < $batas) {
                Storage::disk('local')->delete($file);
                $dibuang++;
            }
        }

        return $dibuang;
    }
}
