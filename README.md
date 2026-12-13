# Klinik Salina

Website pendaftaran & antrian klinik. Satu aplikasi Laravel 12: API di `/api`, tampilan (HTML + JS) di folder `public/`.
Tidak ada langkah build frontend, tidak perlu Node.js.

| Bagian | Alamat |
|---|---|
| Pendaftaran pasien | `/pendaftaran/pilihPoli.html` (halaman `/` mengarah ke sini) |
| Ruang pasien | `/pasien/masuk.html` |
| Ruang resepsionis | `/resepsionis/login.html` |
| Cek kesehatan server | `/up` |

---

## A. Menjalankan di Windows (lokal)

Prasyarat: **PHP 8.2+** dan **Composer** terpasang dan ada di PATH (cek: `php -v`, `composer -V`). Aktifkan ekstensi `pdo_sqlite`, `sqlite3`, `pdo_mysql`, `mbstring`, `openssl`, `fileinfo` di `php.ini` jika belum.

1. Ekstrak proyek ke satu folder, mis. `C:\salina`.
2. Klik dua kali **`jalankan-lokal.bat`**. Skrip ini membuat `.env`, database SQLite lokal, menginstal paket, migrasi + data awal, lalu menyalakan server.
3. Buka <http://localhost:8000>.

Akun lokal: resepsionis `nadia` / `password`. Skrip ini juga memuat **data contoh** (poli, dokter, pasien `RM-004218` + tanggal lahir `1997-05-14`) dari `DemoSeeder` agar bisa dicoba; data itu tidak pernah dimuat saat deploy.

---

## B. Database: apakah sudah ada di file?

Ya. Struktur tabel ada di `database/migrations/` dan data awal (poli, dokter, ruangan, akun pegawai, hak akses) di `database/seeders/SalinaSeeder.php`. Anda **tidak** mengimpor file `.sql`; Laravel membuat semua tabel otomatis lewat `php artisan migrate`. Pada deploy Railway, perintah itu berjalan sendiri setiap aplikasi menyala (aman diulang).

**Penting:** database MySQL di Railway harus **kosong** pada deploy pertama. Jika Anda sempat membuat tabel manual atau sempat menjalankan versi migrasi lama yang gagal di tengah jalan, hapus semua tabelnya dulu (Railway → service MySQL → tab *Data*), karena migrasi tidak bisa menimpa tabel yang sudah ada.

**Tidak ada data klinik yang di-hardcode.** Poli, dokter, ruangan, dan jadwal dibaca dari tabel `healthcare_service`, `practitioner`, `practitioner_role`, `location`, dan `jadwal_praktik` (jadwal mingguan). Seeder hanya membuat akun petugas dan hak aksesnya.

Mengisi data klinik: buka `database/isi-data-klinik.sql`, ganti nilai `ISI_...` dengan data asli, lalu jalankan di Railway (service MySQL, tab *Data*, *Query*). Jadwal dan slot 14 hari ke depan dibuat otomatis dari tabel `jadwal_praktik` saat aplikasi menyala dan tiap malam pukul 00.05 WIB (scheduler di `docker/start.sh`). Mengubah jam/kuota/hari praktik cukup dengan mengubah baris di `jadwal_praktik`; berlaku untuk hari-hari yang belum dibuat jadwalnya.

---

## C. Deploy ke Railway

### 1. Kirim kode ke GitHub
Di folder proyek (PowerShell / Git Bash):
```
git add .
git commit -m "Integrasi backend dan frontend Salina"
git push
```
`.env`, `vendor/` dan file `*.sqlite` tidak ikut karena sudah diabaikan oleh `.gitignore`.

### 2. Buat service aplikasi
1. Buka project Railway yang sudah berisi service **MySQL**.
2. **New → GitHub Repo →** pilih repo Anda. Railway otomatis memakai `Dockerfile` dan `railway.json`.

### 3. Isi Variables (service aplikasi → tab *Variables*)

| Variable | Nilai |
|---|---|
| `APP_KEY` | hasil `php artisan key:generate --show` di komputer Anda (diawali `base64:`) |
| `APP_ENV` | `production` |
| `APP_DEBUG` | `false` |
| `APP_URL` | `https://<domain-railway-anda>` (isi setelah langkah 4) |
| `APP_TIMEZONE` | `Asia/Jakarta` |
| `DB_CONNECTION` | `mysql` |
| `DB_URL` | `${{MySQL.MYSQL_URL}}` |
| `SEED_PASSWORD` | kata sandi awal akun `nadia` dan `admin` (pilih yang kuat) |

Catatan `DB_URL`: `MySQL` harus sama persis dengan nama service database Anda. Jika berbeda, ketik `${{` lalu pilih dari daftar otomatis. Alternatif: `DB_HOST=${{MySQL.MYSQLHOST}}`, `DB_PORT=${{MySQL.MYSQLPORT}}`, `DB_DATABASE=${{MySQL.MYSQLDATABASE}}`, `DB_USERNAME=${{MySQL.MYSQLUSER}}`, `DB_PASSWORD=${{MySQL.MYSQLPASSWORD}}`.

### 4. Buat domain
Service aplikasi → *Settings → Networking → Generate Domain*. Salin alamatnya ke `APP_URL`, lalu *Redeploy*.

### 5. Periksa
- `https://<domain>/up` harus menampilkan halaman sehat.
- `https://<domain>/resepsionis/login.html`: masuk sebagai `nadia` dengan `SEED_PASSWORD`.
- Jika gagal, lihat *Deployments → View logs*; pesan migrasi muncul di sana.

Jika `SEED_PASSWORD` kosong di production, sandi acak dibuat **sekali** dan dicetak di log deploy pertama (cari "SEED_PASSWORD kosong"). Isi `SEED_PASSWORD` sebelum deploy pertama. Mengubahnya setelah akun terbentuk tidak mengganti sandi akun yang sudah ada.

---

## D. Hal yang perlu Anda ketahui

- **Login pasien lemah.** Pasien masuk dengan No. RM atau kode pendaftaran + tanggal lahir. Tanggal lahir bukan rahasia; siapa pun yang tahu RM dan tanggal lahir seseorang bisa melihat jadwal dan riwayatnya (dibatasi 10 percobaan/menit). Untuk data kesehatan sungguhan, ganti dengan OTP WhatsApp/SMS.
- **Tailwind lewat CDN.** Sesuai desain awal, halaman memuat `cdn.tailwindcss.com`. Cukup untuk mulai, tetapi tidak disarankan untuk produksi (butuh internet, lebih lambat, ada peringatan di konsol). Langkah berikutnya: kompilasi CSS sekali dengan Tailwind CLI.
- **Nama poli** mengikuti database: "Kesehatan ibu & anak" (bukan "Poli ibu & anak" seperti mock-up lama).
- **Nama petugas** di pojok kanan atas diambil dari `nama_pengguna` dan `jabatan` (tabel tidak punya kolom nama lengkap).
- **Belum ada layar ganti kata sandi** untuk pegawai.
- Endpoint `panggil-berikutnya` dan pembatalan publik ada di API tetapi tanpa tombol di UI resepsionis; pasien dapat membatalkan dari halaman detail kunjungan.

## E. Pengujian (opsional)
```
composer install
php artisan test
```
Tes memakai SQLite di memori; tidak menyentuh database Railway.
