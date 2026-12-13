<?php

namespace Database\Seeders;

use App\Models\CustomAccessPermission;
use App\Models\UserPegawai;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Data minimum agar aplikasi bisa dipakai: akun petugas + hak aksesnya.
 * Data klinik (poli, dokter, ruangan, jadwal) TIDAK diisi di sini; isi lewat database (lihat README).
 */
class SalinaSeeder extends Seeder
{
    public function run(): void
    {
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
    }
}
