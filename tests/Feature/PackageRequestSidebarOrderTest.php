<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PackageRequestSidebarOrderTest extends TestCase
{
    use RefreshDatabase;

    public function test_added_items_card_appears_before_contact_actions(): void
    {
        $this->get(route('packages'))
            ->assertOk()
            ->assertSeeInOrder([
                'How it works',
                'Added Package Items',
                'Chat on WhatsApp',
                'Contact Us',
            ]);
    }
}
