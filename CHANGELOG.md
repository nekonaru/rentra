# Catatan Rilis

## v3.4.16 - Panduan operasi produksi diperbaiki

### Peningkatan

- **Panduan restore diperbarui.** `RESTORE.md` kini memimpin dengan perintah bawaan `rentra:backup`, menyertakan folder foto publik `storage/app/public` yang sebelumnya terlewat, dan menjelaskan restorasi dari berkas ZIP bukti.
- **Produksi menyebut proses latar wajib.** Bagian Produksi di README kini mencantumkan scheduler per menit dan worker antrean persisten beserta cara memantaunya, dan meluruskan deskripsi email (reset kata sandi dan notifikasi bukti DP).

## v3.4.15 - Penjaga render email dan query dashboard

### Peningkatan

- **Template email bukti kini teruji render.** Test baru merender email `BuktiMasuk` secara nyata dan memeriksa subjek, kode, unit, nominal DP, serta tautan antrean verifikasi; sebelumnya hanya status antreannya yang diperiksa dengan `Mail::fake()`.
- **Ambang query dashboard.** Test baru memastikan halaman dashboard pemilik tetap menjalankan tidak lebih dari 25 query, menjaga regresi N+1 (termasuk badge verifikasi) tetap terdeteksi.

## v3.4.14 - Anti kilatan tema terang

### Perbaikan bug

- **Tidak ada lagi kilatan terang untuk pengguna mode gelap.** Inisialisasi tema kini berjalan dari skrip kecil sinkron di `<head>` (`tema-init.js`) sebelum render pertama, bukan menunggu bundle utama yang ter-defer. Skrip ini juga mengikuti perubahan skema warna sistem secara langsung bila pengguna belum pernah memilih tema.

## v3.4.13 - Meta unit spesifik dan ICS aman

### Perbaikan bug

- **Kalender ICS meng-escape teks.** Nama unit yang mengandung koma atau titik koma kini di-escape sesuai RFC 5545 sehingga acara kalender tidak rusak saat diimpor.

### Peningkatan

- **Meta description per halaman unit.** Halaman detail unit kini mengirim deskripsi sendiri berisi nama unit, nama rental, dan tarif mulai, pada meta description maupun Open Graph. Halaman lain tetap memakai deskripsi generik rental.

## v3.4.12 - Cache aset dan autocomplete form

### Peningkatan

- **Header cache Apache untuk aset.** Berkas hasil build Vite di `/build/` kini dikirim dengan `Cache-Control: public, max-age=31536000, immutable` (aman karena namanya ter-hash), dan gambar/font dibatasi masa pakai 30 hari. Aturan berada di dalam `<IfModule>` sehingga tidak berpengaruh bila modul Apache tidak aktif.
- **Autocomplete form dilengkapi.** Kolom nama penyewa memakai `autocomplete="name"` dan semua kolom WhatsApp (booking publik, booking manual, pengaturan, onboarding, form tenant admin) memakai `autocomplete="tel"`, agar pengisian otomatis browser bekerja benar di HP.

## v3.4.11 - Kata sandi seeder bisa diganti

### Peningkatan keamanan

- **Kata sandi akun seeder dapat dikonfigurasi.** Akun demo dan admin yang dibuat `db:seed` kini membaca `DEMO_PASSWORD` dan `ADMIN_SEED_PASSWORD` dari `.env`, dengan peringatan produksi di README untuk menggantinya. Default lama tetap berlaku untuk demo lokal.
- **`.env.example` dilengkapi.** `LOG_DAILY_DAYS`, `SESSION_SECURE_COOKIE`, dan kedua kunci kata sandi seeder kini terdokumentasi; audit pemakaian env memastikan tidak ada kunci relevan yang tertinggal.

## v3.4.10 - Foto unit WebP hemat bandwidth

### Peningkatan

- **Foto JPEG unit kini disimpan sebagai WebP.** Saat upload, foto JPEG dibersihkan, diskalakan ke lebar maksimal 1600px, lalu disimpan sebagai WebP kualitas 80. Pada pengukuran foto sintetis 1600px, WebP menghemat 49,9% ukuran dibanding JPEG kualitas 90, sehingga halaman publik jauh lebih ringan di kuota pengunjung HP. Thumbnail 400px mengikuti format yang sama. PNG tetap PNG agar tangkapan layar dan logo tetap tajam, dan bukti DP tidak berubah formatnya.
- **Audit ID duplikat bersih.** Pemeriksaan DOM atas halaman publik, pemilik, dan admin tidak menemukan satu pun ID duplikat.

