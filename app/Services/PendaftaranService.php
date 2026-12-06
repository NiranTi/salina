<?php

namespace App\Services;

use App\Exceptions\BisnisException;
use App\Models\Antrian;
use App\Models\Appointment;
use App\Models\Patient;
use App\Models\Pendaftaran;
use App\Models\RiwayatAntrian;
use App\Models\Schedule;
use App\Models\Slot;
use App\Models\UserPegawai;
use App\Support\StatusAntrian;
use App\Support\StatusPendaftaran;
use Illuminate\Support\Facades\DB;

class PendaftaranService
{
    public function __construct(private NomorService $nomor, private AntrianService $antrian)
    {
    }

    public function daftar(array $d): Pendaftaran
    {
        return DB::transaction(function () use ($d) {
            $slot = Slot::query()->lockForUpdate()->find($d['id_slot']);
            if (! $slot) {
                throw new BisnisException('Slot tidak ditemukan.', 404, 'SLOT_TIDAK_ADA');
            }

            $jadwal = Schedule::with(['healthcareService', 'practitioner', 'location'])->find($slot->id_jadwal);
            if (! $jadwal || $jadwal->status !== 'aktif' || $jadwal->healthcareService->status !== 'aktif'
                || $slot->status === 'tutup') {
                throw new BisnisException('Jadwal tidak tersedia.', 422, 'JADWAL_TIDAK_TERSEDIA');
            }
            if ($slot->waktu_selesai->lte(now())) {
                throw new BisnisException('Jam kunjungan ini sudah lewat. Pilih jam lain.', 422, 'SLOT_LEWAT');
            }
            if ($slot->sisaKuota() <= 0) {
                throw new BisnisException('Kuota jam kunjungan ini sudah penuh.', 409, 'KUOTA_PENUH');
            }

            $pasien = $this->tentukanPasien($d);
            $tanggal = $jadwal->tanggal;
            $layananId = $jadwal->id_healthcare_service;

            $ganda = Pendaftaran::where('id_pasien', $pasien->id_pasien)
                ->where('tanggal_kunjungan', $tanggal)
                ->where('status_pendaftaran', '!=', StatusPendaftaran::Dibatalkan->value)
                ->whereHas('jadwal', fn ($q) => $q->where('id_healthcare_service', $layananId))
                ->first();
            if ($ganda) {
                throw new BisnisException(
                    'Anda sudah terdaftar di poli ini pada tanggal tersebut.',
                    409,
                    'PENDAFTARAN_GANDA',
                    ['kode_pendaftaran' => $ganda->kode_pendaftaran]
                );
            }

            $appointment = Appointment::create([
                'id_pasien' => $pasien->id_pasien,
                'id_practitioner' => $jadwal->id_practitioner,
                'id_location' => $jadwal->id_location,
                'id_slot' => $slot->id_slot,
                'id_healthcare_service' => $layananId,
                'tanggal_appointment' => $tanggal,
                'waktu_mulai' => $slot->waktu_mulai,
                'waktu_selesai' => $slot->waktu_selesai,
                'status' => 'booked',
            ]);

            $urutDaftar = $this->nomor->berikut('pendaftaran:'.$tanggal);
            $urutAntrian = $this->nomor->berikut("antrian:{$layananId}:{$tanggal}");
            $sekarang = now();

            $pendaftaran = Pendaftaran::create([
                'kode_pendaftaran' => 'SLN-'.date('dmy', strtotime($tanggal)).'-'.str_pad($urutDaftar, 3, '0', STR_PAD_LEFT),
                'id_pasien' => $pasien->id_pasien,
                'id_jadwal' => $jadwal->id_jadwal,
                'tanggal_kunjungan' => $tanggal,
                'jenis_pendaftaran' => $d['jenis_pendaftaran'],
                'status_pendaftaran' => StatusPendaftaran::Terdaftar,
                'waktu_daftar' => $sekarang,
                'id_appointment' => $appointment->id_appointment,
            ]);

            $antrian = Antrian::create([
                'id_pendaftaran' => $pendaftaran->id_pendaftaran,
                'id_jadwal' => $jadwal->id_jadwal,
                'tanggal_antrian' => $tanggal,
                'nomor_urut' => $urutAntrian,
                'kode_antrian' => $jadwal->healthcareService->prefix_antrian.'-'.str_pad($urutAntrian, 3, '0', STR_PAD_LEFT),
                'status_antrian' => StatusAntrian::Menunggu,
                'waktu_ambil' => $sekarang,
            ]);

            RiwayatAntrian::create([
                'id_antrian' => $antrian->id_antrian,
                'status' => StatusAntrian::Menunggu->value,
                'waktu_perubahan' => $sekarang,
            ]);

            $slot->refreshStatus();

            return $pendaftaran->load(Pendaftaran::RELASI);
        });
    }

