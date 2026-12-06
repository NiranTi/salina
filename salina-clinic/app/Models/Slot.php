<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Slot extends Model
{
    public $timestamps = false;
    protected $table = 'slot';
    protected $primaryKey = 'id_slot';
    protected $guarded = [];
    protected $casts = ['waktu_mulai' => 'datetime', 'waktu_selesai' => 'datetime'];

    public function jadwal()
    {
        return $this->belongsTo(Schedule::class, 'id_jadwal', 'id_jadwal');
    }

    public function terpakai(): int
    {
        return Appointment::where('id_slot', $this->id_slot)
            ->whereIn('status', Appointment::AKTIF)
            ->count();
    }

    public function sisaKuota(): int
    {
        return max(0, $this->kuota - $this->terpakai());
    }

    public function refreshStatus(): void
    {
        if ($this->status === 'tutup') {
            return;
        }
        $baru = $this->sisaKuota() <= 0 ? 'penuh' : 'tersedia';
        if ($baru !== $this->status) {
            $this->update(['status' => $baru]);
        }
    }

    /** Slot yang belum lewat, belum tutup, jadwal aktif, dan kuotanya masih tersisa. */
    public function scopeBisaDipesan(Builder $q): Builder
    {
        $aktif = "'".implode("','", Appointment::AKTIF)."'";

        return $q->where('slot.status', '!=', 'tutup')
            ->where('slot.waktu_selesai', '>', now())
            ->whereRaw("slot.kuota > (select count(*) from appointment where appointment.id_slot = slot.id_slot and appointment.status in ({$aktif}))")
            ->whereHas('jadwal', fn ($j) => $j->where('status', 'aktif'));
    }
}