## v3.4.9 - Hardening tautan dan landmark pencarian

### Peningkatan keamanan

- **Semua tautan tab baru memakai `rel="noopener"`.** Tujuh tautan internal yang membuka tab baru (halaman publik, cetak, invoice, bukti DP) kini konsisten dengan tautan eksternal yang sudah memakai rel.

### Peningkatan aksesibilitas

- **Landmark pencarian.** Tiga form pencarian (pemesanan pemilik, unit pemilik, tenant admin) kini memakai `role="search"`.

### Catatan audit putaran ini

- Audit tautan internal atas seluruh halaman kunci: tidak ada tautan rusak (tiga endpoint unduhan terdeteksi benar sebagai unduhan).
- Audit form POST: tidak ada formulir tanpa token CSRF.
- Audit otorisasi method mutasi: semua ter-scope rental pengguna atau berada di grup route admin.
- Audit kontras mode gelap diperluas ke halaman tamu, profil, form unit, tambah pemesanan, ulasan, aktivitas, dan onboarding: bersih.

## v3.4.8 - Foto demo dan origin gambar CSP

### Perbaikan bug

- **Foto tidak lagi diblokir CSP bila host akses berbeda dari APP_URL.** URL storage dibangun dari `APP_URL`; bila aplikasi dibuka lewat alias atau IP lain, CSP `img-src 'self'` sebelumnya memblokir semua foto. Origin `APP_URL` kini diizinkan khusus untuk gambar.

### Peningkatan

- **Unit demo kini punya foto.** Seeder menghasilkan gambar gradasi berlabel nama unit (plus thumbnail 400px) untuk tiga unit demo, sehingga halaman publik contoh langsung terlihat seperti rental sungguhan. Screenshot README diperbarui dari tampilan ini.
- **Jaminan kualitas.** 154 test lulus, termasuk test origin CSP gambar dan pembuatan foto oleh seeder.

## v3.4.7 - Logo navigasi benar dan screenshot README

### Perbaikan bug

- **Logo navigasi pemilik diperbaiki.** Kelas ukuran bawaan komponen logo tertimpa kelas responsif pemanggil sehingga logo ikon membesar tak terkendali di halaman pemilik dan varian penuh selalu terlihat. Komponen kini menerapkan kelas pemanggil dengan benar.

### Peningkatan

- **Seksi Screenshot di README.** Empat screenshot asli tampilan HP (halaman publik, detail unit, dashboard, daftar pemesanan) dari data demo, ditempatkan sesuai struktur dokumentasi.
- **Tautan demo di beranda.** Beranda kini menawarkan tautan "Lihat demo toko kamera" untuk pengunjung yang ingin mencoba.
- **Hardening Apache.** `public/.htaccess` menolak akses langsung ke file `.env`, `.git`, log, SQL, dan artefak Composer bila root dokumen menunjuk folder proyek.

## v3.4.6 - Invoice anti balapan dan log berputar

### Perbaikan bug

- **Nomor invoice tahan persaingan.** Dua verifikasi bersamaan yang berebut urutan yang sama kini dicoba ulang otomatis sampai tiga kali, bukan gagal sebagai error server. Penguraian urutan terakhir juga diperbaiki sehingga melewati 9999 dengan benar (10000 menjadi 10001, bukan kembali ke 0001).
- **Log berputar harian.** `laravel.log` kini memakai channel daily dengan retensi 14 hari, bukan satu file tanpa batas.

### Peningkatan

- **Test akses lintas tenant untuk bukti dan invoice.** Test baru membuktikan pemilik rental lain mendapat 403 pada unduhan bukti DP dan halaman invoice, melengkapi cakupan isolasi yang ada.
- **Foto utama diprioritaskan.** Foto hero halaman unit memakai `fetchpriority="high"` untuk mempercepat tampilan pertama.

## v3.4.5 - Privasi cache dan badge verifikasi

### Perbaikan bug

