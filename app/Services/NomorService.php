<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

/** Penghitung atomik: UPDATE dulu (mengunci baris), baru SELECT. Harus dipanggil di dalam transaksi. */
class NomorService
{
    public function berikut(string $kunci): int
    {
        DB::table('nomor_urut_harian')->insertOrIgnore(['kunci' => $kunci, 'nilai' => 0]);
        DB::table('nomor_urut_harian')->where('kunci', $kunci)->increment('nilai');

        return (int) DB::table('nomor_urut_harian')->where('kunci', $kunci)->value('nilai');
    }
}
