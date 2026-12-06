<?php

namespace Tests\Unit;

use App\Support\StatusAntrian;
use PHPUnit\Framework\TestCase;

/** Unit test murni (tanpa database / framework): aturan transisi status antrian. */
class StatusAntrianTest extends TestCase
{
    public function test_transisi_yang_diizinkan(): void
    {
        $this->assertSame(
            [StatusAntrian::Dipanggil, StatusAntrian::Dibatalkan],
            StatusAntrian::Menunggu->bolehKe()
        );
        $this->assertContains(StatusAntrian::SedangDiperiksa, StatusAntrian::Dipanggil->bolehKe());
        $this->assertContains(StatusAntrian::Menunggu, StatusAntrian::Dipanggil->bolehKe(), 'lewati: dipanggil -> menunggu');
        $this->assertSame(
            [StatusAntrian::Selesai, StatusAntrian::Dibatalkan],
            StatusAntrian::SedangDiperiksa->bolehKe()
        );
    }

    public function test_status_final_tidak_punya_transisi(): void
    {
        foreach ([StatusAntrian::Selesai, StatusAntrian::Dibatalkan] as $status) {
            $this->assertTrue($status->final());
            $this->assertSame([], $status->bolehKe());
        }
        $this->assertFalse(StatusAntrian::Menunggu->final());
    }

    public function test_tidak_boleh_melompat_dari_menunggu_ke_diperiksa_atau_selesai(): void
    {
        $this->assertNotContains(StatusAntrian::SedangDiperiksa, StatusAntrian::Menunggu->bolehKe());
        $this->assertNotContains(StatusAntrian::Selesai, StatusAntrian::Menunggu->bolehKe());
    }

    public function test_label_dan_array(): void
    {
        $this->assertSame('Sedang Diperiksa', StatusAntrian::SedangDiperiksa->label());
        $this->assertSame(['nilai' => 'menunggu', 'label' => 'Menunggu'], StatusAntrian::Menunggu->toArray());
        $this->assertSame(
            ['menunggu', 'dipanggil', 'sedang_diperiksa', 'selesai', 'dibatalkan'],
            StatusAntrian::nilai()
        );
    }
}