- **Halaman status publik tidak lagi bisa dicache.** Halaman `/pemesanan/{kode}` yang memuat nama dan nomor WhatsApp penyewa kini selalu dikirim dengan `Cache-Control: no-store`, menutup celah penyimpanan di cache proxy bersama.

### Peningkatan

- **Badge jumlah menunggu verifikasi.** Navigasi bawah pemilik kini menampilkan jumlah DP yang menunggu verifikasi beserta label aksesibelnya.
- **Grafik laporan terbaca pembaca layar.** Diagram batang omzet kini didampingi daftar teks berisi nilai tiap bulan.
- **Kalender publik terbaca pembaca layar.** Keterangan status tiap sel (tersedia, sebagian terisi, penuh, lewat) kini tersedia sebagai teks, bukan hanya warna dan tooltip.
- **Dialog terhubung ke pesannya.** Dialog konfirmasi dan hapus akun kini memakai `aria-describedby`.
- **Cetak lebih bersih.** Formulir filter dan tombol cetak laporan tidak lagi ikut tercetak.

## v3.4.4 - Service worker benar dan foto ringan

### Perbaikan bug

- **Service worker tidak lagi menyajikan halaman basi.** Navigasi halaman kini network-first dengan fallback cache, sedangkan aset statis tetap cache-first. Versi cache naik ke `rentra-v3` sehingga cache lama otomatis dibuang.
- **Berkas foto tidak lagi yatim.** Menghapus unit kini ikut menghapus foto utama, galeri, dan thumbnail-nya dari disk.

### Peningkatan

- **Thumbnail foto 400px.** Setiap upload foto unit menghasilkan thumbnail lebar 400px yang dipakai di kartu publik, daftar unit pemilik, dan strip galeri. Foto asli tetap dipakai di halaman detail unit dan bukti DP tidak berubah.
- **Nomor WhatsApp mudah dibaca.** Dashboard pemilik dan antrean verifikasi menampilkan nomor sebagai `0812-3456-7890`; tautan WhatsApp tetap memakai format internasional.
- **Halaman 503.** Mode pemeliharaan kini tampil dengan halaman error Rentra berbahasa Indonesia, melengkapi 403/404/419/429/500.
- **Job gagal terpangkas.** Scheduler harian menjalankan `queue:prune-failed` 14 hari.
- **Canonical.** Halaman publik kini mengirim tautan canonical bersih tanpa parameter kueri.

## v3.4.3 - Navigasi publik lebih cerdas

### Perbaikan bug

- **Tombol Pesan kini berfungsi di halaman unit.** Dulu tombol Pesan di navigasi bawah selalu menampilkan toast "Pilih unit dulu" meski pengunjung sudah berada di halaman unit. Kini tombol itu menggulir langsung ke formulir pemesanan.

### Fitur baru

- **Unit lain di rental yang sama.** Halaman detail unit kini menampilkan unit aktif lain dari rental yang sama untuk memudahkan perbandingan.
- **Tombol bagikan.** Pengunjung bisa membagikan unit lewat menu bagikan bawaan HP, atau tautan disalin otomatis bila tidak tersedia.
- **Ikon PWA lengkap.** Manifest kini memiliki ikon PNG 192 dan 512 (maskable) yang dirender dari logo SVG, dan `favicon.ico` yang sebelumnya kosong kini valid.

## v3.4.2 - Backup terpangkas dan foto lebih ringan

### Fitur baru

- **Pencarian pemesanan.** Daftar pemesanan pemilik kini bisa dicari berdasarkan nama penyewa atau kode pemesanan.
- **Retensi backup.** Perintah `rentra:backup` kini menghapus file backup yang lebih tua dari 30 hari agar disk tidak penuh.

### Peningkatan

- **Foto publik lebih ringan.** Foto unit otomatis diskalakan ke lebar maksimal 1600px dan logo rental ke 512px saat upload, mempercepat halaman publik di HP tanpa mengorbankan foto bukti DP.
- **Ekspor hemat memori.** Ekspor CSV pemesanan dan daftar tenant kini streaming per potongan 200 baris, bukan memuat semua data sekaligus.
- **Penanda error form.** Input dengan error validasi kini membawa `aria-invalid` sehingga pembaca layar mengumumkannya sebagai tidak valid.
- **Jaminan kualitas.** Latihan restore nyata terverifikasi: backup direstore ke database kosong berisi 24 tabel dan data demo utuh. 141 test lulus setelah tambahan test anti dobel verifikasi, downscale, pruning, pencarian, dan aria-invalid.

