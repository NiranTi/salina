<?php

namespace Database\Seeders;

use App\Models\CustomAccessPermission;
use App\Models\HealthcareService;
use App\Models\Location;
use App\Models\Organization;
use App\Models\Patient;
use App\Models\Practitioner;
use App\Models\PractitionerRole;
use App\Models\UserPegawai;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class SalinaSeeder extends Seeder
{
    public function run(): void
    {
        $org = Organization::firstOrCreate(['nama_organisasi' => 'Klinik Salina'], [
            'jenis_organisasi' => 'Klinik', 'telepon' => '0227301122', 'email' => 'info@salina.test',
            'alamat' => 'Bandung', 'status' => 'aktif',
        ]);

        $lokasi = [];
        foreach (['Ruang periksa 1', 'Ruang periksa 2', 'Ruang periksa 3'] as $nama) {
            $lokasi[$nama] = Location::firstOrCreate(['nama_lokasi' => $nama, 'id_organization' => $org->id_organization], [
                'jenis_lokasi' => 'Ruang periksa', 'status' => 'aktif', 'alamat' => 'Klinik Salina',
            ]);
        }

        $layanan = [
            ['Poli umum', 'A', 'Ruang periksa 1', 'Pemeriksaan kesehatan, konsultasi keluhan harian, dan perawatan umum.'],
            ['Poli gigi', 'B', 'Ruang periksa 2', 'Pemeriksaan kesehatan gigi dan mulut serta konsultasi perawatan kesehatan gigi.'],
            ['Kesehatan ibu & anak', 'C', 'Ruang periksa 3', 'Konsultasi kehamilan, tumbuh kembang, dan kesehatan keluarga.'],
        ];
        foreach ($layanan as [$nama, $prefix, $ruang, $deskripsi]) {
            HealthcareService::firstOrCreate(['nama_layanan' => $nama], [
                'id_organization' => $org->id_organization,
                'id_location' => $lokasi[$ruang]->id_location,
                'kategori' => 'Rawat jalan',
                'deskripsi' => $deskripsi,
                'status' => 'aktif',
                'prefix_antrian' => $prefix,
            ]);
        }

        $dokter = [
            ['dr. Dini Rahayu', 'Dini', 'Rahayu', 'perempuan', 'Dokter umum', 'Ruang periksa 1'],
            ['dr. Bagas Prakoso', 'Bagas', 'Prakoso', 'laki-laki', 'Dokter umum', 'Ruang periksa 1'],
            ['drg. Maya Santoso', 'Maya', 'Santoso', 'perempuan', 'Dokter gigi', 'Ruang periksa 2'],
            ['dr. Sinta Maharani, Sp.OG', 'Sinta', 'Maharani', 'perempuan', 'Kebidanan dan kandungan', 'Ruang periksa 3'],
        ];
        $praktisi = [];
        foreach ($dokter as [$lengkap, $depan, $belakang, $jk, $spesialis, $ruang]) {
            $praktisi[$lengkap] = Practitioner::firstOrCreate(['nama_lengkap' => $lengkap], [
                'nama_depan' => $depan, 'nama_belakang' => $belakang, 'jenis_kelamin' => $jk, 'status' => 'aktif',
            ]);
            PractitionerRole::firstOrCreate(['id_practitioner' => $praktisi[$lengkap]->id_practitioner], [
                'id_organization' => $org->id_organization,
                'id_location' => $lokasi[$ruang]->id_location,
                'spesialisasi' => $spesialis, 'kode_profesi' => 'dokter', 'status' => 'aktif',
            ]);
        }

        // Akun pegawai. Kata sandi awal diambil dari env SEED_PASSWORD.
        // Lokal: bila kosong dipakai "password". Production: bila kosong dibuat acak dan ditampilkan SEKALI di log.
        $sandi = env('SEED_PASSWORD');
        if (! $sandi) {
            if (app()->environment('production')) {
                $sandi = Str::random(16);
                $this->command?->warn("SEED_PASSWORD kosong. Kata sandi awal akun nadia & admin: {$sandi}  (catat sekarang, tidak ditampilkan lagi)");
            } else {
                $sandi = 'password';
            }
        }
        $semuaIzin = [
            ['antrian.lihat', 'Lihat antrian', 'antrian', 'baca'],
            ['antrian.kelola', 'Kelola antrian', 'antrian', 'tulis'],
            ['pendaftaran.validasi', 'Validasi & check-in', 'pendaftaran', 'tulis'],
            ['pasien.lihat', 'Lihat data pasien', 'pasien', 'baca'],
            ['pasien.kelola', 'Tambah & ubah data pasien', 'pasien', 'tulis'],
            ['jadwal.lihat', 'Lihat jadwal dokter', 'jadwal', 'baca'],
        ];
        $pegawai = [
            ['nadia', 'nadia@salina.test', 'resepsionis', true],
            ['admin', 'admin@salina.test', 'admin', false],
        ];
        foreach ($pegawai as [$nama, $email, $jabatan, $beriIzin]) {
            $user = UserPegawai::firstOrCreate(['nama_pengguna' => $nama], [
                'email' => $email, 'password_hash' => Hash::make($sandi),
                'jabatan' => $jabatan, 'status_akun' => 'aktif',
            ]);
            if ($beriIzin) {
                foreach ($semuaIzin as [$kode, $label, $modul, $jenis]) {
                    CustomAccessPermission::firstOrCreate(
                        ['id_users_pegawai' => $user->id_users_pegawai, 'kode_permission' => $kode],
                        ['nama_permission' => $label, 'modul' => $modul, 'jenis_akses' => $jenis]
                    );
                }
            }
        }

        // Pasien lama contoh (untuk mencoba pendaftaran "Pasien lama").
        // Lokal: otomatis. Production: hanya bila SEED_DEMO_PASIEN=true.
        if (! filter_var(env('SEED_DEMO_PASIEN', ! app()->environment('production')), FILTER_VALIDATE_BOOLEAN)) {
            return;
        }
        $pasien = [
            ['RM-004218', 'Alya', 'Rahmawati', 'perempuan', '1997-05-14', '081234567890', '3273051405970218', '0001234567218'],
            ['RM-003102', 'Budi', 'Santoso', 'laki-laki', '1985-02-10', '081300000102', null, null],
            ['RM-002187', 'Siti', 'Nurhayati', 'perempuan', '1990-08-21', '081300000187', null, '0002345678901'],
        ];
        foreach ($pasien as [$rm, $depan, $belakang, $jk, $lahir, $telp, $nik, $bpjs]) {
            Patient::firstOrCreate(['nomor_rekam_medis' => $rm], [
                'nama_depan' => $depan, 'nama_belakang' => $belakang, 'nama_lengkap' => "$depan $belakang",
                'jenis_kelamin' => $jk, 'tanggal_lahir' => $lahir, 'nomor_telepon' => $telp,
                'alamat' => 'Jl. Melati No. 12, Bandung', 'nik' => $nik, 'nomor_bpjs' => $bpjs, 'status' => 'aktif',
            ]);
        }
    }
}
