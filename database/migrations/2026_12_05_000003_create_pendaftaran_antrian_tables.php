<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const STATUS_ANTRIAN = ['menunggu', 'dipanggil', 'sedang_diperiksa', 'selesai', 'dibatalkan'];

    public function up(): void
    {
        Schema::create('appointment', function (Blueprint $t) {
            $t->id('id_appointment');
            $t->string('fhir_id', 100)->nullable()->unique();
            $t->unsignedInteger('id_pasien');
            $t->unsignedBigInteger('id_practitioner');
            $t->unsignedBigInteger('id_location');
            $t->unsignedBigInteger('id_slot');
            $t->unsignedBigInteger('id_healthcare_service');
            $t->date('tanggal_appointment');
            $t->dateTime('waktu_mulai');
            $t->dateTime('waktu_selesai');
            $t->enum('status', ['booked', 'arrived', 'fulfilled', 'cancelled', 'noshow'])->default('booked');
            $t->text('deskripsi')->nullable();
            $t->dateTime('created_at')->nullable();
            $t->index(['id_slot', 'status']);
            $t->foreign('id_pasien')->references('id_pasien')->on('patient');
            $t->foreign('id_practitioner')->references('id_practitioner')->on('practitioner');
            $t->foreign('id_location')->references('id_location')->on('location');
            $t->foreign('id_slot')->references('id_slot')->on('slot');
            $t->foreign('id_healthcare_service')->references('id_healthcare_service')->on('healthcare_service');
        });

        Schema::create('pendaftaran', function (Blueprint $t) {
            $t->increments('id_pendaftaran');
            $t->string('kode_pendaftaran', 30)->unique();
            $t->unsignedInteger('id_pasien');
            $t->unsignedInteger('id_jadwal');
            $t->date('tanggal_kunjungan');
            $t->enum('jenis_pendaftaran', ['pasien_baru', 'pasien_lama']);
            $t->enum('status_pendaftaran', ['terdaftar', 'tervalidasi', 'selesai', 'dibatalkan'])->default('terdaftar');
            $t->dateTime('waktu_daftar');
            $t->dateTime('waktu_batal')->nullable();
            $t->string('alasan_batal', 255)->nullable();
            $t->unsignedBigInteger('id_appointment')->nullable()->unique();
            // Tambahan di luar ERD: bukti check-in & petugas pemvalidasi
            $t->dateTime('waktu_checkin')->nullable();
            $t->unsignedBigInteger('divalidasi_oleh')->nullable();
            $t->index(['tanggal_kunjungan', 'status_pendaftaran']);
            $t->foreign('id_pasien')->references('id_pasien')->on('patient');
            $t->foreign('id_jadwal')->references('id_jadwal')->on('schedule');
            $t->foreign('id_appointment')->references('id_appointment')->on('appointment');
            $t->foreign('divalidasi_oleh')->references('id_users_pegawai')->on('users_pegawai');
        });

        Schema::create('antrian', function (Blueprint $t) {
            $t->id('id_antrian');
            $t->unsignedInteger('id_pendaftaran')->unique();
            $t->unsignedInteger('id_jadwal');
            $t->date('tanggal_antrian');
            $t->unsignedInteger('nomor_urut');
            $t->string('kode_antrian', 30);
            $t->enum('status_antrian', self::STATUS_ANTRIAN)->default('menunggu');
            $t->dateTime('waktu_ambil');
            $t->dateTime('waktu_selesai')->nullable();
            // Tambahan di luar ERD: penanda "lewati" (giliran ditunda, status tetap menunggu)
            $t->dateTime('dilewati_pada')->nullable();
            $t->unique(['kode_antrian', 'tanggal_antrian']);
            $t->index(['tanggal_antrian', 'status_antrian']);
            $t->foreign('id_pendaftaran')->references('id_pendaftaran')->on('pendaftaran');
            $t->foreign('id_jadwal')->references('id_jadwal')->on('schedule');
        });

        Schema::create('riwayat_antrian', function (Blueprint $t) {
            $t->id('id_riwayat');
            $t->unsignedBigInteger('id_antrian');
            $t->enum('status', self::STATUS_ANTRIAN);
            $t->dateTime('waktu_perubahan');
            $t->unsignedBigInteger('diubah_oleh')->nullable(); // null = pasien/sistem
            $t->foreign('id_antrian')->references('id_antrian')->on('antrian')->cascadeOnDelete();
            $t->foreign('diubah_oleh')->references('id_users_pegawai')->on('users_pegawai');
        });

        Schema::create('encounter', function (Blueprint $t) {
            $t->id('id_encounter');
            $t->string('fhir_id', 100)->nullable()->unique();
            $t->unsignedInteger('id_pasien');
            $t->unsignedBigInteger('id_practitioner');
            $t->unsignedBigInteger('id_location');
            $t->unsignedBigInteger('id_appointment');
            $t->string('status', 50);
            $t->string('jenis_encounter', 100);
            $t->dateTime('waktu_mulai')->nullable();
            $t->dateTime('waktu_selesai')->nullable();
            $t->text('alasan_kunjungan')->nullable();
            $t->foreign('id_pasien')->references('id_pasien')->on('patient');
            $t->foreign('id_practitioner')->references('id_practitioner')->on('practitioner');
            $t->foreign('id_location')->references('id_location')->on('location');
            $t->foreign('id_appointment')->references('id_appointment')->on('appointment');
        });

        // Penghitung atomik untuk kode pendaftaran, nomor antrian, dan nomor rekam medis.
        Schema::create('nomor_urut_harian', function (Blueprint $t) {
            $t->string('kunci', 100)->primary();
            $t->unsignedInteger('nilai')->default(0);
        });
    }

    public function down(): void
    {
        foreach (['nomor_urut_harian', 'encounter', 'riwayat_antrian', 'antrian', 'pendaftaran', 'appointment'] as $tabel) {
            Schema::dropIfExists($tabel);
        }
    }
};