## v3.4.1 - Error form tampil dan foto aman

### Perbaikan bug

- **Error validasi tidak lagi hilang.** Form pengaturan, verifikasi DP, unit, dan onboarding kini menampilkan banner berisi semua pesan error. Sebelumnya kegagalan simpan terlihat seperti tidak terjadi apa-apa.
- **Foto rusak ditolak dengan bersih.** Foto unit yang gagal dibersihkan kini ditolak dengan pesan jelas, bukan disimpan mentah. Pembuatan dan perubahan unit juga dibungkus transaksi dan foto lama hanya dihapus setelah foto baru bersih, sehingga tidak ada unit yatim atau foto hilang.
- **Logo rental dibersihkan.** Logo kini melewati pembersihan EXIF yang sama seperti foto unit dan bukti DP sebelum tampil publik.

### Peningkatan

- **Komponen banner error bersama.** Satu komponen baru dipakai semua form pemilik.
- **Anti kirim ganda.** Tombol submit form dinonaktifkan otomatis saat pengiriman dimulai.
- **Aksesibilitas.** Toggle ubah jadwal memakai `aria-expanded` dan `aria-controls`, serta setiap layout kini memiliki satu `h1`.
- **robots.txt.** Rute privat pemilik dan admin ditutup dari perayap mesin pencari.
- **Kode mati dibuang.** Empat komponen lama yang tidak terpakai dihapus.
- **Badge ulasan.** Warna status ulasan digelapkan agar kontrasnya lolos.

## v3.4.0 - Bahasa Indonesia penuh dan mode gelap benar

### Fitur baru

- **Pesan validasi Bahasa Indonesia.** Seluruh pesan error validasi kini berbahasa Indonesia lengkap dengan nama kolom yang manusiawi, misalnya "Nama rental wajib diisi". Sebelumnya tidak ada file bahasa sehingga pesan tampil sebagai kunci mentah.
- **Nomor WhatsApp fleksibel.** Format 08xx, +62, 62, dan 8xx (dengan spasi atau strip) diterima di onboarding, pengaturan, booking publik, dan booking manual, lalu disimpan dalam format 62.
- **Halaman error Bahasa Indonesia.** Halaman 403, 404, 419, 429, dan 500 kini memakai tampilan Rentra berbahasa Indonesia, bukan halaman bawaan Inggris.

### Perbaikan bug

- **Mode gelap diperbaiki menyeluruh.** Kartu yang sebelumnya tetap putih dengan teks terang (tidak terbaca), tombol utama teks putih di atas teal terang, navigasi atas yang gelap di atas gelap, dan latar panel admin yang ikut berbalik kini mengikuti token desain. Audit kontras mode gelap pada 18 halaman kini bersih.
- **Error form tidak lagi hilang.** Kekeliruan reschedule, tarif massal, tarif musim, dan pengumuman kini tampil sebagai banner daftar error yang jelas.

### Peningkatan

- **Label Kata Sandi.** Sisa label "Password" di halaman masuk, daftar, atur ulang, profil, dan hapus akun diganti "Kata Sandi".
- **Token desain konsisten.** Warna abu dan tepi kini memakai token `--warna-teks-redup`, `--warna-teks`, `--warna-latar`, dan `--warna-tepi` sehingga terang dan gelap selalu berpasangan benar. Cetak invoice dari mode gelap kini juga dipaksa terang.
- **Jaminan kualitas.** 134 test lulus, audit kontras terang dan gelap bersih, dependensi runtime bersih dari advisory.

## v3.3.0 - Laporan fleksibel dan aksesibilitas

### Fitur baru

- **Filter rentang laporan.** Omzet per bulan, unit terlaris, dan kartu omzet bisa difilter dari-sampai tanggal bebas, maksimal 24 bulan.
- **Ekspor CSV per periode.** Dari halaman laporan, ekspor pemesanan hanya berisi rentang yang dipilih.
- **Meta Open Graph.** Tautan publik rental dan unit kini tampil dengan judul dan foto unit saat dibagikan ke WhatsApp.