    /** Check-in petugas: mencocokkan identitas & data kunjungan. */
    public function validasi(Pendaftaran $pendaftaran, UserPegawai $petugas, array $cek): Pendaftaran
    {
        return DB::transaction(function () use ($pendaftaran, $petugas, $cek) {
            $p = Pendaftaran::with('pasien')->lockForUpdate()->findOrFail($pendaftaran->id_pendaftaran);

            if ($p->status_pendaftaran === StatusPendaftaran::Tervalidasi) {
                throw new BisnisException('Check-in sudah tercatat.', 409, 'SUDAH_CHECKIN', [
                    'waktu_checkin' => $p->waktu_checkin?->toIso8601String(),
                ]);
            }
            if ($p->status_pendaftaran !== StatusPendaftaran::Terdaftar) {
                throw new BisnisException(
                    "Pendaftaran berstatus {$p->status_pendaftaran->label()} tidak dapat divalidasi.",
                    422,
                    'STATUS_TIDAK_VALID'
                );
            }
            if ($p->tanggal_kunjungan !== now()->toDateString()) {
                throw new BisnisException('Pendaftaran ini bukan untuk kunjungan hari ini.', 422, 'BUKAN_HARI_INI');
            }
            if ($p->pasien->nomor_bpjs && ! array_key_exists('bpjs_aktif', $cek)) {
                throw new BisnisException('Konfirmasi kepesertaan BPJS (bpjs_aktif) wajib diisi.', 422, 'BPJS_WAJIB_DIKONFIRMASI');
            }
            if ($p->pasien->nomor_bpjs && $cek['bpjs_aktif'] === false) {
                throw new BisnisException(
                    'Kepesertaan BPJS tidak aktif. Perbarui data pasien atau daftarkan sebagai pasien umum.',
                    422,
                    'BPJS_TIDAK_AKTIF'
                );
            }

            $p->update([
                'status_pendaftaran' => StatusPendaftaran::Tervalidasi,
                'waktu_checkin' => now(),
                'divalidasi_oleh' => $petugas->id_users_pegawai,
            ]);
            Appointment::where('id_appointment', $p->id_appointment)->update(['status' => 'arrived']);

            return $p->load(Pendaftaran::RELASI);
        });
    }

    /** Pembatalan oleh pasien: hanya selama antrian masih menunggu. */
    public function batalkanOlehPasien(Pendaftaran $pendaftaran, ?string $alasan): Pendaftaran
    {
        $antrian = $pendaftaran->antrian;
        if (! $antrian || $antrian->status_antrian !== StatusAntrian::Menunggu) {
            throw new BisnisException(
                'Pendaftaran tidak dapat dibatalkan karena antrian sudah diproses atau ditutup.',
                422,
                'TIDAK_BISA_DIBATALKAN'
            );
        }

        $this->antrian->ubahStatus($antrian, StatusAntrian::Dibatalkan, null, true, $alasan ?: 'Dibatalkan oleh pasien');

        return $pendaftaran->fresh(Pendaftaran::RELASI);
    }

    private function tentukanPasien(array $d): Patient
    {
        $p = $d['pasien'];

        if ($d['jenis_pendaftaran'] === 'pasien_lama') {
            $pasien = Patient::where('nomor_rekam_medis', $p['nomor_rekam_medis'])
                ->where('tanggal_lahir', $p['tanggal_lahir'])
                ->where('status', 'aktif')
                ->first();
            if (! $pasien) {
                throw new BisnisException('Data pasien tidak ditemukan. Periksa nomor rekam medis dan tanggal lahir.', 404, 'PASIEN_TIDAK_DITEMUKAN');
            }

            return $pasien;
        }

        $sudahAda = Patient::query()
            ->where(function ($q) use ($p) {
                $q->where(fn ($w) => $w->whereRaw('lower(nama_lengkap) = ?', [mb_strtolower($p['nama_lengkap'])])
                    ->where('tanggal_lahir', $p['tanggal_lahir'])
                    ->where('nomor_telepon', $p['nomor_telepon']));
                if (! empty($p['nik'])) {
                    $q->orWhere('nik', $p['nik']);
                }
            })->first();
        if ($sudahAda) {
            throw new BisnisException(
                'Data Anda sudah terdaftar di Klinik Salina. Pilih "Pasien lama" dan gunakan nomor rekam medis Anda.',
                409,
                'PASIEN_SUDAH_TERDAFTAR'
            );
        }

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
}
