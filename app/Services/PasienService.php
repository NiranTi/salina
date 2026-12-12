<?php

namespace App\Services;

use App\Models\Patient;

class PasienService
{
    public function __construct(private NomorService $nomor)
    {
    }

    /** Membuat pasien baru + nomor rekam medis berikutnya. Panggil di dalam transaksi. */
    public function buat(array $p): Patient
    {
        $nama = trim(preg_replace('/\s+/', ' ', $p['nama_lengkap']));
        $bagian = explode(' ', $nama, 2);

        do {
            $rm = 'RM-'.str_pad($this->nomor->berikut('rekam_medis'), 6, '0', STR_PAD_LEFT);
        } while (Patient::where('nomor_rekam_medis', $rm)->exists());

        return Patient::create([
            'nomor_rekam_medis' => $rm,
            'nama_depan' => $bagian[0],
            'nama_belakang' => $bagian[1] ?? null,
            'nama_lengkap' => $nama,
            'jenis_kelamin' => $p['jenis_kelamin'],
            'tanggal_lahir' => $p['tanggal_lahir'],
            'nomor_telepon' => $p['nomor_telepon'],
            'email' => $p['email'] ?? null,
            'alamat' => $p['alamat'] ?? null,
            'nik' => $p['nik'] ?? null,
            'nomor_bpjs' => $p['nomor_bpjs'] ?? null,
            'status' => 'aktif',
        ]);
    }

    /** Memperbarui data pasien; kolom yang tidak dikirim tetap. Nama dipecah ulang bila berubah. */
    public function ubah(Patient $pasien, array $p): Patient
    {
        if (isset($p['nama_lengkap'])) {
            $nama = trim(preg_replace('/\s+/', ' ', $p['nama_lengkap']));
            $bagian = explode(' ', $nama, 2);
            $p['nama_lengkap'] = $nama;
            $p['nama_depan'] = $bagian[0];
            $p['nama_belakang'] = $bagian[1] ?? null;
        }

        $pasien->fill(array_intersect_key($p, array_flip([
            'nama_lengkap', 'nama_depan', 'nama_belakang', 'jenis_kelamin', 'tanggal_lahir', 'nomor_telepon',
            'email', 'alamat', 'nik', 'nomor_bpjs',
        ])))->save();

        return $pasien->refresh();
    }

    /** Ringkasan identitas yang aman dikirim ke pasien itu sendiri. */
    public function profil(Patient $p): array
    {
        return [
            'id_pasien' => $p->id_pasien,
            'nomor_rekam_medis' => $p->nomor_rekam_medis,
            'nama_lengkap' => $p->nama_lengkap,
            'jenis_kelamin' => $p->jenis_kelamin,
            'tanggal_lahir' => $p->tanggal_lahir,
            'usia' => $p->usia,
            'nik_samar' => $p->nik_samar,
            'bpjs_samar' => $p->bpjs_samar,
            'punya_bpjs' => (bool) $p->nomor_bpjs,
            'nomor_telepon' => $p->nomor_telepon,
            'email' => $p->email,
            'alamat' => $p->alamat,
        ];
    }
}
