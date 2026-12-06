<?php

namespace App\Console\Commands;

use App\Models\HealthcareService;
use App\Models\Location;
use App\Models\Practitioner;
use App\Models\Schedule;
use App\Models\Slot;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class GenerateJadwal extends Command
{
    protected $signature = 'salina:generate-jadwal {--hari=14 : Jumlah hari ke depan (termasuk hari ini)}';
    protected $description = 'Membuat jadwal dokter dan slot kunjungan dari config/salina.php (idempoten).';

    public function handle(): int
    {
        $hari = max(1, (int) $this->option('hari'));
        $dibuat = 0;

        for ($i = 0; $i < $hari; $i++) {
            $tanggal = Carbon::today()->addDays($i);

            foreach (config('salina.template_jadwal') as $t) {
                if (! in_array($tanggal->dayOfWeekIso, $t['hari'], true)) {
                    continue;
                }

                $dokter = Practitioner::where('nama_lengkap', $t['dokter'])->first();
                $layanan = HealthcareService::where('nama_layanan', $t['layanan'])->first();
                $lokasi = Location::where('nama_lokasi', $t['lokasi'])->first();
                if (! $dokter || ! $layanan || ! $lokasi) {
                    $this->warn("Lewati {$t['dokter']} / {$t['layanan']}: data master belum ada (jalankan db:seed).");
                    continue;
                }

                DB::transaction(function () use ($t, $tanggal, $dokter, $layanan, $lokasi, &$dibuat) {
                    $jadwal = Schedule::firstOrCreate(
                        [
                            'id_practitioner' => $dokter->id_practitioner,
                            'tanggal' => $tanggal->toDateString(),
                            'waktu_mulai' => $t['mulai'].':00',
                        ],
                        [
                            'id_location' => $lokasi->id_location,
                            'id_healthcare_service' => $layanan->id_healthcare_service,
                            'waktu_selesai' => $t['selesai'].':00',
                            'status' => 'aktif',
                        ]
                    );

                    if (! $jadwal->wasRecentlyCreated) {
                        return;
                    }

                    $dibuat++;
                    $mulai = Carbon::parse($tanggal->toDateString().' '.$t['mulai']);
                    $akhir = Carbon::parse($tanggal->toDateString().' '.$t['selesai']);

                    while ($mulai->lt($akhir)) {
                        $selesai = $mulai->copy()->addMinutes($t['durasi']);
                        if ($selesai->gt($akhir)) {
                            break;
                        }
                        Slot::create([
                            'id_jadwal' => $jadwal->id_jadwal,
                            'waktu_mulai' => $mulai,
                            'waktu_selesai' => $selesai,
                            'status' => 'tersedia',
                            'kuota' => $t['kuota'] ?? config('salina.kuota_default'),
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
