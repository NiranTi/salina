<?php

namespace Database\Seeders;

use App\Models\HealthcareService;
use App\Models\JadwalPraktik;
use App\Models\Location;
use App\Models\Organization;
use App\Models\Patient;
use App\Models\Practitioner;
use App\Models\PractitionerRole;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Artisan;

/**
 * DATA CONTOH untuk pengujian otomatis dan percobaan lokal saja.
 * TIDAK dipanggil oleh DatabaseSeeder dan tidak dijalankan saat deploy.
 * Lokal: php artisan db:seed --class=DemoSeeder
 */
class DemoSeeder extends Seeder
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

        $template = [
            ['dr. Dini Rahayu', 'Poli umum', [1, 2, 3, 4, 5, 6], '09:00', '12:00', 30, 5],
            ['dr. Bagas Prakoso', 'Poli umum', [1, 2, 3, 4, 5, 6], '13:00', '16:00', 30, 5],
            ['drg. Maya Santoso', 'Poli gigi', [1, 2, 3, 4, 5, 6], '08:00', '12:00', 30, 4],
            ['dr. Sinta Maharani, Sp.OG', 'Kesehatan ibu & anak', [1, 2, 3, 4, 5], '08:00', '12:00', 30, 4],
        ];
        foreach ($template as [$nama, $poli, $hari, $mulai, $selesai, $durasi, $kuota]) {
            foreach ($hari as $h) {
                JadwalPraktik::firstOrCreate(
                    [
                        'id_practitioner' => $praktisi[$nama]->id_practitioner,
                        'id_healthcare_service' => HealthcareService::where('nama_layanan', $poli)->value('id_healthcare_service'),
                        'hari' => $h,
                        'waktu_mulai' => $mulai.':00',
                    ],
                    ['waktu_selesai' => $selesai.':00', 'durasi_menit' => $durasi, 'kuota_per_slot' => $kuota, 'status' => 'aktif']
                );
            }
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

        Artisan::call('salina:generate-jadwal', ['--hari' => 14]);
    }
}