### Peningkatan

- **Kontras teks lolos WCAG AA.** Warna badge status ditahan dan selesai digelapkan, tombol hijau WhatsApp memakai hijau yang lebih gelap, dan teks abu muda diganti abu yang lebih kontras di semua halaman.
- **Target sentuh minimum 24px.** Checkbox dan tautan teks kini memenuhi ukuran sentuh minimum.
- **Navigasi bawah publik aktif.** Menu Beranda di navigasi bawah publik ditandai saat berada di halaman rental.
- **Locale aman secara default.** Konfigurasi aplikasi kini berbahasa Indonesia secara bawaan bila `APP_LOCALE` tidak diset.
- **Jaminan kualitas.** 129 test lulus, audit browser pada 26 halaman tanpa overflow mobile dan tanpa kegagalan kontras mode terang.

### Perbaikan bug

- **Overflow halaman pemesanan.** Form checklist serah terima dan selesai kini membungkus barisnya sehingga tidak melebar melewati layar HP.

## v3.2.1 - Penyempurnaan

### Perbaikan bug

- **Dashboard admin kembali tampil.** Halaman admin sempat gagal dimuat (500) setelah pemilik pernah login, karena waktu terakhir aktif tidak di-cast sebagai tanggal. Sudah diperbaiki dan ditambah test regresi.
- **Atribut kelas yang rusak.** Enam elemen di halaman depan dan sidebar admin kehilangan warna latar karena atribut `class` dan `style` menyatu. Warna kartu dan footer kembali normal.
- **Arsip backup bukti.** ZIP backup bukti kini selalu tercipta, memakai jalur relatif, dan tidak lagi mengklaim sukses saat gagal. Kata sandi database dilewatkan lewat environment, bukan argumen proses.
- **Dependensi keamanan.** Laravel diperbarui ke 12.77 beserta Guzzle, PSR-7, dan CommonMark untuk menutup 34 advisory yang terbit sejak November 2026.

### Peningkatan

- **Label form lengkap.** Semua input di promo, tarif musim, tarif massal, form tenant admin, dan pengumuman kini terhubung ke labelnya; kolom cari dan kode pemesanan memakai `aria-label`.
- **Dialog hapus akun native.** Modal Alpine lama diganti dialog `<dialog>` native yang konsisten dengan komponen konfirmasi lain.
- **Klik backdrop.** Dialog konfirmasi bisa ditutup dengan klik di luar kartu di semua browser, termasuk yang belum mendukung `closedby`.
- **Status navigasi bawah.** Menu aktif di navigasi bawah pemilik ditandai dengan warna dan `aria-current`.
- **Dashboard admin lebih cepat.** Skor kesehatan tenant dihitung dengan `withCount` dalam satu query agregat, bukan tiga query per tenant.
- **Jaminan kualitas.** 125 test lulus, 353 assertion, crawl browser 26 halaman tanpa error konsol, audit dependensi bersih.

## v3.2.0 - Antarmuka dan keandalan

### Fitur baru

- **Konfirmasi native.** Dialog browser diganti dialog native dengan fokus aman, tombol Batal sebagai fokus awal, dan tutup dengan Escape.
- **Navigasi bawah pemilik.** Lima menu penting kini bisa diakses cepat dari layar HP.
- **Navigasi keyboard kalender.** Panah kiri, kanan, atas, dan bawah memindahkan fokus antar tanggal mengikuti tata letak yang terlihat.
- **Skeleton konsisten.** Kalkulator harga dan cek jam memakai placeholder loading yang sama saat data diambil.
- **Kesehatan sistem.** Admin melihat jumlah job tertunda, job gagal, dan waktu sweep terakhir.
- **Backup otomatis.** Perintah `rentra:backup` menyimpan database dan bukti DP, dijadwalkan harian pukul 02.00.

### Peningkatan

- **Inline handler dihapus.** Semua tombol kini memakai event Alpine sehingga sesuai dengan Content Security Policy.
- **Aksesibilitas.** Kalkulator harga memakai `aria-live`, kalender punya label fokus, dan dialog memakai `aria-labelledby`.
- **Test dan keamanan.** 122 test lulus, 344 assertion, Pint bersih, audit dependensi bersih, security gate ulang selesai.

