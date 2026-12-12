<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Laravel\Sanctum\HasApiTokens;

/** Pasien juga bisa masuk ke Ruang Pasien (token Sanctum), karena itu turunan Authenticatable. */
class Patient extends Authenticatable
{
    use HasApiTokens;

    public function getRememberTokenName(): string
    {
        return '';
    }

    protected $table = 'patient';
    protected $primaryKey = 'id_pasien';
    protected $guarded = [];

    public function permintaanPerubahan()
    {
        return $this->hasMany(PermintaanPerubahanData::class, 'id_pasien', 'id_pasien');
    }

    public function getUsiaAttribute(): int
    {
        return \Carbon\Carbon::parse($this->tanggal_lahir)->age;
    }

    public function pendaftaran()
    {
        return $this->hasMany(Pendaftaran::class, 'id_pasien', 'id_pasien');
    }

    /** 3273 •••• •••• 0218 */
    public function getNikSamarAttribute(): ?string
    {
        return $this->nik ? substr($this->nik, 0, 4).' •••• •••• '.substr($this->nik, -4) : null;
    }

    /** 0812 •••• 7890 */
    public function getNomorTeleponSamarAttribute(): ?string
    {
        $t = $this->nomor_telepon;

        return $t && strlen($t) > 8 ? substr($t, 0, 4).' •••• '.substr($t, -4) : null;
    }

    /** 0001 •••• ••218 */
    public function getBpjsSamarAttribute(): ?string
    {
        return $this->nomor_bpjs ? substr($this->nomor_bpjs, 0, 4).' •••• ••'.substr($this->nomor_bpjs, -3) : null;
    }
}
