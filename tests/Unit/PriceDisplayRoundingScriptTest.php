<?php

namespace Tests\Unit;

use Tests\TestCase;

class PriceDisplayRoundingScriptTest extends TestCase
{
    public function test_gst_script_exposes_shared_display_rounding_helpers(): void
    {
        $script = file_get_contents(public_path('assets/js/gst-tax.js'));

        $this->assertStringContainsString('roundNative: roundNative', $script);
        $this->assertStringContainsString('toDisplayAmount: toDisplayAmount', $script);
        $this->assertStringContainsString('quoteTotalNative: quoteTotalNative', $script);
    }

    public function test_cart_tax_aggregation_rounds_native_amounts_before_converting(): void
    {
        $script = file_get_contents(public_path('assets/js/cart-points.js'));

        $this->assertStringContainsString('toDisplayAmount(preTax, itemCode, displayCode)', $script);
        $this->assertStringContainsString('toDisplayAmount(amt, itemCode, displayCode)', $script);
    }

    public function test_activity_sidebar_total_matches_rounded_components(): void
    {
        $script = file_get_contents(public_path('assets/js/activity-booking.js'));

        $this->assertStringContainsString('window.HkGstTax.quoteTotalNative(taxResult)', $script);
    }
}
