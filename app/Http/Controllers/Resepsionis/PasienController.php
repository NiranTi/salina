<?php

namespace App\Http\Controllers\Resepsionis;

use App\Http\Controllers\Controller;
use App\Models\Patient;
use Illuminate\Http\Request;

class PasienController extends Controller
{
    /** "Data pasien": pencarian nama (sebagian) atau NIK / no. RM (persis). NIK & BPJS disamarkan. */
    public function index(Request $request)
    {
        $d = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'per_page' => ['nullable', 'integer', 'between:1,100'],
        ]);

        $hasil = Patient::query()
            ->when($d['q'] ?? null, fn ($q, $v) => $q->where(fn ($w) => $w
                ->where('nama_lengkap', 'like', "%{$v}%")
                ->orWhere('nomor_rekam_medis', $v)
                ->orWhere('nik', $v)))
            ->orderBy('nama_lengkap')
            ->paginate($d['per_page'] ?? 20)->withQueryString();

        $hasil->getCollection()->transform(fn (Patient $p) => $this->ringkas($p));

        return response()->json($hasil);
    }

    public function show(Patient $pasien)
    {
        $riwayat = $pasien->pendaftaran()
            ->with(['jadwal.healthcareService', 'jadwal.practitioner', 'antrian'])
            ->orderByDesc('tanggal_kunjungan')->orderByDesc('id_pendaftaran')->limit(20)->get()
            ->map(fn ($p) => [
                'kode_pendaftaran' => $p->kode_pendaftaran,
                'tanggal_kunjungan' => $p->tanggal_kunjungan,
                'layanan' => $p->jadwal->healthcareService->nama_layanan,
                'dokter' => $p->jadwal->practitioner->nama_lengkap,
                'kode_antrian' => $p->antrian?->kode_antrian,
                'status_pendaftaran' => $p->status_pendaftaran->toArray(),
            ]);

        return response()->json(['data' => $this->ringkas($pasien) + [
            'email' => $pasien->email,
            'alamat' => $pasien->alamat,
            'golongan_darah' => $pasien->golongan_darah,
            'riwayat_kunjungan' => $riwayat,
        ]]);
    }

    private function ringkas(Patient $p): array
    {
        return [
            'id_pasien' => $p->id_pasien,
            'nomor_rekam_medis' => $p->nomor_rekam_medis,
            'nama_lengkap' => $p->nama_lengkap,
            'jenis_kelamin' => $p->jenis_kelamin,
            'tanggal_lahir' => $p->tanggal_lahir,
            'nomor_telepon' => $p->nomor_telepon,
            'nik_samar' => $p->nik_samar,
            'bpjs_samar' => $p->bpjs_samar,
            'status' => $p->status,
        ];
    }
}
