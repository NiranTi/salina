<?php

namespace App\Support;

enum StatusPendaftaran: string
{
    case Terdaftar = 'terdaftar';
    case Tervalidasi = 'tervalidasi';
    case Selesai = 'selesai';
    case Dibatalkan = 'dibatalkan';

    public function label(): string
    {
        return match ($this) {
            self::Terdaftar => 'Terdaftar',
            self::Tervalidasi => 'Tervalidasi',
            self::Selesai => 'Selesai',
            self::Dibatalkan => 'Dibatalkan',
        };
    }

    public function toArray(): array
    {
        return ['nilai' => $this->value, 'label' => $this->label()];
    }
}
