<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\CustomPackageDraft;
use App\Models\TradingCountry;
use App\Models\TransferRoute;
use App\Models\TransferVehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class CustomPackageDraftTest extends TestCase
{
    use RefreshDatabase;

    public function test_half_filled_enquiry_is_saved_and_restored(): void
    {
        $customer = $this->customer();

        $this->autosave($customer, ['step' => 'enquiry', 'contactName' => 'Asha', 'contactEmail' => '', 'unknown' => 'x'])
            ->assertOk();

        $state = $this->restored($customer)['builder_state'];
        $this->assertSame('enquiry', $state['step']);
        $this->assertSame('Asha', $state['contactName']);
        $this->assertArrayNotHasKey('unknown', $state);
    }

    public function test_plan_step_is_saved_and_restored_with_items(): void
    {
        $customer = $this->customer();

        $this->autosave($customer, $this->planState())->assertOk();

        $draft = $this->restored($customer);
        $this->assertFalse($draft['date_expired']);
        $this->assertSame('plan', $draft['builder_state']['step']);
        $this->assertSame(7, $draft['builder_state']['dayItems'][2][0]['transfer_route_id']);
    }

    public function test_autosave_keeps_one_draft_per_customer(): void
    {
        $customer = $this->customer();

        $this->autosave($customer, ['step' => 'enquiry'])->assertOk();
        $this->autosave($customer, $this->planState())->assertOk();

        $this->assertDatabaseCount('custom_package_drafts', 1);
        $this->assertTrue(CustomPackageDraft::first()->isPlanStep());
    }

    public function test_guest_gets_json_401(): void
    {
        $this->postJson(route('packages.custom.draft'), ['builder_state' => ['step' => 'plan']])->assertUnauthorized();
        $this->deleteJson(route('packages.custom.draft.destroy'))->assertUnauthorized();

        $this->assertDatabaseCount('custom_package_drafts', 0);
    }

    public function test_invalid_state_is_rejected(): void
    {
        $this->autosave($this->customer(), ['step' => 'other'])->assertUnprocessable();
        $this->assertDatabaseCount('custom_package_drafts', 0);
    }

    public function test_customers_cannot_see_or_delete_each_others_draft(): void
    {
        $owner = $this->customer();
        $other = $this->customer('other@example.com');
        $this->draft($owner, $this->planState());

        $this->assertNull($this->restored($other));
        $this->actingAs($other, 'customer')->deleteJson(route('packages.custom.draft.destroy'))->assertOk();

        $this->assertDatabaseHas('custom_package_drafts', ['customer_id' => $owner->id]);
    }

    public function test_start_new_deletes_own_draft(): void
    {
        $customer = $this->customer();
        $this->draft($customer, $this->planState());

        $this->actingAs($customer, 'customer')->deleteJson(route('packages.custom.draft.destroy'))->assertOk();

        $this->assertDatabaseCount('custom_package_drafts', 0);
    }

    public function test_past_travel_date_returns_to_enquiry_step(): void
    {
        $customer = $this->customer();
        $this->draft($customer, ['travelDate' => now()->subDay()->toDateString()] + $this->planState());

        $draft = $this->restored($customer);

        $this->assertTrue($draft['date_expired']);
        $this->assertSame('enquiry', $draft['builder_state']['step']);
        $this->assertNull($draft['builder_state']['travelDate']);
        $this->assertNotEmpty($draft['builder_state']['dayItems']);
    }

    public function test_expired_draft_is_ignored_and_pruned(): void
    {
        $customer = $this->customer();
        $this->draft($customer, $this->planState());

        $this->travel(8)->days();

        $this->assertNull($this->restored($customer));
        $this->artisan('custom-packages:prune')->assertSuccessful();
        $this->assertDatabaseCount('custom_package_drafts', 0);
    }

    public function test_login_continues_unfinished_booking(): void
    {
        $this->draft($this->customer(), $this->planState());

        $this->login()->assertRedirect(route('packages', ['tab' => 'customize']));
    }

    public function test_login_without_draft_goes_to_bookings(): void
    {
        $this->customer();

        $this->login()->assertRedirect(route('user.bookings'));
    }

    public function test_login_respects_intended_page(): void
    {
        $this->draft($this->customer(), $this->planState());

        $this->login(['redirect' => '/cart'])->assertRedirect(url('/cart'));
    }

    public function test_my_bookings_offers_to_continue(): void
    {
        $customer = $this->customer();
        $this->actingAs($customer, 'customer')->get(route('user.bookings'))
            ->assertOk()->assertDontSee('Continue your customise booking');

        $this->draft($customer, $this->planState());

        $this->get(route('user.bookings'))->assertOk()->assertSee('Continue your customise booking');
    }

    #[DataProvider('finishingActions')]
    public function test_finishing_clears_only_own_draft(string $routeName): void
    {
        Mail::fake();
        $customer = $this->customer();
        $other = $this->customer('other@example.com');
        $this->draft($customer, $this->planState());
        $this->draft($other, $this->planState());

        $this->actingAs($customer, 'customer')
            ->postJson(route($routeName), $this->completePackage())
            ->assertOk()
            ->assertJson(['success' => true]);

        $this->assertDatabaseMissing('custom_package_drafts', ['customer_id' => $customer->id]);
        $this->assertDatabaseHas('custom_package_drafts', ['customer_id' => $other->id]);
    }

    public static function finishingActions(): array
    {
        return [
            'book now' => ['packages.custom.book-now'],
            'send enquiry' => ['packages.custom.submit-inquiry'],
            'save' => ['packages.custom.save'],
        ];
    }

    public function test_failed_booking_keeps_draft(): void
    {
        $customer = $this->customer();
        $this->draft($customer, $this->planState());

        $this->actingAs($customer, 'customer')->postJson(route('packages.custom.book-now'), [])->assertUnprocessable();

        $this->assertDatabaseCount('custom_package_drafts', 1);
    }

    private function customer(string $email = 'asha@example.com'): Customer
    {
        return Customer::create([
            'name' => 'Asha',
            'email' => $email,
            'phone' => '9876543210',
            'password' => 'password',
        ]);
    }

    private function draft(Customer $customer, array $state): CustomPackageDraft
    {
        return CustomPackageDraft::create([
            'customer_id' => $customer->id,
            'builder_state' => $state,
            'expires_at' => now()->addDays(7),
        ]);
    }

    private function autosave(Customer $customer, array $state)
    {
        return $this->actingAs($customer, 'customer')
            ->postJson(route('packages.custom.draft'), ['builder_state' => $state]);
    }

    private function login(array $extra = [])
    {
        return $this->post(route('user.login.submit'), $extra + ['email' => 'asha@example.com', 'password' => 'password']);
    }

    private function restored(Customer $customer): ?array
    {
        return $this->actingAs($customer, 'customer')
            ->get(route('packages', ['tab' => 'customize']))
            ->assertOk()
            ->viewData('builderData')['restoreDraft'];
    }

    private function planState(): array
    {
        return [
            'step' => 'plan',
            'contactName' => 'Asha',
            'contactEmail' => 'asha@example.com',
            'contactPhone' => '9876543210',
            'travelDate' => now()->addDays(5)->toDateString(),
            'cities' => [['city' => 'Krabi', 'transfer_city' => 'Krabi', 'nights' => 1]],
            'days' => 2,
            'dayItems' => [
                1 => [],
                2 => [['uid' => 't_1_ab', 'type' => 'transfer', 'transfer_route_id' => 7, 'vehicle_type' => 'sedan', 'vehicle_qty' => 1]],
            ],
        ];
    }

    private function completePackage(): array
    {
        $country = TradingCountry::create([
            'name' => 'Thailand', 'code' => 'TH', 'currency_code' => 'THB', 'currency_symbol' => '฿', 'is_active' => true,
        ]);
        $vehicle = TransferVehicle::create([
            'name' => 'Sedan', 'vehicle_type' => 'sedan', 'capacity' => 3, 'price' => 100, 'is_active' => true,
        ]);
        $route = TransferRoute::create([
            'title' => 'Airport transfer',
            'trading_country_id' => $country->id,
            'vehicle_prices' => [$vehicle->id => ['base_price' => 100, 'admin_commission' => 0, 'discount' => 0, 'price' => 100]],
            'allowed_vehicle_ids' => [$vehicle->id],
            'is_active' => true,
        ]);

        return [
            'travel_date' => now()->addDays(2)->toDateString(),
            'days' => 1,
            'adults' => 2,
            'contact_name' => 'Asha',
            'contact_email' => 'asha@example.com',
            'contact_phone' => '9876543210',
            'cities' => [['city' => 'Krabi', 'nights' => 1]],
            'days_data' => [[
                'day' => 1,
                'city' => 'Krabi',
                'items' => [['type' => 'transfer', 'transfer_route_id' => $route->id, 'vehicle_type' => 'sedan', 'vehicle_qty' => 1]],
            ]],
        ];
    }
}
