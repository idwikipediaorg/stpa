# STPA - Sistem Tiket Permohonan Administratif

Sistem Tiket Permohonan Administratif untuk antrean kerja wiki. Aplikasi PHP dengan MariaDB, tampilan berbahasa Indonesia, dan login Wikimedia OAuth 1.0a.

## Persyaratan

- PHP **8.2 atau lebih baru**, Composer 2, dan ekstensi PHP `curl`, `mbstring`, `pdo_mysql`.
- MariaDB/MySQL dengan dukungan InnoDB. Database harus dapat ditulis oleh aplikasi.
- Git untuk mengambil kode sumber.
- Akun Wikimedia OAuth hanya diperlukan untuk menguji login Pengurus, Developer, dan Staf WMF. Uji formulir tiket publik bisa dilakukan tanpa OAuth.

### Instalasi alat pengembangan

- **Windows:** pasang Git for Windows, XAMPP (PHP dan MariaDB), serta Composer. Jalankan perintah dari PowerShell atau XAMPP Shell. Pastikan PHP XAMPP ada di `PATH`, lalu verifikasi dengan `php -v` dan `php -m`.
- **macOS:** dengan Homebrew, jalankan `brew install php composer mariadb`, lalu `brew services start mariadb`.
- **Linux Debian/Ubuntu:** jalankan `sudo apt update && sudo apt install php-cli php-mysql php-mbstring php-curl composer mariadb-server git`.

Di semua sistem, verifikasi prasyarat:

```sh
php -v
composer --version
php -m
```

Pastikan daftar modul PHP menampilkan `curl`, `mbstring`, dan `pdo_mysql`.

## Siapkan sandbox localhost

Jalankan semua perintah dari root repositori (folder yang berisi `composer.json`).

1. Pasang dependensi terkunci:

   ```sh
   composer install
   ```

2. Buat database kosong bernama `stpa`:

   **Linux/macOS (Terminal):**

   ```sh
   mariadb -u root -p -e "CREATE DATABASE stpa CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
   ```

   **Windows (Command Prompt atau XAMPP Shell):**

   ```bat
   mysql -u root -p -e "CREATE DATABASE stpa CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
   ```

   Jika instalasi memakai nama program atau akun berbeda, sesuaikan perintah berikut untuk mengimpor skema awal:

   **Linux/macOS (Terminal):**

   ```sh
   mariadb -u root -p stpa < database/schema.sql
   ```

   **Windows (Command Prompt atau XAMPP Shell):**

   ```bat
   mysql -u root -p stpa < database\schema.sql
   ```

   Sesuaikan nama program, pengguna, kata sandi, atau host database dengan instalasi lokal Anda.

3. Salin `app/config.example.php` menjadi `app/config.local.php` (Linux/macOS: `cp app/config.example.php app/config.local.php`; PowerShell: `Copy-Item app/config.example.php app/config.local.php`), lalu isi konfigurasi database lokal, misalnya host `127.0.0.1`, nama database `stpa`, dan kredensial MariaDB lokal. File ini diabaikan Git; jangan commit atau membagikan rahasianya.
4. Jalankan server development dari root repositori:

   ```sh
   php -S localhost:8000 -t public_html
   ```

   Buka <http://localhost:8000>. Hentikan server dengan `Ctrl+C`.

`database/schema.sql` hanya untuk database kosong/baru. Jangan impor ulang ke database yang berisi data. Untuk menguji OAuth secara lokal, isi kredensial consumer Wikimedia dan daftarkan callback URL yang sama persis, misalnya `http://localhost:8000/callback.php`, jika diizinkan oleh konfigurasi consumer Anda. Login OAuth lokal tidak diperlukan untuk menguji pengajuan dan pelacakan tiket publik.

## Pemeriksaan sebelum uji coba

Jalankan dari root repositori:

```sh
composer validate --no-check-publish
composer check-platform-reqs
```

Periksa sintaks semua file PHP sumber:

**Linux/macOS (Terminal):**

```sh
find app public_html scripts -type f -name '*.php' -print0 | xargs -0 -n1 php -l
```

**Windows (PowerShell):**

```powershell
Get-ChildItem app, public_html, scripts -Recurse -Filter *.php |
  ForEach-Object { php -l $_.FullName; if ($LASTEXITCODE -ne 0) { exit 1 } }
```

