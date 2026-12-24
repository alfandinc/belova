<?php

namespace Tests\Unit\Marketing;

use App\Models\Marketing\PromoVoucher;
use App\Support\Marketing\PromoVouchers;
use PHPUnit\Framework\TestCase;

class PromoVouchersTest extends TestCase
{
    public function test_typed_codes_and_prefixes_are_cleaned(): void
    {
        $this->assertSame('GLOW-AB23CD', PromoVouchers::normal(' glow-ab23cd '));
        $this->assertSame('GLOW2027', PromoVouchers::awalan('Glow 2027!'));
    }

    public function test_a_use_of_a_shared_code_reads_as_the_code_itself(): void
    {
        $this->assertSame('GLOW50', (new PromoVoucher(['kode' => 'GLOW50#a1b2c3d4e5f6']))->kode);
        $this->assertSame('SLIM-AB23CD', (new PromoVoucher(['kode' => 'SLIM-AB23CD']))->kode);
    }
}