## v3.1.0 - Tarif, kalender, dan admin

### Fitur baru

- **Tarif musim.** Tarif harian khusus untuk rentang tanggal, dipakai konsisten oleh preview publik dan server.
- **Tarif massal.** Ubah tarif banyak unit dalam satu form.
- **Urutan galeri.** Atur foto utama dan urutan foto unit.
- **Cek jam terisi.** Kalender publik menampilkan jam yang sudah dipesan pada tanggal tertentu.
- **Kesehatan tenant.** Admin melihat skor kesehatan, aktivitas 30 hari, dan waktu terakhir aktif pemilik.
- **Log aksi admin.** Tindakan operator tercatat dan bisa dilihat di panel admin.
- **Pengumuman terjadwal.** Atur kapan pengumuman mulai tampil dan kapan berhenti.

## v3.0.0 - Inti booking dan verifikasi

### Fitur baru

- **Reschedule booking.** Pemilik memindahkan jadwal dengan cek bentrok terhadap pemesanan dan blok lain.
- **Perpanjang hold.** Masa tahan bisa diperpanjang hingga tiga kali.
- **Riwayat status.** Setiap perubahan status tercatat dengan waktu dan keterangan, tampil sebagai timeline publik.
- **Progres DP.** Bar progres DP masuk dari bukti yang diterima, lengkap dengan penanda SLA.
- **Verifikasi per bukti.** Setiap bukti DP bisa diterima atau ditolak sendiri.
- **Blok berulang.** Blok unit bisa diulang tiap minggu sampai tanggal tertentu.
- **Filter kalender.** Klik tanggal di kalender pemilik untuk melihat pemesanan hari itu.

### Peningkatan

- **Batas verifikasi.** Pemilik bisa mengatur batas jam verifikasi DP di Pengaturan rental.
- **Status denda.** Denda lunas atau belum lunas tercatat dan muncul di invoice.

## v2.5.0 - Invoice DP dan favorit tersinkron

### Fitur baru

- **Invoice DP bernomor.** Nomor invoice tahunan INV/YYYY/NNNN terbit otomatis saat bukti DP diterima, dengan halaman cetak yang rapi.
- **Favorit tersinkron.** Favorit yang disimpan di browser ikut tersinkron ke akun saat pemilik login.
- **Checklist serah terima multi-item.** Lima item checklist saat unit keluar dan kembali.

### Peningkatan

- **106 test lulus**, security gate bersih (composer audit dan npm audit).

## v2.4.1 - Keamanan dependensi

### Perbaikan bug

- **Advisory Symfony.** Paket symfony/http-kernel, symfony/mailer, dan symfony/routing diperbarui ke versi patched. composer audit bersih kembali.

## v2.4.0 - Fitur lanjutan

- **Favorit & bandingkan, bagikan WA, alamat & peta, riwayat aktivitas, onboarding massal, aksi massal unit, nomor seri, checklist serah terima, DP bertahap, booking multi unit, pengumuman, grafik admin.**

## v2.3.0 - Admin lanjutan dan performa

### Fitur baru

- **Ekspor tenant CSV.** Operator bisa mengunduh seluruh daftar rental beserta jumlah unit dan pemesanan.
- **Email antrean.** Notifikasi bukti DP masuk diproses lewat queue database agar upload tetap cepat.

### Peningkatan

- **Cache kalender ketersediaan.** Ringkasan di-cache 60 detik dengan fingerprint dari perubahan pemesanan dan blok.
- **99 test lulus.**

## v2.2.0 - Kode promo

- **Kode promo.** Diskon persen atau nominal dengan kuota dan minimal sewa, dihitung server dalam transaksi.

## v2.1.0 - Tarif weekend dan denda

- **Tarif weekend.** Tarif harian berbeda untuk Sabtu dan Minggu.
- **Denda keterlambatan.** Dihitung otomatis saat unit kembali, dengan batas maksimal.
- **Jam operasional, notifikasi, pencarian unit, cetak laporan.**

## v2.0.0 - Generasi desain v2

- **Sistem desain.** Token tersentralisasi, dark mode, komponen Blade reusable, toast, skeleton, PWA.
- **Galeri foto, spesifikasi unit, rating dan ulasan, kalender ICS, identitas toko.**

