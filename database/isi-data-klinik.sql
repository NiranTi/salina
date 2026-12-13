-- TEMPLATE mengisi data klinik langsung ke database (Railway: service MySQL -> tab Data -> Query,
-- atau klien MySQL apa pun). TIDAK dijalankan otomatis. Ganti semua nilai yang diawali "ISI_" / contoh
-- dengan data klinik Anda yang sebenarnya, lalu jalankan per bagian. Boleh diulang untuk poli/dokter lain.

-- 1) Organisasi (satu baris)
INSERT INTO organization (nama_organisasi, jenis_organisasi, telepon, email, alamat, status)
VALUES ('ISI_NAMA_KLINIK', 'Klinik', 'ISI_TELEPON', 'ISI_EMAIL', 'ISI_ALAMAT', 'aktif');
SET @org = LAST_INSERT_ID();

-- 2) Ruangan / lokasi periksa (satu baris per ruangan)
INSERT INTO location (nama_lokasi, jenis_lokasi, alamat, status, id_organization)
VALUES ('ISI_NAMA_RUANGAN', 'Ruang periksa', 'ISI_ALAMAT_RUANGAN', 'aktif', @org);
SET @ruang = LAST_INSERT_ID();

-- 3) Poli / layanan. prefix_antrian = huruf awal nomor antrian (1-5 karakter, unik per poli), mis. A, B, C
INSERT INTO healthcare_service (id_organization, id_location, nama_layanan, kategori, deskripsi, status, prefix_antrian)
VALUES (@org, @ruang, 'ISI_NAMA_POLI', 'Rawat jalan', 'ISI_DESKRIPSI_SINGKAT', 'aktif', 'X');   -- ganti dengan huruf awal antrian poli Anda
SET @poli = LAST_INSERT_ID();

-- 4) Dokter
INSERT INTO practitioner (nama_lengkap, nama_depan, nama_belakang, jenis_kelamin, status)
VALUES ('ISI_NAMA_LENGKAP_DOKTER_DENGAN_GELAR', 'ISI_NAMA_DEPAN', 'ISI_NAMA_BELAKANG', 'perempuan', 'aktif');   -- atau 'laki-laki'
SET @dokter = LAST_INSERT_ID();

INSERT INTO practitioner_role (id_practitioner, id_organization, id_location, spesialisasi, kode_profesi, status)
VALUES (@dokter, @org, @ruang, 'ISI_SPESIALISASI', 'dokter', 'aktif');

-- 5) Jadwal praktik mingguan: satu baris per hari praktik. hari: 1=Senin ... 7=Minggu
--    Slot dibuat otomatis tiap malam (dan saat aplikasi menyala) untuk 14 hari ke depan.
INSERT INTO jadwal_praktik (id_practitioner, id_healthcare_service, id_location, hari, waktu_mulai, waktu_selesai, durasi_menit, kuota_per_slot, status, created_at, updated_at) VALUES
(@dokter, @poli, @ruang, 1, '09:00:00', '12:00:00', 30, 5, 'aktif', NOW(), NOW()),
(@dokter, @poli, @ruang, 2, '09:00:00', '12:00:00', 30, 5, 'aktif', NOW(), NOW()),
(@dokter, @poli, @ruang, 3, '09:00:00', '12:00:00', 30, 5, 'aktif', NOW(), NOW());
