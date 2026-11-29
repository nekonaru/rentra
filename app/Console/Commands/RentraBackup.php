<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;

class RentraBackup extends Command
{
    protected $signature = 'rentra:backup';

    protected $description = 'Backup database dan bukti DP ke storage/app/backups';

    public function handle(): int
    {
        $nama = 'rentra-'.now()->format('Ymd-His');
        Storage::disk('local')->makeDirectory('backups');

        $sqlPath = Storage::disk('local')->path("backups/{$nama}.sql");
        $perintah = sprintf(
            '%s --host=%s --port=%s --user=%s %s %s > "%s"',
            escapeshellarg((string) config('database.connections.mysql.dump_path', 'mysqldump')),
            escapeshellarg((string) config('database.connections.mysql.host')),
            escapeshellarg((string) config('database.connections.mysql.port')),
            escapeshellarg((string) config('database.connections.mysql.username')),
            ((string) config('database.connections.mysql.password')) !== '' ? '--password='.escapeshellarg((string) config('database.connections.mysql.password')) : '',
            escapeshellarg((string) config('database.connections.mysql.database')),
            $sqlPath,
        );

        $hasil = Process::run($perintah);
        if ($hasil->failed()) {
            $this->error('Gagal backup database: '.$hasil->errorOutput());
            $this->info('Petunjuk: atur database.dump_path di config/database.php ke mysqldump XAMPP bila perlu.');

            return self::FAILURE;
        }

        $zipPath = Storage::disk('local')->path("backups/{$nama}-bukti.zip");
        $zip = new \ZipArchive;
        if ($zip->open($zipPath, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) === true) {
            $folder = Storage::disk('local')->path('bukti');
            if (is_dir($folder)) {
                $files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($folder, \FilesystemIterator::SKIP_DOTS));
                foreach ($files as $file) {
                    $zip->addFile($file->getPathname(), 'bukti/'.$file->getFilename());
                }
            }
            $zip->close();
        }

        $this->info("Backup selesai: backups/{$nama}.sql dan backups/{$nama}-bukti.zip");

        return self::SUCCESS;
    }
}
