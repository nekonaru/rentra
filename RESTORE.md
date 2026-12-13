# Prosedur Restore Rentra

Panduan memulihkan database dan file bukti DP ke environment baru (mis. setelah laptop rusak atau migrasi server).

## Yang perlu dibackup

1. **Database MySQL `rentra`** (isi: akun pemilik, unit, aturan tarif, pemesanan, riwayat).
2. **Folder `storage/app/private`** (bukti DP penyewa).
3. **Folder `storage/app/public`** (foto unit dan logo rental).
4. **File `.env`** (semua konfigurasi dan secret), disimpan aman, jangan di-Git.

## Backup rutin

Cara utama memakai perintah bawaan aplikasi:

```bash
php artisan rentra:backup
```

Perintah ini membuat `rentra-YYYYmmdd-HHMMSS.sql` dan `rentra-YYYYmmdd-HHMMSS-bukti.zip` di `storage/app/backups`, lalu menghapus file backup yang lebih tua dari 30 hari. Scheduler sudah menjalankannya tiap hari pukul 02:00; pastikan `schedule:run` aktif (lihat langkah scheduler di README bagian Instalasi).

Alternatif manual bila perlu:

```bash
# Database (ganti password dan path sesuai)
C:\xampp\mysql\bin\mysqldump.exe -u root rentra > rentra-backup.sql

# File bukti dan foto publik
robocopy storage\app\private rentra-bukti-backup /E
robocopy storage\app\public rentra-foto-backup /E
```

Simpan hasilnya di media lain (Google Drive pribadi, hard disk eksternal), bukan hanya di laptop yang sama.

## Restore ke environment baru

1. Install XAMPP + PHP 8.2 + Composer + Node.js.
2. Clone repo, `composer install`, `npm install`, `npm run build`.
3. Copy `.env` dari backup aman.
4. Buat database kosong `rentra` (utf8mb4).
5. Restore database: `C:\xampp\mysql\bin\mysql.exe -u root rentra < rentra-backup.sql`
6. Restore folder bukti: ekstrak berkas `*-bukti.zip` dari backup lalu salin folder `bukti` ke `storage/app/private`. Salin juga backup `storage/app/public` (foto unit dan logo) bila ada.
7. `php artisan storage:link`, lalu `php artisan serve`.
8. Login dengan akun pemilik yang di-backup, pastikan daftar unit (beserta foto) dan pemesanan tampil, dan satu bukti DP bisa dibuka dari antrean verifikasi.

## Uji restore berkala

Sebulan sekali, lakukan restore ke folder/sekali jalan di mesin lain (atau database sementara `rentra_uji`) tanpa menyentuh data aktif. Kalau langkah 8 lolos, backup valid.

## Kalau ada yang terhapus

Jangan menjalankan `migrate:fresh` atau `db:wipe` di environment produksi. Restore dari backup terakhir sebagai gantinya.
