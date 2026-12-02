<?php

namespace Tests\Unit;

use App\Models\Coupon;
use Tests\TestCase;

class CouponDiscountTest extends TestCase
{
    public function test_percent_discount_is_percentage_of_order_total(): void
    {
        $coupon = new Coupon([
            'type' => 'percent',
            'value' => 99,
        ]);

        $this->assertEquals(723.69, $coupon->calculateDiscount(731.0, 'THB'));
        $this->assertEquals(9900.0, $coupon->calculateDiscount(10000.0, 'INR'));
    }

    public function test_percent_discount_never_exceeds_order_total(): void
    {
        $coupon = new Coupon([
            'type' => 'percent',
            'value' => 100,
        ]);

        $this->assertEquals(500.0, $coupon->calculateDiscount(500.0, 'THB'));
    }

    public function test_flat_discount_converts_from_inr_to_order_currency(): void
    {
        $coupon = new Coupon([
            'type' => 'flat',
            'value' => 100,
        ]);

        $inInr = $coupon->calculateDiscount(10000.0, 'INR');
        $this->assertEquals(100.0, $inInr);

        $inThb = $coupon->calculateDiscount(10000.0, 'THB');
        $this->assertLessThan(100.0, $inThb);
        $this->assertGreaterThan(0.0, $inThb);
    }
}
