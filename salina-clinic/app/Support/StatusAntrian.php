<?php

namespace App\Support;

enum StatusAntrian: string
{
    case Menunggu = 'menunggu';
    case Dipanggil = 'dipanggil';
    case SedangDiperiksa = 'sedang_diperiksa';
    case Selesai = 'selesai';
    case Dibatalkan = 'dibatalkan';

    public function label(): string
    {
        return match ($this) {
            self::Menunggu => 'Menunggu',
            self::Dipanggil => 'Dipanggil',
            self::SedangDiperiksa => 'Sedang Diperiksa',
            self::Selesai => 'Selesai',
            self::Dibatalkan => 'Dibatalkan',
        };
    }

    /** Transisi status yang diperbolehkan. */
    public function bolehKe(): array
    {
        return match ($this) {
            self::Menunggu => [self::Dipanggil, self::Dibatalkan],
            self::Dipanggil => [self::Menunggu, self::SedangDiperiksa, self::Dibatalkan],
            self::SedangDiperiksa => [self::Selesai, self::Dibatalkan],
            self::Selesai, self::Dibatalkan => [],
        };
    }

    public function final(): bool
    {
        return $this === self::Selesai || $this === self::Dibatalkan;
    }

    public static function nilai(): array
    {
        return array_map(fn (self $s) => $s->value, self::cases());
    }

    public function toArray(): array
    {
        return ['nilai' => $this->value, 'label' => $this->label()];
    }
}
