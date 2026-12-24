<?php

namespace Tests\Unit\Marketing;

use App\Http\Controllers\Finance\BillingController;
use App\Models\Finance\Billing;
use PHPUnit\Framework\TestCase;
use ReflectionClass;

/** Discount of a billing line that is edited or shown as one line for several rows. */
class BillingPromoDiscountTest extends TestCase
{
    private function split(float $total, int $n): array
    {
        $class = new ReflectionClass(BillingController::class);

        return $class->getMethod('bagiDiskon')->invoke($class->newInstanceWithoutConstructor(), $total, $n);
    }

    private function keep(array $item, ?array $promo, bool $canEditQty = true): array
    {
        $class = new ReflectionClass(BillingController::class);
        $args = [&$item, new Billing(['jumlah' => 100000]), $promo, $canEditQty];
        $promoId = $class->getMethod('keepPromoDiscount')->invokeArgs($class->newInstanceWithoutConstructor(), $args);

        return [$promoId, (float) $item['diskon_raw']];
    }

    public function test_split_discount_adds_up_to_the_line_discount(): void
    {
        $this->assertSame([10000.0, 10000.0], array_map('floatval', $this->split(20000, 2)));
        $this->assertSame([3333.34, 3333.33, 3333.33], $this->split(10000, 3));
    }

    public function test_unchanged_promo_discount_is_kept_and_follows_the_qty(): void
    {
        $promo = ['promo_id' => 7, 'diskon' => 40000.0, 'tipe' => 'nominal', 'qty' => 2.0];

        $this->assertSame([7, 40000.0], $this->keep(['diskon_raw' => 40000, 'diskon_type' => 'nominal', 'qty' => null], $promo));
        $this->assertSame([7, 60000.0], $this->keep(['diskon_raw' => 40000, 'diskon_type' => 'nominal', 'qty' => 3], $promo));
        $this->assertSame([7, 40000.0], $this->keep(['diskon_raw' => 40000, 'diskon_type' => 'nominal', 'qty' => 3], $promo, false));
    }

    public function test_discount_typed_by_the_kasir_is_no_longer_the_promos(): void
    {
        $promo = ['promo_id' => 7, 'diskon' => 40000.0, 'tipe' => 'nominal', 'qty' => 2.0];

        $this->assertSame([null, 15000.0], $this->keep(['diskon_raw' => 15000, 'diskon_type' => 'nominal', 'qty' => 2], $promo));
        $this->assertSame([null, 15000.0], $this->keep(['diskon_raw' => 15000, 'diskon_type' => 'nominal', 'qty' => 2], null));
    }
}
