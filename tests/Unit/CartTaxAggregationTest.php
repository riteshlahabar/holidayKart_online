<?php

namespace Tests\Unit;

use Tests\TestCase;

class CartTaxAggregationTest extends TestCase
{
    public function test_cart_prefers_stored_tax_breakdown_over_client_recalculation(): void
    {
        $script = file_get_contents(public_path('assets/js/cart-points.js'));

        $this->assertStringContainsString(
            'var storedBreakdown = parseTaxJson(card.getAttribute(\'data-cart-tax-json\'))',
            $script
        );
        $this->assertStringContainsString(
            'if (!breakdown.length && billingState && window.HkGstTax && taxesConfig.length)',
            $script
        );
    }

    public function test_cart_page_loads_current_gst_calculator(): void
    {
        $view = file_get_contents(resource_path('views/frontend/cart.blade.php'));

        $this->assertStringContainsString(
            "asset('assets/js/gst-tax.js') }}?v=7",
            $view
        );
    }
}
