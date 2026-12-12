<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Pengajuan perubahan data oleh pasien (halaman Profil pasien -> "Ajukan perubahan"). */
class PermintaanPerubahanData extends Model
{
    const UPDATED_AT = null;

    protected $table = 'permintaan_perubahan_data';
    protected $primaryKey = 'id_permintaan';
    protected $guarded = [];
    protected $casts = ['created_at' => 'datetime', 'diproses_pada' => 'datetime'];

    public function pasien()
    {
        return $this->belongsTo(Patient::class, 'id_pasien', 'id_pasien');
    }
}
