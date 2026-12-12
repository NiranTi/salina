<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Tambahan di luar ERD: pengajuan perubahan data dari halaman Profil pasien.
        Schema::create('permintaan_perubahan_data', function (Blueprint $t) {
            $t->id('id_permintaan');
            $t->unsignedInteger('id_pasien');
            $t->text('pesan');
            $t->enum('status', ['menunggu', 'selesai'])->default('menunggu');
            $t->dateTime('created_at')->nullable();
            $t->unsignedBigInteger('diproses_oleh')->nullable();
            $t->dateTime('diproses_pada')->nullable();
            $t->index(['id_pasien', 'status']);
            $t->foreign('id_pasien')->references('id_pasien')->on('patient')->cascadeOnDelete();
            $t->foreign('diproses_oleh')->references('id_users_pegawai')->on('users_pegawai')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('permintaan_perubahan_data');
    }
};