## v1.5.0 - Perbaikan verifikasi email pengguna baru

Pendaftaran pemilik Rentra tidak lagi terjebak di halaman verifikasi yang tidak akan pernah bisa diakses.

### Perbaikan bug

- **Registrasi pemilik terkunci.** Dashboard mengharuskan email terverifikasi, tapi default `MAIL_MAILER=log` membuat link verifikasi tidak pernah sampai. Pemilik baru yang self-register tidak bisa masuk dashboard walau passwordnya benar. Middleware `verified` dilepas dari `/dashboard`.
- **Panduan produksi.** README menambahkan section Produksi: checklist env, `composer install --no-dev`, caching config, migrasi, backup.

## v1.4.0 - Onboarding tenant oleh admin

Operator Rentra membuat rental baru langsung dari panel admin, tanpa proses registrasi mandiri.

### Fitur baru

- **Tambah tenant dari panel admin.** Form dengan nama rental, slug (autofill dari nama), nomor WA, nama pemilik, dan email pemilik; password 18 karakter dibuat otomatis dan hanya ditampilkan sekali ke admin.
- **Pencarian tenant.** Filter berdasarkan nama rental, slug, nomor WA, atau nama/email pemilik; paginasi tetap berfungsi saat mencari.
- **Lookup cepat.** Admin bisa langsung ke tenant yang dicari dari mana pun.

### Peningkatan

- **Auto-suggest slug.** Saat mengetik nama rental, slug terisi otomatis (lowercase, dash, strip karakter non-alfanumerik).
- **Audit log.** Pembuatan tenant dicatat di log keamanan dengan `admin_id`, slug, email pemilik, dan IP.
- **91 test lulus.** 86 test sebelumnya ditambah 5 test onboarding tenant (pembuatan, validasi slug terlarang, izin akses, pencarian, paginasi).

## v1.3.0 - Privasi upload dan ekspor bukti

Foto dan bukti kini di-re-encode saat upload, dan pemilik bisa mengunduh semua bukti DP sekaligus.

### Fitur baru

- **Cek status dari beranda.** Tamu memasukkan kode pemesanan 10 karakter di homepage untuk langsung melihat status; tanpa login.
- **Ekspor bukti ZIP.** Pemilik mengunduh semua bukti DP yang sudah terkumpul dari antrean verifikasi dalam satu file.

### Peningkatan

- **Foto bebas metadata.** Semua gambar (foto unit dan bukti DP) di-re-encode saat upload, menghilangkan EXIF (lokasi GPS) dan payload tersembunyi.
- **Batas dimensi gambar.** Gambar lebih dari 4000x4000 piksel ditolak.
- **Log keamanan admin.** Aksi tangguhkan/aktifkan tenant dicatat di log keamanan (`storage/logs/keamanan-*.log`).
- **86 test lulus.**

### Perbaikan bug

- **Path bukti salah.** Upload bukti sekarang menyimpan `jalur_bukti` dengan prefiks `bukti/` yang benar, sesuai letak file di disk privat.

## v1.2.0 - Panel admin dan akses operator

Menambahkan login admin untuk operator platform (bukan pemilik rental) dengan kontrol penuh akses di server.

### Fitur baru

- **Panel admin.** Operator memantau semua tenant: jumlah pemilik, rental aktif/ditangguhkan, unit, pemesanan (total dan hari ini), omzet total, antrean verifikasi, dan tenant terbaru.
- **Tangguhkan / aktifkan tenant.** Admin bisa menangguhkan rental yang melanggar; halaman publiknya langsung 404 dan pemilik tetap bisa masuk dashboard.
- **Login ter-scope role.** Akun pemilik ditolak di panel admin (403); admin dialihkan ke panel admin saat membuka area pemilik. Semua dilindungi middleware `hanya-admin`.
- **Tenant view tanpa PII penyewa.** Admin hanya melihat jumlah dan statistik, tidak pernah nama, WA, atau bukti DP penyewa.

### Peningkatan

- **84 test lulus.** 78 test sebelumnya ditambah 6 test akses admin (buka panel, 403 untuk pemilik, redirect tamu, suspend/aktifkan, penyembunyian PII, isolasi dari area pemilik).
- **Slug terlarang diperluas.** `admin`, `laporan`, `kalender` ditambahkan ke daftar slug yang tidak boleh dipakai.

