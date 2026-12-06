<?php

namespace Tests\Unit;

use App\Models\Patient;
use PHPUnit\Framework\TestCase;

/** Unit test: NIK & BPJS tidak boleh tampil utuh. */
class PatientMaskTest extends TestCase
{
    public function test_nik_disamarkan(): void
    {
        $p = new Patient(['nik' => '3273051405970218']);
        $this->assertSame('3273 •••• •••• 0218', $p->nik_samar);
    }

    public function test_bpjs_disamarkan(): void
    {
        $p = new Patient(['nomor_bpjs' => '0001234567218']);
        $this->assertSame('0001 •••• ••218', $p->bpjs_samar);
    }

    public function test_tanpa_nik_atau_bpjs_mengembalikan_null(): void
    {
        $p = new Patient([]);
        $this->assertNull($p->nik_samar);
        $this->assertNull($p->bpjs_samar);
    }

    public function test_nilai_asli_tidak_bocor_pada_bentuk_samar(): void
    {
        $p = new Patient(['nik' => '3273051405970218']);
        $this->assertStringNotContainsString('05140597', $p->nik_samar);
    }
}