`php -l` harus melaporkan `No syntax errors detected` untuk setiap file. Repository ini belum menyediakan suite tes otomatis; pemeriksaan sintaks bukan pengganti uji fungsional.

## Checklist uji fungsional lokal

1. Beranda, pembuatan tiket baru, CAPTCHA, dan validasi kolom tampil serta berfungsi.
2. Simpan ID tiket yang ditampilkan; lacak tiket dan pastikan status, detail, serta waktu WIB terlihat.
3. Jika OAuth dikonfigurasi, uji login dan callback dengan akun yang sudah diizinkan; pastikan akun yang belum diizinkan ditolak.
4. Sebagai Pengurus/Developer, uji antrean, pencarian/filter, detail tiket, perubahan status, dan komentar; pastikan komentar lama tetap tampil.
5. Sebagai Developer, uji penugasan, pengelolaan akun, dan pembatasan IP. Pastikan Developer aktif terakhir tidak dapat dihapus.
6. Sebagai Staf WMF, pastikan halaman audit dapat dibaca tetapi operasi POST untuk mengubah tiket, komentar, akun, atau pembatasan ditolak.
7. Uji logout, tampilan mobile, serta satu halaman tidak ditemukan. Pastikan tidak ada error PHP di log.

Gunakan data uji, bukan data pengguna atau tiket production. Jangan memasukkan informasi sensitif ke tiket. Hapus database sandbox hanya jika Anda yakin tidak membutuhkannya lagi.

## Rilis dan maintenance di Toolforge

Gunakan prosedur ini untuk setiap rilis yang mengubah kode atau skema:

1. Uji rilis di localhost dan tinjau perubahan. Pastikan konfigurasi serta kredensial production tidak berada dalam repositori.
2. Masuk ke Toolforge, beralih ke akun tool (`become NAMA_TOOL`), lalu buat backup database sebelum perubahan skema. Simpan backup di lokasi privat yang aman, bukan di document root atau repositori.
3. Deploy kode ke direktori tool. Untuk ToolsDB gunakan database writable pada `tools.db.svc.wikimedia.cloud` dan nama `NAMA_KREDENSIAL__stpa`; jangan gunakan Wiki Replicas yang hanya baca. Kredensial Toolforge tersedia di `$HOME/replica.my.cnf` dan dikelola Toolforge.
4. Dari root proyek di Toolforge, jalankan `composer install --no-dev --prefer-dist --optimize-autoloader`. Pastikan `app/config.local.php` menunjuk ke database dan OAuth production yang benar, berada di luar `public_html/`, dan tidak dapat diakses publik.
5. **Database lama:** jangan jalankan `database/schema.sql`. Tinjau perubahan skema, backup dahulu, lalu jalankan hanya migrasi yang memang disertakan dan didokumentasikan untuk rilis tersebut. Jika tidak ada migrasi yang sesuai, hentikan rilis dan siapkan migrasi teruji sebelum mengubah database.
6. Jalankan pemeriksaan sintaks/platform di atas pada runtime PHP yang akan dipakai. Mulai atau restart webservice memakai runtime yang saat itu didukung Toolforge, lalu periksa status dan log.
7. Smoke test halaman publik, pembuatan/pelacakan tiket uji, login OAuth, daftar/detail tiket, komentar, perubahan status, dan batas akses Staf WMF. Jangan memakai data riil untuk tiket uji.

Untuk layanan web, document root harus `public_html/`; direktori `app/`, `database/`, `scripts/`, `vendor/`, dan `app/config.local.php` tidak boleh disajikan langsung. Lihat [dokumentasi ToolsDB](https://wikitech.wikimedia.org/wiki/Help:Toolforge/ToolsDB) dan [dokumentasi webservice Toolforge](https://wikitech.wikimedia.org/wiki/Help:Toolforge/Web) untuk perintah platform terbaru.

## Catatan data dan akses

- Siapa pun yang memiliki ID tiket publik dapat melihat detail dan komentar tiket tersebut. Jaga kerahasiaan ID.
- Pengurus dapat menangani tiket; Developer mengelola akun dan pembatasan; Staf WMF memiliki akses baca saja.
- Snapshot nama dan peran penulis komentar serta snapshot pembuat pembatasan digunakan untuk mempertahankan histori audit.
- IP pemohon disimpan untuk menjalankan pembatasan dan tidak ditampilkan pada detail tiket.
- Email tidak dikirim otomatis; alamat surel hanya disimpan untuk konteks tindak lanjut.
