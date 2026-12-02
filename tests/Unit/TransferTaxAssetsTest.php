<?php

namespace Tests\Unit;

use Tests\TestCase;

class TransferTaxAssetsTest extends TestCase
{
    public function test_transfer_page_loads_current_gst_calculator(): void
    {
        $view = file_get_contents(resource_path('views/frontend/transfer.blade.php'));

        $this->assertStringContainsString(
            "asset('assets/js/gst-tax.js') }}?v=6",
            $view
        );
    }
}
