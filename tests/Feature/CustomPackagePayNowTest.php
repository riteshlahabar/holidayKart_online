<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Customer;
use App\Models\PaymentSession;
use App\Models\Setting;
use App\Models\TradingCountry;
use App\Models\TransferRoute;
use App\Models\TransferVehicle;
use App\Services\PaymentCheckoutService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class CustomPackagePayNowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Http::fake();
        Mail::fake();
        Setting::set('razorpay_enabled', '1');
        Setting::set('razorpay_mode', 'test');
        Setting::set('razorpay_test_key', 'rzp_test_key');
        Setting::set('razorpay_test_secret', 'test-secret');
    }

    public function test_pay_now_opens_payment_then_paid_booking_page(): void
    {
        $session = $this->bookAndGetSession();
        $booking = Booking::sole();
        $page = route('booking.success', $booking->booking_id);

        $this->assertNotSame('paid', strtolower((string) $booking->payment_status));
        $this->assertSame($booking->id, (int) $session->booking_id);
        $this->get(route('payment.razorpay.show', $session->uuid))->assertOk()->assertSee('Complete your payment');

        $session->update(['razorpay_payment_id' => 'pay_1']);
        app(PaymentCheckoutService::class)->fulfillBookingSession($session);

        $this->get(route('payment.razorpay.show', $session->uuid))->assertRedirect($page);
        $this->get($page)->assertOk()->assertSee('Booking Request Received!')->assertSee('Your payment was received successfully.');
    }

    public function test_custom_booking_page_has_no_razorpay_button_but_normal_one_does(): void
    {
        $this->actingAs($this->customer(), 'customer');
        $this->bookAndGetSession();
        $booking = Booking::sole();
        $page = route('booking.success', $booking->booking_id);

        $this->get($page)->assertOk()->assertDontSee('Pay now with Razorpay');

        $booking->update(['activity_meta' => null]);
        $this->get($page)->assertOk()->assertSee('Pay now with Razorpay');
    }

    public function test_cancel_returns_guest_to_booking_and_customer_to_my_bookings(): void
    {
        $session = $this->bookAndGetSession();
        $cancel = fn () => $this->post(route('payment.razorpay.cancel'), ['payment_session_uuid' => $session->uuid]);

        $cancel()->assertRedirect(route('booking.success', Booking::sole()->booking_id));
        $this->assertNotSame('paid', strtolower((string) Booking::sole()->payment_status));

        $this->actingAs($this->customer(), 'customer');
        $cancel()->assertRedirect(route('user.bookings'));
    }

    public function test_without_online_payment_it_stays_book_now(): void
    {
        $this->get(route('packages', ['tab' => 'customize']))->assertOk()->assertSee('Pay Now')->assertDontSee('Book Now');

        Setting::set('razorpay_enabled', '0');

        $this->get(route('packages', ['tab' => 'customize']))->assertOk()->assertSee('Book Now')->assertDontSee('Pay Now');
        $response = $this->postJson(route('packages.custom.book-now'), $this->package())->assertOk();
        $this->assertSame(route('booking.success', Booking::sole()->booking_id), $response->json('redirect'));
        $this->assertDatabaseCount('payment_sessions', 0);
    }

    private function bookAndGetSession(): PaymentSession
    {
        $response = $this->postJson(route('packages.custom.book-now'), $this->package())->assertOk();
        $session = PaymentSession::sole();

        $this->assertSame(route('payment.razorpay.show', $session->uuid), $response->json('redirect'));

        return $session;
    }

    private function customer(): Customer
    {
        return Customer::create(['name' => 'Asha', 'email' => 'asha@example.com', 'phone' => '9876543210', 'password' => 'password']);
    }

    private function package(): array
    {
        $country = TradingCountry::create([
            'name' => 'Thailand', 'code' => 'TH', 'currency_code' => 'THB', 'currency_symbol' => '฿', 'is_active' => true,
        ]);
        $vehicle = TransferVehicle::create([
            'name' => 'Sedan', 'vehicle_type' => 'sedan', 'capacity' => 3, 'price' => 100, 'is_active' => true,
        ]);
        $route = TransferRoute::create([
            'title' => 'Airport transfer', 'trading_country_id' => $country->id, 'is_active' => true,
            'vehicle_prices' => [$vehicle->id => ['base_price' => 100, 'admin_commission' => 0, 'discount' => 0, 'price' => 100]],
            'allowed_vehicle_ids' => [$vehicle->id],
        ]);

        return [
            'travel_date' => now()->addDays(2)->toDateString(), 'days' => 1, 'adults' => 2,
            'contact_name' => 'Asha', 'contact_email' => 'asha@example.com', 'contact_phone' => '9876543210',
            'cities' => [['city' => 'Krabi', 'nights' => 1]],
            'days_data' => [['day' => 1, 'city' => 'Krabi', 'items' => [
                ['type' => 'transfer', 'transfer_route_id' => $route->id, 'vehicle_type' => 'sedan', 'vehicle_qty' => 1],
            ]]],
        ];
    }
}
