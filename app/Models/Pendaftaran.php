<?php

namespace App\Models;

use App\Support\StatusPendaftaran;
use Illuminate\Database\Eloquent\Model;

class Pendaftaran extends Model
{
    const RELASI = [
        'pasien',
        'appointment',
        'antrian',
        'jadwal.healthcareService',
        'jadwal.practitioner',
        'jadwal.location',
        'pemvalidasi',
    ];

    public $timestamps = false;
    protected $table = 'pendaftaran';
    protected $primaryKey = 'id_pendaftaran';
    protected $guarded = [];
    protected $casts = [
        'status_pendaftaran' => StatusPendaftaran::class,
        'waktu_daftar' => 'datetime',
        'waktu_batal' => 'datetime',
        'waktu_checkin' => 'datetime',
    ];

    public function pasien()
    {
        return $this->belongsTo(Patient::class, 'id_pasien', 'id_pasien');
    }

    public function jadwal()
    {
        return $this->belongsTo(Schedule::class, 'id_jadwal', 'id_jadwal');
    }

    public function appointment()
    {
        return $this->belongsTo(Appointment::class, 'id_appointment', 'id_appointment');
    }

    public function antrian()
    {
        return $this->hasOne(Antrian::class, 'id_pendaftaran', 'id_pendaftaran');
    }

    public function pemvalidasi()
    {
        return $this->belongsTo(UserPegawai::class, 'divalidasi_oleh', 'id_users_pegawai');
    }
}
