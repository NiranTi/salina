<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Template jadwal praktik mingguan (menggantikan config/salina.php).
 * Dibaca oleh `php artisan salina:generate-jadwal` untuk membuat baris `schedule` + `slot` tiap hari.
 * Tambahan di luar ERD.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('jadwal_praktik', function (Blueprint $t) {
            $t->id('id_jadwal_praktik');
            $t->unsignedBigInteger('id_practitioner');
            $t->unsignedBigInteger('id_healthcare_service');
            $t->unsignedBigInteger('id_location')->nullable();
            $t->unsignedTinyInteger('hari');                 // ISO: 1 = Senin ... 7 = Minggu
            $t->time('waktu_mulai');
            $t->time('waktu_selesai');
            $t->unsignedSmallInteger('durasi_menit')->default(30);
            $t->unsignedSmallInteger('kuota_per_slot')->default(5);
            $t->enum('status', ['aktif', 'nonaktif'])->default('aktif');
            $t->timestamps();

            $t->unique(['id_practitioner', 'id_healthcare_service', 'hari', 'waktu_mulai'], 'uk_jadwal_praktik');
            $t->foreign('id_practitioner')->references('id_practitioner')->on('practitioner')->cascadeOnDelete();
            $t->foreign('id_healthcare_service')->references('id_healthcare_service')->on('healthcare_service')->cascadeOnDelete();
            $t->foreign('id_location')->references('id_location')->on('location')->nullOnDelete();
        });

        $this->isiDariJadwalYangAda();
    }

    /**
     * Database yang sudah berjalan (jadwal dibuat dari template lama): turunkan template mingguan
     * dari baris `schedule` + `slot` yang ada, supaya jadwal tidak berhenti terbit setelah update.
     * Database baru/kosong: tidak ada yang disalin.
     */
    private function isiDariJadwalYangAda(): void
    {
        $baris = DB::table('schedule as s')
            ->whereNotNull('s.id_healthcare_service')
            ->where('s.tanggal', '>=', now()->subDays(60)->toDateString())
            ->orderByDesc('s.tanggal')
            ->get(['s.id_jadwal', 's.id_practitioner', 's.id_healthcare_service', 's.id_location', 's.tanggal', 's.waktu_mulai', 's.waktu_selesai']);

        $sudah = [];
        foreach ($baris as $b) {
            $hari = (int) date('N', strtotime($b->tanggal));
            $kunci = implode('|', [$b->id_practitioner, $b->id_healthcare_service, $hari, $b->waktu_mulai]);
            if (isset($sudah[$kunci])) {
                continue;
            }
            $sudah[$kunci] = true;

            $slot = DB::table('slot')->where('id_jadwal', $b->id_jadwal)->orderBy('waktu_mulai')->get(['waktu_mulai', 'waktu_selesai', 'kuota']);
            $durasi = 30;
            if ($slot->isNotEmpty()) {
                $durasi = max(5, (int) round((strtotime($slot[0]->waktu_selesai) - strtotime($slot[0]->waktu_mulai)) / 60));
            }

            DB::table('jadwal_praktik')->insert([
                'id_practitioner' => $b->id_practitioner,
                'id_healthcare_service' => $b->id_healthcare_service,
                'id_location' => $b->id_location,
                'hari' => $hari,
                'waktu_mulai' => $b->waktu_mulai,
                'waktu_selesai' => $b->waktu_selesai,
                'durasi_menit' => $durasi,
                'kuota_per_slot' => $slot->isNotEmpty() ? (int) $slot[0]->kuota : 5,
                'status' => 'aktif',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('jadwal_praktik');
    }
};
