<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Patient extends Model
{
    protected $table = 'patient';
    protected $primaryKey = 'id_pasien';
    protected $guarded = [];

    public function pendaftaran()
    {
        return $this->hasMany(Pendaftaran::class, 'id_pasien', 'id_pasien');
    }

    /** 3273 •••• •••• 0218 */
    public function getNikSamarAttribute(): ?string
    {
        return $this->nik ? substr($this->nik, 0, 4).' •••• •••• '.substr($this->nik, -4) : null;
    }

    /** 0001 •••• ••218 */
    public function getBpjsSamarAttribute(): ?string
    {
        return $this->nomor_bpjs ? substr($this->nomor_bpjs, 0, 4).' •••• ••'.substr($this->nomor_bpjs, -3) : null;
    }
}
