<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Laravel\Sanctum\HasApiTokens;

class UserPegawai extends Authenticatable
{
    use HasApiTokens;

    const UPDATED_AT = null;

    protected $table = 'users_pegawai';
    protected $primaryKey = 'id_users_pegawai';
    protected $guarded = [];
    protected $hidden = ['password_hash'];

    public function getAuthPassword(): string
    {
        return $this->password_hash;
    }

    public function getRememberTokenName(): string
    {
        return '';
    }

    public function izin()
    {
        return $this->hasMany(CustomAccessPermission::class, 'id_users_pegawai', 'id_users_pegawai');
    }

    public function practitioner()
    {
        return $this->belongsTo(Practitioner::class, 'id_practitioner', 'id_practitioner');
    }

    public function punyaIzin(string $kode): bool
    {
        if ($this->jabatan === 'admin') {
            return true;
        }

        return $this->izin()->where('kode_permission', $kode)->exists();
    }
}
