<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\PaymentSession;
use App\Models\Setting;
use App\Models\TransferBooking;
use App\Services\PaymentCheckoutService;
use App\Services\RazorpayService;
use App\Support\CurrencyFormatter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Razorpay\Api\Errors\SignatureVerificationError;

class RazorPayController extends Controller
{
    public function __construct(
        protected PaymentCheckoutService $paymentCheckoutService,
    ) {}

    public function show(string $uuid)
    {
        $session = PaymentSession::where('uuid', $uuid)->firstOrFail();

        if ($session->isPaid()) {
            return $this->redirectAfterSuccess($session);
        }

        if (! RazorpayService::isEnabled()) {
            return redirect()->route('cart')->withErrors('Online payment is not available right now.');
        }

        if (! $session->isPending()) {
            return redirect()->route('cart')->withErrors('This payment session is no longer available.');
        }

        $siteName = Setting::get('site_name', 'HolidayKart');
        $logo = Setting::get('site_logo');
        $businessLogo = $logo ? asset($logo) : asset('assets/img/logo.svg');

        return view('payment.razorpay', [
            'session' => $session,
            'businessName' => $siteName,
            'businessLogo' => $businessLogo,
            'razorpayKey' => RazorpayService::publicKey(),
        ]);
    }

    public function createOrder(Request $request)
    {
        $request->validate([
            'payment_session_uuid' => 'required|uuid',
        ]);

        $session = PaymentSession::where('uuid', $request->input('payment_session_uuid'))
            ->where('status', PaymentSession::STATUS_PENDING)
            ->firstOrFail();

        try {
            // One order per session: verify() only accepts this order, so a retry
            // must not replace an order the customer may already be paying.
            if (! $session->razorpay_order_id) {
                $order = RazorpayService::createOrder(
                    (float) $session->amount,
                    'ps_'.$session->id
                );

                PaymentSession::whereKey($session->id)
                    ->whereNull('razorpay_order_id')
                    ->update(['razorpay_order_id' => $order['id']]);
                $session->refresh();
            }

            return response()->json([
                'status' => true,
                'order_id' => $session->razorpay_order_id,
                'amount' => (int) round(((float) $session->amount) * 100),
                'currency' => 'INR',
                'key' => RazorpayService::publicKey(),
                'name' => $session->customer_name,
                'email' => $session->customer_email,
                'contact' => $session->customer_phone,
                'description' => 'HolidayKart booking payment',
            ]);
        } catch (\Throwable $e) {
            Log::error('Razorpay createOrder failed: '.$e->getMessage());

            return response()->json([
                'status' => false,
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    public function verify(Request $request)
    {
        $data = $request->validate([
            'payment_session_uuid' => 'required|uuid',
            'razorpay_order_id' => 'required|string',
            'razorpay_payment_id' => 'required|string',
            'razorpay_signature' => 'required|string',
        ]);

        $session = PaymentSession::where('uuid', $data['payment_session_uuid'])->firstOrFail();

        if ($session->isPaid()) {
            return $this->redirectAfterSuccess($session);
        }

        // A valid signature only proves the payment is real, not that it was made for this session.
        if (! hash_equals((string) $session->razorpay_order_id, $data['razorpay_order_id'])) {
            Log::warning("Razorpay order mismatch for session {$session->uuid}");

            return redirect()->route('cart')->withErrors('This payment does not match your booking. Please contact support.');
        }

        try {
            RazorpayService::verifySignature(
                $data['razorpay_order_id'],
                $data['razorpay_payment_id'],
                $data['razorpay_signature']
            );

            $payment = RazorpayService::fetchPayment($data['razorpay_payment_id']);
            $status = $payment['status'] ?? '';
            $paidPaise = (int) ($payment['amount'] ?? 0);
            $expectedPaise = (int) round(((float) $session->amount) * 100);

            if (! in_array($status, ['captured', 'authorized'], true)) {
                $session->status = PaymentSession::STATUS_FAILED;
                $session->save();

                return redirect()->route('cart')->withErrors('Payment was not completed. Please try again.');
            }

            if ($paidPaise !== $expectedPaise) {
                Log::warning("Razorpay amount mismatch session {$session->uuid}: paid={$paidPaise} expected={$expectedPaise}");
                $session->status = PaymentSession::STATUS_FAILED;
                $session->save();

                return redirect()->route('cart')->withErrors('Payment amount mismatch. Please contact support.');
            }

            $session->razorpay_order_id = $data['razorpay_order_id'];
            $session->razorpay_payment_id = $data['razorpay_payment_id'];
            $session->razorpay_signature = $data['razorpay_signature'];
            $session->save();

            if ($session->type === PaymentSession::TYPE_CART) {
                $result = $this->paymentCheckoutService->fulfillCartSession($session);
                session()->forget('cart');

                return view('frontend.cart-success', [
                    'createdBookings' => $result['created'],
                    'name' => $result['name'],
                    'email' => $result['email'],
                    'paymentSuccess' => true,
                ]);
            }

            $booking = $this->paymentCheckoutService->fulfillBookingSession($session);

            return redirect()
                ->route('payment.razorpay.success', ['uuid' => $session->uuid])
                ->with('success', 'Payment successful! Your booking is confirmed.');
        } catch (SignatureVerificationError $e) {
            Log::error('Razorpay signature failed: '.$e->getMessage());
            $session->status = PaymentSession::STATUS_FAILED;
            $session->save();

            return redirect()->route('cart')->withErrors('Payment verification failed. Please try again.');
        } catch (\Throwable $e) {
            Log::error('Razorpay verify failed: '.$e->getMessage());
            $session->status = PaymentSession::STATUS_FAILED;
            $session->save();

            return redirect()->route('cart')->withErrors('Payment could not be completed: '.$e->getMessage());
        }
    }

    public function cancel(Request $request)
    {
        $uuid = $request->input('payment_session_uuid');
        $session = PaymentSession::where('uuid', $uuid)->first();

        if ($session && $session->isPending()) {
            $session->status = PaymentSession::STATUS_CANCELLED;
            $session->save();
        }

        if ($session && in_array($session->type, [PaymentSession::TYPE_BOOKING, PaymentSession::TYPE_TRANSFER], true)) {
            return redirect()
                ->route('user.bookings')
                ->withErrors('Payment was cancelled. You can pay later from My Bookings.');
        }

        return redirect()->route('cart')->withErrors('Payment was cancelled. Your cart is still available.');
    }

    public function success(string $uuid)
    {
        $session = PaymentSession::where('uuid', $uuid)->firstOrFail();

        return view('payment.success', [
            'session' => $session,
        ]);
    }

    public function payBooking(string $bookingId)
    {
        if (! RazorpayService::isEnabled()) {
            return back()->withErrors('Online payment is not available right now.');
        }

        $customer = Auth::guard('customer')->user();
        $booking = Booking::where('booking_id', $bookingId)->firstOrFail();

        if (! $this->customerOwnsPackageBooking($customer, $booking)) {
            abort(403);
        }

        if (strtolower((string) $booking->payment_status) === 'paid') {
            return redirect()->route('user.bookings')->with('success', 'This booking is already paid.');
        }

        $baseCurrency = $booking->package
            ? CurrencyFormatter::codeForPackage($booking->package)
            : 'INR';

        $amount = RazorpayService::amountInInr((float) $booking->total_amount, $baseCurrency);

        if ($amount < 1) {
            return back()->withErrors('Nothing to pay for this booking.');
        }

        $session = PaymentSession::create([
            'type' => PaymentSession::TYPE_BOOKING,
            'amount' => $amount,
            'currency' => 'INR',
            'status' => PaymentSession::STATUS_PENDING,
            'booking_id' => $booking->id,
            'customer_id' => $customer?->id,
            'customer_name' => $booking->customer_name,
            'customer_email' => $booking->email,
            'customer_phone' => $booking->phone,
            'cart_payload' => [
                'title' => $booking->package?->title ?? 'Package booking',
                'ref' => $booking->booking_id,
                'base_currency' => $baseCurrency,
                'base_amount' => (float) $booking->total_amount,
            ],
        ]);

        return redirect()->route('payment.razorpay.show', ['uuid' => $session->uuid]);
    }

    public function payTransfer(string $bookingRef)
    {
        if (! RazorpayService::isEnabled()) {
            return back()->withErrors('Online payment is not available right now.');
        }

        $customer = Auth::guard('customer')->user();
        $booking = TransferBooking::with('transferRoute.tradingCountry')
            ->where('booking_ref', $bookingRef)
            ->firstOrFail();

        if (! $this->customerOwnsTransferBooking($customer, $booking)) {
            abort(403);
        }

        if (strtolower((string) $booking->payment_status) === 'paid') {
            return redirect()->route('user.bookings')->with('success', 'This booking is already paid.');
        }

        $amount = RazorpayService::amountInInr((float) $booking->quoted_price, $booking->currencyCode());

        if ($amount < 1) {
            return back()->withErrors('Nothing to pay for this booking.');
        }

        $session = PaymentSession::create([
            'type' => PaymentSession::TYPE_TRANSFER,
            'amount' => $amount,
            'currency' => 'INR',
            'status' => PaymentSession::STATUS_PENDING,
            'transfer_booking_id' => $booking->id,
            'customer_id' => $customer?->id,
            'customer_name' => $booking->customer_name,
            'customer_email' => $booking->customer_email,
            'customer_phone' => $booking->customer_phone,
            'cart_payload' => [
                'title' => $booking->transferRoute?->title ?? 'Transfer booking',
                'ref' => $booking->booking_ref,
                'base_currency' => $booking->currencyCode(),
                'base_amount' => (float) $booking->quoted_price,
            ],
        ]);

        return redirect()->route('payment.razorpay.show', ['uuid' => $session->uuid]);
    }

    private function redirectAfterSuccess(PaymentSession $session)
    {
        if ($session->type === PaymentSession::TYPE_CART) {
            $created = $session->cart_payload['created_bookings'] ?? [];

            return view('frontend.cart-success', [
                'createdBookings' => $created,
                'name' => $session->customer_name ?? '',
                'email' => $session->customer_email ?? '',
                'paymentSuccess' => true,
            ]);
        }

        return redirect()->route('payment.razorpay.success', ['uuid' => $session->uuid]);
    }

    private function customerOwnsPackageBooking($customer, Booking $booking): bool
    {
        if (! $customer) {
            return false;
        }

        return (int) $booking->customer_id === (int) $customer->id
            || strcasecmp((string) $booking->email, (string) $customer->email) === 0;
    }

    private function customerOwnsTransferBooking($customer, TransferBooking $booking): bool
    {
        if (! $customer) {
            return false;
        }

        return (int) $booking->customer_id === (int) $customer->id
            || strcasecmp((string) $booking->customer_email, (string) $customer->email) === 0;
    }
}
