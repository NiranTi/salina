# Backend Klinik Salina (Laravel) — Pendaftaran & Antrian

Backend REST API untuk desain **Pendaftaran dan Antrian** (alur pasien 4 langkah + ruang resepsionis)
dengan struktur tabel dari **Diagram 1** (nama tabel/kolom mengikuti ERD).

> Kode ini adalah *overlay*: hanya berisi file aplikasi (app, config, database, routes, tests).
> `setup.sh` membuat proyek Laravel baru lalu memasangnya. **Belum pernah dijalankan terhadap Laravel
> sungguhan** (lingkungan penulisnya tidak bisa mengakses Packagist). Sintaks PHP sudah dilint; test
> ditulis tetapi belum dieksekusi. Jalankan `setup.sh` — langkah terakhirnya adalah `php artisan test`.

## Menjalankan

Prasyarat: PHP ≥ 8.2 (sqlite3, mbstring, xml, curl, zip), Composer 2, Laravel 11/12.

```bash
./setup.sh salina-clinic      # create-project, install:api (Sanctum), copy kode, migrate:fresh --seed, test
cd salina-clinic && php artisan serve
```

Database default SQLite (bawaan Laravel). Untuk MySQL/PostgreSQL cukup ubah `.env` lalu `php artisan migrate:fresh --seed`.
Jadwal dibuat untuk 14 hari ke depan dari `config/salina.php`; perbarui kapan saja dengan
`php artisan salina:generate-jadwal --hari=14` (idempoten, cocok dijadwalkan harian).

## Alur yang bisa dicoba (curl)

```bash
B=http://127.0.0.1:8000/api

# --- Pasien (publik) ---
curl -s $B/layanan                                   # 1. Pilih layanan (+ jam praktik hari ini)
curl -s "$B/layanan/1/dokter"                         # 2. Dokter pada tanggal (?tanggal=YYYY-MM-DD)
curl -s $B/layanan/1/tanggal                          #    strip tanggal 7 hari
curl -s $B/jadwal/1/slot                              #    jam kunjungan + sisa kuota

curl -s -X POST $B/pendaftaran -H 'Content-Type: application/json' -d '{
  "id_slot": 1, "jenis_pendaftaran": "pasien_lama", "persetujuan": true,
  "pasien": {"nomor_rekam_medis": "RM-004218", "tanggal_lahir": "1997-05-14"}
}'                                                    # 4. Daftar -> kode SLN-ddmmyy-001, antrian A-001, qr_payload

curl -s "$B/pendaftaran/SLN-051226-001?tanggal_lahir=1997-05-14"   # e-ticket + posisi antrian
curl -s -X POST "$B/pendaftaran/SLN-051226-001/batal" -H 'Content-Type: application/json' \
     -d '{"tanggal_lahir":"1997-05-14"}'              # batal (hanya saat antrian masih Menunggu)

# --- Resepsionis ---
TOKEN=$(curl -s -X POST $B/pegawai/login -H 'Content-Type: application/json' \
  -d '{"nama_pengguna":"nadia","password":"password"}' | php -r 'echo json_decode(stream_get_contents(STDIN))->token;')
H="Authorization: Bearer $TOKEN"

curl -s -H "$H" $B/resepsionis/dashboard                          # Operasional hari ini
curl -s -H "$H" "$B/resepsionis/antrian?q=Alya&urut=prioritas"    # Antrian hari ini
curl -s -H "$H" "$B/resepsionis/pendaftaran/cari?q=SLN-051226-001" # Validasi & check-in: cari
curl -s -X POST -H "$H" -H 'Content-Type: application/json' $B/resepsionis/pendaftaran/1/validasi \
  -d '{"identitas_sesuai":true,"kunjungan_sesuai":true,"bpjs_aktif":true}'
curl -s -X POST -H "$H" $B/resepsionis/antrian/1/panggil          # Panggil
curl -s -X POST -H "$H" $B/resepsionis/antrian/1/panggil-ulang
curl -s -X POST -H "$H" $B/resepsionis/antrian/1/lewati
curl -s -X PATCH -H "$H" -H 'Content-Type: application/json' $B/resepsionis/antrian/1/status \
  -d '{"status":"sedang_diperiksa"}'                              # lalu "selesai"; "dibatalkan" butuh "konfirmasi":true
curl -s -X POST -H "$H" $B/resepsionis/layanan/1/panggil-berikutnya
curl -s -H "$H" "$B/resepsionis/pasien?q=Alya"                    # Data pasien (NIK/BPJS disamarkan)
curl -s -H "$H" $B/resepsionis/jadwal                             # Jadwal dokter + pemakaian kuota
```

Tanggal pada kode (`051226`) mengikuti hari kunjungan; sesuaikan dengan tanggal Anda mencoba.
Data demo: pasien lama `RM-004218` (lahir 1997-05-14, ada BPJS), `RM-003102` (1985-02-10), `RM-002187` (1990-08-21).

