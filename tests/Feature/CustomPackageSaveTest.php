<?php

namespace Tests\Feature;

use App\Models\CustomPackageSave;
use App\Models\Customer;
use App\Models\TradingCountry;
use App\Models\TransferRoute;
use App\Models\TransferVehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CustomPackageSaveTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_save_returns_auth_required_json(): void
    {
        $this->postJson(route('packages.custom.save'), [])
            ->assertUnauthorized()
            ->assertJson([
                'success' => false,
                'auth_required' => true,
                'message' => 'Unable to save without login or signup.',
            ])
            ->assertJsonStructure(['login_url', 'register_url']);
    }

    public function test_authenticated_save_stores_package_for_seven_days(): void
    {
        $customer = Customer::create([
            'name' => 'Saver',
            'email' => 'saver@example.com',
            'phone' => '9876543210',
            'password' => 'password',
        ]);
        [$route, $vehicle] = $this->routeAndVehicle();

        $response = $this->actingAs($customer, 'customer')->postJson(route('packages.custom.save'), $this->payload($route, $vehicle));

        $response->assertOk()->assertJson(['success' => true]);

        $this->assertDatabaseHas('custom_package_saves', [
            'customer_id' => $customer->id,
            'contact_email' => 'saver@example.com',
        ]);

        $save = CustomPackageSave::first();
        $this->assertNotNull($save);
        $this->assertTrue($save->expires_at->between(now()->addDays(6), now()->addDays(8)));
        $this->assertSame($route->id, $save->days_data[0]['items'][0]['transfer_route_id']);
    }

    public function test_prune_deletes_expired_saves(): void
    {
        $customer = Customer::create([
            'name' => 'Saver',
            'email' => 'saver@example.com',
            'phone' => '9876543210',
            'password' => 'password',
        ]);

        $expired = CustomPackageSave::create([
            'customer_id' => $customer->id,
            'title' => 'Old trip',
            'travel_date' => now()->addDays(10)->toDateString(),
            'days' => 1,
            'adults' => 1,
            'contact_name' => 'Saver',
            'contact_email' => 'saver@example.com',
            'contact_phone' => '9876543210',
            'total_amount' => 100,
            'expires_at' => now()->subDay(),
        ]);

        $active = CustomPackageSave::create([
            'customer_id' => $customer->id,
            'title' => 'Fresh trip',
            'travel_date' => now()->addDays(10)->toDateString(),
            'days' => 1,
            'adults' => 1,
            'contact_name' => 'Saver',
            'contact_email' => 'saver@example.com',
            'contact_phone' => '9876543210',
            'total_amount' => 100,
            'expires_at' => now()->addDays(7),
        ]);

        $this->artisan('custom-packages:prune')->assertSuccessful();

        $this->assertDatabaseMissing('custom_package_saves', ['id' => $expired->id]);
        $this->assertDatabaseHas('custom_package_saves', ['id' => $active->id]);
    }

    /**
     * @return array{0: TransferRoute, 1: TransferVehicle}
     */
    private function routeAndVehicle(): array
    {
        $country = TradingCountry::create([
            'name' => 'Thailand',
            'code' => 'TH',
            'currency_code' => 'THB',
            'currency_symbol' => '฿',
            'is_active' => true,
            'sort_order' => 1,
        ]);
        $vehicle = TransferVehicle::create([
            'name' => 'Sedan',
            'vehicle_type' => 'sedan',
            'capacity' => 3,
            'price' => 100,
            'is_active' => true,
        ]);
        $route = TransferRoute::create([
            'title' => 'Airport transfer',
            'trading_country_id' => $country->id,
            'vehicle_prices' => [
                $vehicle->id => [
                    'base_price' => 100,
                    'admin_commission' => 0,
                    'discount' => 0,
                    'price' => 100,
                ],
            ],
            'allowed_vehicle_ids' => [$vehicle->id],
            'is_active' => true,
        ]);

        return [$route, $vehicle];
    }

    private function payload(TransferRoute $route, TransferVehicle $vehicle): array
    {
        return [
            'travel_date' => now()->addDays(2)->toDateString(),
            'days' => 1,
            'adults' => 2,
            'children' => 0,
            'infants' => 0,
            'contact_name' => 'Saver',
            'contact_email' => 'saver@example.com',
            'contact_phone' => '9876543210',
            'cities' => [
                [
                    'city' => 'Krabi',
                    'nights' => 1,
                ],
            ],
            'days_data' => [
                [
                    'day' => 1,
                    'city' => 'Krabi',
                    'items' => [
                        [
                            'type' => 'transfer',
                            'transfer_route_id' => $route->id,
                            'vehicle_type' => $vehicle->vehicle_type,
                            'vehicle_qty' => 1,
                            'quoted_subtotal' => 100,
                        ],
                    ],
                ],
            ],
            'builder_state' => [
                'contactName' => 'Saver',
                'days' => 1,
            ],
        ];
    }
}
