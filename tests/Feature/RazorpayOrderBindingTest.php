<?php

namespace Tests\Feature;

use App\Models\PaymentSession;
use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class RazorpayOrderBindingTest extends TestCase
{
    use RefreshDatabase;

    private const SECRET = 'test-secret';

    protected function setUp(): void
    {
        parent::setUp();

        Setting::set('razorpay_enabled', '1');
        Setting::set('razorpay_mode', 'test');
        Setting::set('razorpay_test_key', 'rzp_test_key');
        Setting::set('razorpay_test_secret', self::SECRET);
    }

    public function test_genuine_payment_for_another_order_is_rejected(): void
    {
        $session = $this->pendingSession('order_mine');

        $this->verifyPayment($session, 'order_other')
            ->assertRedirect(route('cart'))
            ->assertSessionHasErrors();

        $this->assertNothingConfirmed($session, 'order_mine');
    }

    public function test_payment_is_rejected_when_session_has_no_order(): void
    {
        $session = $this->pendingSession(null);

        $this->verifyPayment($session, 'order_other')->assertRedirect(route('cart'));

        $this->assertNothingConfirmed($session, null);
    }

    public function test_retrying_payment_keeps_the_same_order(): void
    {
        $session = $this->pendingSession('order_mine');

        $this->postJson(route('payment.razorpay.create-order'), ['payment_session_uuid' => $session->uuid])
            ->assertOk()
            ->assertJson(['status' => true, 'order_id' => 'order_mine', 'amount' => 500000, 'currency' => 'INR']);

        $this->assertSame('order_mine', $session->fresh()->razorpay_order_id);
    }

    public function test_deploy_route_is_gone(): void
    {
        $this->get('/admin/system/deploy')->assertNotFound();
    }

    private function pendingSession(?string $orderId): PaymentSession
    {
        return PaymentSession::create([
            'type' => PaymentSession::TYPE_CART,
            'amount' => 5000,
            'currency' => 'INR',
            'status' => PaymentSession::STATUS_PENDING,
            'cart_payload' => ['items' => [], 'meta' => []],
            'razorpay_order_id' => $orderId,
        ]);
    }

    private function verifyPayment(PaymentSession $session, string $orderId): TestResponse
    {
        return $this->get(route('payment.razorpay.verify', [
            'payment_session_uuid' => $session->uuid,
            'razorpay_order_id' => $orderId,
            'razorpay_payment_id' => 'pay_used',
            'razorpay_signature' => hash_hmac('sha256', $orderId.'|pay_used', self::SECRET),
        ]));
    }

    private function assertNothingConfirmed(PaymentSession $session, ?string $orderId): void
    {
        $session->refresh();

        $this->assertTrue($session->isPending());
        $this->assertSame($orderId, $session->razorpay_order_id);
        $this->assertNull($session->razorpay_payment_id);
        $this->assertDatabaseCount('bookings', 0);
    }
}
