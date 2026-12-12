<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('organization', function (Blueprint $t) {
            $t->id('id_organization');
            $t->string('fhir_id', 100)->nullable()->unique();
            $t->string('nama_organisasi', 150);
            $t->string('jenis_organisasi', 100)->nullable();
            $t->string('telepon', 30)->nullable();
            $t->string('email', 100)->nullable();
            $t->text('alamat')->nullable();
            $t->enum('status', ['aktif', 'nonaktif'])->default('aktif');
            $t->dateTime('created_at')->nullable();
            $t->dateTime('updated_at')->nullable();
        });

        Schema::create('location', function (Blueprint $t) {
            $t->id('id_location');
            $t->string('fhir_id', 100)->nullable()->unique();
            $t->string('nama_lokasi', 150);
            $t->string('jenis_lokasi', 100)->nullable();
            $t->text('alamat')->nullable();
            $t->enum('status', ['aktif', 'nonaktif'])->default('aktif');
            $t->unsignedBigInteger('id_organization');
            $t->dateTime('created_at')->nullable();
            $t->foreign('id_organization')->references('id_organization')->on('organization');
        });

        Schema::create('practitioner', function (Blueprint $t) {
            $t->id('id_practitioner');
            $t->string('fhir_id', 100)->nullable()->unique();
            $t->string('nama_depan', 100);
            $t->string('nama_belakang', 100)->nullable();
            $t->string('nama_lengkap', 200);
            $t->enum('jenis_kelamin', ['laki-laki', 'perempuan'])->nullable();
            $t->date('tanggal_lahir')->nullable();
            $t->string('nomor_identitas', 50)->nullable();
            $t->string('nomor_telepon', 30)->nullable();
            $t->string('email', 100)->nullable();
            $t->enum('status', ['aktif', 'nonaktif'])->default('aktif');
            $t->dateTime('created_at')->nullable();
            $t->dateTime('updated_at')->nullable();
        });

        Schema::create('practitioner_role', function (Blueprint $t) {
            $t->id('id_practitioner_role');
            $t->unsignedBigInteger('id_practitioner');
            $t->unsignedBigInteger('id_organization');
            $t->unsignedBigInteger('id_location')->nullable();
            $t->string('spesialisasi', 150)->nullable();
            $t->string('kode_profesi', 50)->nullable();
            $t->enum('status', ['aktif', 'nonaktif'])->default('aktif');
            $t->foreign('id_practitioner')->references('id_practitioner')->on('practitioner');
            $t->foreign('id_organization')->references('id_organization')->on('organization');
            $t->foreign('id_location')->references('id_location')->on('location');
        });

        Schema::create('healthcare_service', function (Blueprint $t) {
            $t->id('id_healthcare_service');
            $t->unsignedBigInteger('id_organization');
            $t->unsignedBigInteger('id_location');
            $t->string('nama_layanan', 150);
            $t->string('kategori', 100)->nullable();
            $t->text('deskripsi')->nullable();
            $t->enum('status', ['aktif', 'nonaktif'])->default('aktif');
            // Tambahan di luar ERD: awalan nomor antrian (A, B, C ...)
            $t->string('prefix_antrian', 5)->unique();
            $t->foreign('id_organization')->references('id_organization')->on('organization');
            $t->foreign('id_location')->references('id_location')->on('location');
        });

        Schema::create('users_pegawai', function (Blueprint $t) {
            $t->id('id_users_pegawai');
            $t->unsignedBigInteger('id_practitioner')->nullable();
            $t->string('nama_pengguna', 100)->unique();
            $t->string('password_hash', 255);
            $t->string('email', 100)->unique();
            $t->string('jabatan', 100);
            $t->enum('status_akun', ['aktif', 'nonaktif', 'terkunci'])->default('aktif');
            $t->dateTime('created_at')->nullable();
            $t->foreign('id_practitioner')->references('id_practitioner')->on('practitioner');
        });

        Schema::create('custom_access_permissions', function (Blueprint $t) {
            $t->id('id_custom_access_permissions');
            $t->unsignedBigInteger('id_users_pegawai');
            $t->string('kode_permission', 100);
            $t->string('nama_permission', 150);
            $t->string('modul', 100);
            $t->string('jenis_akses', 50);
            $t->unique(['id_users_pegawai', 'kode_permission'], 'cap_pegawai_permission_unique');
            $t->foreign('id_users_pegawai')->references('id_users_pegawai')->on('users_pegawai')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        foreach (['custom_access_permissions', 'users_pegawai', 'healthcare_service', 'practitioner_role',
            'practitioner', 'location', 'organization'] as $tabel) {
            Schema::dropIfExists($tabel);
        }
    }
};
