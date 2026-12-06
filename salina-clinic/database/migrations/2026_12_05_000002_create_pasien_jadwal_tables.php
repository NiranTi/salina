<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('patient', function (Blueprint $t) {
            $t->increments('id_pasien');
            $t->string('fhir_id', 100)->nullable()->unique();
            $t->string('nomor_rekam_medis', 50)->unique();
            $t->string('nama_depan', 100);
            $t->string('nama_belakang', 100)->nullable();
            $t->string('nama_lengkap', 200)->index();
            $t->enum('jenis_kelamin', ['laki-laki', 'perempuan']);
            $t->date('tanggal_lahir');
            $t->string('nomor_telepon', 30)->index();
            $t->string('email', 100)->nullable();
            $t->text('alamat')->nullable();
            $t->string('golongan_darah', 5)->nullable();
            $t->enum('status', ['aktif', 'nonaktif'])->default('aktif');
            // Tambahan di luar ERD (dibutuhkan layar validasi & check-in)
            $t->string('nik', 16)->nullable()->unique();
            $t->string('nomor_bpjs', 13)->nullable();
            $t->dateTime('created_at')->nullable();
            $t->dateTime('updated_at')->nullable();
        });

        Schema::create('schedule', function (Blueprint $t) {
            $t->increments('id_jadwal');
            $t->string('fhir_id', 100)->nullable()->unique();
            $t->unsignedBigInteger('id_practitioner');
            $t->unsignedBigInteger('id_location');
            $t->unsignedBigInteger('id_healthcare_service');
            $t->date('tanggal');
            $t->time('waktu_mulai');
            $t->time('waktu_selesai');
            $t->enum('status', ['aktif', 'nonaktif'])->default('aktif');
            $t->dateTime('created_at')->nullable();
            $t->unique(['id_practitioner', 'tanggal', 'waktu_mulai']);
            $t->index(['id_healthcare_service', 'tanggal']);
            $t->foreign('id_practitioner')->references('id_practitioner')->on('practitioner');
            $t->foreign('id_location')->references('id_location')->on('location');
            $t->foreign('id_healthcare_service')->references('id_healthcare_service')->on('healthcare_service');
        });

        Schema::create('slot', function (Blueprint $t) {
            $t->id('id_slot');
            $t->string('fhir_id', 100)->nullable()->unique();
            $t->unsignedInteger('id_jadwal');
            $t->dateTime('waktu_mulai');
            $t->dateTime('waktu_selesai');
            $t->enum('status', ['tersedia', 'penuh', 'tutup'])->default('tersedia');
            // Tambahan di luar ERD: kapasitas pendaftar per slot ("4 kuota tersedia")
            $t->unsignedSmallInteger('kuota')->default(5);
            $t->index(['id_jadwal', 'waktu_mulai']);
            $t->foreign('id_jadwal')->references('id_jadwal')->on('schedule')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('slot');
        Schema::dropIfExists('schedule');
        Schema::dropIfExists('patient');
    }
};
