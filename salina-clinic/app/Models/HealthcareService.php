<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class HealthcareService extends Model
{
    public $timestamps = false;
    protected $table = 'healthcare_service';
    protected $primaryKey = 'id_healthcare_service';
    protected $guarded = [];

    public function location()
    {
        return $this->belongsTo(Location::class, 'id_location', 'id_location');
    }
}