## Peta layar → endpoint

| Layar desain | Endpoint |
|---|---|
| Pilih Layanan | `GET /layanan` |
| Jadwal Dokter (dokter, tanggal, jam) | `GET /layanan/{id}/dokter`, `/tanggal`, `GET /jadwal/{id}/slot` |
| Data Pasien + Konfirmasi + E-Ticket | `POST /pendaftaran` |
| Antrian aktif / E-ticket | `GET /pendaftaran/{kode}?tanggal_lahir=` |
| Operasional hari ini | `GET /resepsionis/dashboard`, `GET /resepsionis/antrian` |
| Kelola antrian terpilih | `POST .../panggil`, `/panggil-ulang`, `/lewati`, `PATCH .../status` |
| Validasi & check-in | `GET /resepsionis/pendaftaran/cari`, `POST .../validasi` |
| Data pasien / Jadwal dokter | `GET /resepsionis/pasien[/{id}]`, `GET /resepsionis/jadwal` |

## Aturan bisnis yang diterapkan

- **Status pendaftaran ≠ status antrian** (sesuai catatan di desain). Pendaftaran: `terdaftar → tervalidasi → selesai | dibatalkan`.
  Antrian: `menunggu → dipanggil → sedang_diperiksa → selesai`, `dibatalkan` dari status non-final; `dipanggil → menunggu` (lewati).
- **Pasien harus check-in (tervalidasi) sebelum dipanggil.** Ini keputusan saya; hapus pengecekan `BELUM_CHECKIN` di `AntrianService` bila tidak diinginkan.
- Nomor antrian dihitung **per poli per hari** (`A-018`), kode pendaftaran per hari (`SLN-221026-018`), lewat penghitung atomik (`nomor_urut_harian`).
- Kuota per slot dicek di dalam transaksi dengan `lockForUpdate` (di SQLite penguncian baris tidak ada; untuk produksi pakai MySQL/PostgreSQL). Pembatalan mengembalikan kuota.
- Satu pasien tidak bisa mendaftar dua kali di poli & tanggal yang sama (kecuali yang sebelumnya dibatalkan).
- Pembatalan oleh petugas wajib `konfirmasi: true`. Pasien hanya bisa membatalkan selama status `menunggu`.
- Memulai pemeriksaan membuat `encounter` (`in-progress`); selesai menutupnya, dan `appointment` menjadi `fulfilled`.
- Setiap perubahan status antrian dicatat di `riwayat_antrian` (beserta petugasnya).
- NIK dan BPJS tidak pernah dikirim utuh ke klien (`3273 •••• •••• 0218`). Endpoint pegawai memakai Sanctum + izin per modul (`custom_access_permissions`).
- Login dibatasi 10 percobaan/menit, pendaftaran publik 20/menit.

## Penyimpangan dari ERD (kolom/tabel tambahan, karena dibutuhkan desain)

| Tabel | Tambahan | Alasan |
|---|---|---|
| `patient` | `nik`, `nomor_bpjs` | layar Validasi menampilkan NIK & BPJS |
| `slot` | `kuota` | "4 kuota tersedia" / "Kuota penuh" |
| `healthcare_service` | `prefix_antrian` | huruf nomor antrian per poli (A/B/C) |
| `pendaftaran` | `waktu_checkin`, `divalidasi_oleh` | "Check-in 08.42 WIB", "Diverifikasi oleh Nadia Safitri" |
| `antrian` | `dilewati_pada` | tombol Lewati (status tetap Menunggu) |
| baru: `nomor_urut_harian` | — | penomoran atomik |

Nilai `enum` tidak tertulis di ERD; saya menentukannya (lihat migrasi). `riwayat_antrian.diubah_oleh` memakai bigint agar cocok dengan `users_pegawai.id_users_pegawai`.

## Cakupan & batasan

- Hanya tabel yang dipakai alur pendaftaran/antrian yang dibuat: `organization, location, practitioner, practitioner_role, healthcare_service, users_pegawai, custom_access_permissions, patient, schedule, slot, appointment, pendaftaran, antrian, riwayat_antrian, encounter`.
  Tabel klinis lain di ERD (observation, medication, claim, invoice, dst.) sengaja belum dibuat.
- Tidak ada login pasien: e-ticket diakses dengan kode pendaftaran + tanggal lahir. Layar "Riwayat kunjungan" & "Profil pasien" versi pasien belum ada endpoint-nya.
- Desain menampilkan jam praktik & nama dokter yang tidak konsisten antar layar (mis. dua dokter umum 13.00–16.00, "dr./drg. Maya Santoso"); data seed saya susun sendiri di `config/salina.php` dan `SalinaSeeder`.
- Kata sandi demo `password` hanya untuk pengembangan. Ganti sebelum dipakai di luar lokal.
- Notifikasi WhatsApp/email, QR image, dan pembaruan real-time (WebSocket) belum ada; `qr_payload` berisi kode pendaftaran untuk dirender klien.