## v1.1.0 - Kalender, laporan, dan notifikasi

Menambah fitur bisnis untuk pemilik: kalender lintas unit, laporan performa, dan email otomatis saat bukti DP masuk.

### Fitur baru

- **Kalender lintas unit.** Satu kalender bulanan menampilkan semua pemesanan di semua unit dengan warna per status; klik hari untuk melihat detail.
- **Laporan.** Omzet 6 bulan terakhir, unit terlaris, okupasi 30 hari, rata-rata nilai sewa, dan DP terkumpul.
- **Email bukti DP.** Pemilik menerima email otomatis saat penyewa mengupload bukti (default tercatat di log di mode dev; isi SMTP untuk produksi).

### Peningkatan

- **Portabilitas driver database.** Laporan memakai agregasi di PHP, berjalan di MySQL maupun SQLite (test suite).
- **Konten dan penghitung test.** 78 test lulus (9 test keamanan khusus).

### Perbaikan bug

- **Pesan error hilang.** Halaman laporan tidak lagi 500 di SQLite; dialog konflik kalender dimuat ulang dengan benar.

## v1.0.0 - Rilis awal

Rentra adalah SaaS multi-tenant untuk pemilik rental kecil: satu link publik berisi ketersediaan unit, kalkulator harga otomatis, dan pemesanan dengan verifikasi bukti DP, dikendalikan dari dashboard pribadi.

### Fitur baru

- **Link publik & halaman unit.** Setiap rental punya halaman `/{slug}` berisi unit aktif, foto, dan tarif.
- **Kalender ketersediaan.** Kalender bulanan per unit: tersedia, sebagian terisi, atau penuh.
- **Kalkulator harga langsung.** Rincian hari penuh, sisa jam mentok di tarif harian, toleransi menit, dan minimal sewa.
- **Anti bentrok.** Pemesanan berjalan dalam transaksi dengan row lock; dua penyewa tidak bisa mengambil slot yang sama.
- **Tahan dengan hitung mundur.** Unit ditahan selama durasi yang bisa diatur (default 60 menit), lalu otomatis kedaluwarsa jika belum membayar.
- **Upload bukti DP privat.** JPG, PNG, atau PDF maks 5 MB, disimpan di disk privat dan hanya bisa diakses pemilik.
- **Antrean verifikasi DP.** Pemilik menerima atau menolak bukti dengan alasan; booking yang ditolak dapat hold baru.
- **Blok unit.** Blokir rentang tanggal dengan alasan; bentrok dengan booking aktif minta konfirmasi.
- **Siklus pemesanan.** Serah terima, unit kembali, atau batalkan; pemesanan terlambat otomatis ditandai lewat scheduler (`pemesanan:sapu`).
- **Pemesanan manual.** Pemilik membuat pemesanan langsung (walk-in), status langsung terkonfirmasi.
- **Agenda hari ini & omzet bulanan.** Ringkasan singkat di dashboard.
- **Ekspor CSV.** Seluruh pemesanan ter-download (UTF-8, proteksi formula injection).
- **Pengaturan rental.** Nama, nomor WA, info rekening, durasi tahan, dan persen DP bisa diubah kapan pun.
- **Cetak struk.** Struk pemesanan yang rapi untuk dicetak dari browser.
- **Pengingat WA.** Satu tap membuka WhatsApp dengan pesan terisi untuk pelanggan terlambat.

### Peningkatan

- **Keamanan berlapis.** Security headers (CSP, HSTS produksi, nosniff, anti-framing), Origin check, rate limit di endpoint publik dan login, disk privat untuk bukti, tenant terisolasi per rental.
- **Full Bahasa Indonesia.** Kode, komentar, dokumen, dan UI seluruhnya Bahasa Indonesia.
- **PWA-ready asset.** Favicon SVG, apple-touch-icon, font Plus Jakarta Sans.

### Perbaikan bug

- **Keamanan dependensi.** Tidak ada `npm audit` / `composer audit` advisories; CSV injection di ekspor ditutup.
- **Trust proxy.** Hanya rentang privat yang dipercaya untuk `X-Forwarded-For`.


