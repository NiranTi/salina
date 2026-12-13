<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class JadwalPraktik extends Model
{
    protected $table = 'jadwal_praktik';
    protected $primaryKey = 'id_jadwal_praktik';
    protected $guarded = [];

    public function practitioner()
    {
        return $this->belongsTo(Practitioner::class, 'id_practitioner', 'id_practitioner');
    }

    public function healthcareService()
    {
        return $this->belongsTo(HealthcareService::class, 'id_healthcare_service', 'id_healthcare_service');
    }

    public function location()
    {
        return $this->belongsTo(Location::class, 'id_location', 'id_location');
    }
}
