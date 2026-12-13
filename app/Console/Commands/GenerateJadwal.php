<?php

namespace App\Console\Commands;

use App\Models\JadwalPraktik;
use App\Models\Schedule;
use App\Models\Slot;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class GenerateJadwal extends Command
{
    protected $signature = 'salina:generate-jadwal {--hari=14 : Jumlah hari ke depan (termasuk hari ini)}';
    protected $description = 'Membuat jadwal dokter dan slot kunjungan dari tabel jadwal_praktik (idempoten).';

    public function handle(): int
    {
        $hari = max(1, (int) $this->option('hari'));
        $dibuat = 0;

        $template = JadwalPraktik::with(['practitioner', 'healthcareService'])
            ->where('status', 'aktif')->get()
            ->filter(fn ($t) => $t->practitioner?->status === 'aktif' && $t->healthcareService?->status === 'aktif');

        if ($template->isEmpty()) {
            $this->warn('Belum ada template di tabel jadwal_praktik (atau dokter/layanan tidak aktif). Tidak ada jadwal dibuat.');

            return self::SUCCESS;
        }

        for ($i = 0; $i < $hari; $i++) {
            $tanggal = Carbon::today()->addDays($i);

            foreach ($template->where('hari', $tanggal->dayOfWeekIso) as $t) {
                $dokter = $t->practitioner;
                $layanan = $t->healthcareService;
                $idLokasi = $t->id_location ?? $layanan->id_location;
                $mulaiJam = substr($t->waktu_mulai, 0, 5);
                $selesaiJam = substr($t->waktu_selesai, 0, 5);

                DB::transaction(function () use ($t, $tanggal, $dokter, $layanan, $idLokasi, $mulaiJam, $selesaiJam, &$dibuat) {
                    $jadwal = Schedule::firstOrCreate(
                        [
                            'id_practitioner' => $dokter->id_practitioner,
                            'tanggal' => $tanggal->toDateString(),
                            'waktu_mulai' => $mulaiJam.':00',
                        ],
                        [
                            'id_location' => $idLokasi,
                            'id_healthcare_service' => $layanan->id_healthcare_service,
                            'waktu_selesai' => $selesaiJam.':00',
                            'status' => 'aktif',
                        ]
                    );

                    if (! $jadwal->wasRecentlyCreated) {
                        return;
                    }

                    $dibuat++;
                    $mulai = Carbon::parse($tanggal->toDateString().' '.$mulaiJam);
                    $akhir = Carbon::parse($tanggal->toDateString().' '.$selesaiJam);

                    while ($mulai->lt($akhir)) {
                        $selesai = $mulai->copy()->addMinutes($t->durasi_menit);
                        if ($selesai->gt($akhir)) {
                            break;
                        }
                        Slot::create([
                            'id_jadwal' => $jadwal->id_jadwal,
                            'waktu_mulai' => $mulai,
                            'waktu_selesai' => $selesai,
                            'status' => 'tersedia',
                            'kuota' => $t->kuota_per_slot,
                        ]);
                        $mulai = $selesai;
                    }
                });
            }
        }

        $this->info("Jadwal baru dibuat: {$dibuat}.");

        return self::SUCCESS;
    }
}
