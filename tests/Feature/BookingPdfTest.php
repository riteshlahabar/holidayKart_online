<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Customer;
use App\Models\PaymentSession;
use App\Models\Setting;
use App\Models\TradingCountry;
use App\Models\TransferBooking;
use App\Models\TravelPackage;
use App\Models\User;
use App\Services\BookingPdfService;
use App\Support\BookingPdfAccess;
use App\Support\BookingPriceSummary;
use App\Support\CurrencyFormatter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class BookingPdfTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Http::fake();
        Setting::set('points_value', '1');
    }

    public function test_reference_alone_does_not_open_a_ticket(): void
    {
        $booking = $this->booking();
        $transfer = $this->transfer();

        $this->get(route('booking.pdf', $booking->booking_id))->assertRedirect(route('user.login'));
        $this->get(route('transfer.pdf', $transfer->booking_ref))->assertRedirect(route('user.login'));
        $this->get(route('booking.pdf', 'HK-000000'))->assertRedirect(route('user.login'));

        $this->actingAs($this->customer('other@example.com'), 'customer');
        $this->get(route('booking.pdf', $booking->booking_id))->assertNotFound();
        $this->get(route('transfer.pdf', $transfer->booking_ref))->assertNotFound();
    }

    public function test_signed_link_opens_a_ticket_and_tampering_breaks_it(): void
    {
        $booking = $this->booking();
        $other = $this->booking();

        $url = BookingPdfAccess::signedUrl($booking);
        $this->assertPdf($url);
        $this->assertPdf(BookingPdfAccess::signedUrl($this->transfer()));
        $this->get(str_replace($booking->booking_id, $other->booking_id, $url))->assertRedirect(route('user.login'));
    }

    public function test_owner_sees_download_buttons_and_can_open_both_tickets(): void
    {
        $customer = $this->customer('owner@example.com');
        $booking = $this->booking(['customer_id' => $customer->id]);
        $transfer = $this->transfer(['customer_id' => $customer->id]);

        $this->actingAs($customer, 'customer');
        $this->get(route('user.bookings'))->assertOk()
            ->assertSee(route('booking.pdf', $booking->booking_id))
            ->assertSee(route('transfer.pdf', $transfer->booking_ref));
        $this->assertPdf(route('booking.pdf', $booking->booking_id));
        $this->assertPdf(route('transfer.pdf', $transfer->booking_ref));
    }

    public function test_guest_can_download_only_in_the_browser_that_booked(): void
    {
        $package = $this->package();

        $response = $this->post(route('book.submit'), [
            'package_id' => $package->id, 'travel_date' => now()->addDays(20)->toDateString(), 'persons' => 2, 'adults' => 2,
            'customer_name' => 'Guest', 'email' => 'guest@example.com', 'phone' => '9876543210',
        ]);
        $booking = Booking::firstOrFail();
        $pdf = route('booking.pdf', $booking->booking_id);

        $response->assertRedirect(route('booking.success', ['id' => $booking->booking_id]));
        $this->get(route('booking.success', $booking->booking_id))->assertOk()->assertSee($pdf);
        $this->assertPdf($pdf);

        $this->flushSession();
        $this->get(route('booking.success', $booking->booking_id))->assertOk()->assertDontSee($pdf);
        $this->get($pdf)->assertRedirect(route('user.login'));
    }

    public function test_staff_need_the_bookings_permission(): void
    {
        $url = route('booking.pdf', $this->booking()->booking_id);
        $staff = fn (string $email, array $permissions) => User::create([
            'name' => 'Staff', 'email' => $email, 'password' => 'password', 'role' => 'staff', 'permissions' => $permissions,
        ]);

        $this->actingAs($staff('a@example.com', ['blog']), 'web')->get($url)->assertRedirect(route('user.login'));
        $this->actingAs($staff('b@example.com', ['bookings']), 'web');
        $this->assertPdf($url);
    }

    public function test_total_is_only_called_paid_when_paid(): void
    {
        $this->assertStringContainsString('Amount Payable:', $this->html($this->booking()));
        $this->assertStringContainsString('Amount Paid:', $this->html($this->booking(['payment_status' => 'Paid'])));
        $this->assertStringContainsString('Amount Payable:', $this->html($this->transfer()));
        $this->assertStringContainsString('Amount Paid:', $this->html($this->transfer(['payment_status' => 'Paid'])));
    }

    public function test_coupon_and_points_are_shown_and_lines_add_up(): void
    {
        $prices = ['subtotal_amount' => 9360, 'tax_amount' => 468, 'points_redeemed' => 100, 'tax_breakdown' => [['name' => 'IGST', 'percentage' => 5, 'amount' => 468]]];

        foreach ([$this->booking($prices + ['total_amount' => 9228]), $this->transfer($prices + ['quoted_price' => 9228])] as $booking) {
            $summary = BookingPriceSummary::for($booking);

            $this->assertSame(100.0, $summary['points']);
            $this->assertSame(500.0, $summary['discount']);
            $this->assertSame(0.0, $summary['adjustment']);
            $this->assertStringContainsString('Coupon / Other Discount:', $this->html($booking));
        }

        $plain = BookingPriceSummary::for($this->booking());
        $this->assertSame([0.0, 0.0, 0.0], [$plain['points'], $plain['discount'], $plain['adjustment']]);
    }

    public function test_custom_ticket_shows_plan_tax_and_its_own_currency(): void
    {
        $booking = $this->booking([
            'subtotal_amount' => 10500, 'tax_amount' => 0, 'total_amount' => 10500, 'activity_meta' => $this->customMeta(2),
        ]);
        $html = $this->html($booking);

        foreach (['Phuket, Krabi (2 Days)', 'Day 1', 'Day 2', 'Airport to Hotel', 'Vehicle: Sedan x 1', 'Tax:', '$ 500', '$ 10,500'] as $text) {
            $this->assertStringContainsString($text, $html);
        }
        $this->assertStringNotContainsString('Discount', $html);
        $this->assertSame('USD', CurrencyFormatter::codeForBooking($booking));
    }

    public function test_package_amounts_are_in_rupees_on_my_bookings_and_pdf(): void
    {
        Cache::put('hk_exchange_rates_usd', ['USD' => 1, 'THB' => 35, 'INR' => 87.5]);
        $customer = $this->customer('owner@example.com');
        $booking = $this->booking(['customer_id' => $customer->id, 'display_currency_code' => 'THB']);

        $this->assertStringContainsString('INR 22,500', $this->html($booking));
        $this->assertStringNotContainsString('THB', $this->html($booking));
        $this->actingAs($customer, 'customer')->get(route('user.bookings'))->assertOk()
            ->assertSee('₹ 22,500')->assertDontSee('฿9,000');

        // A paid ticket keeps the amount that was paid when rates move.
        $session = PaymentSession::create(['type' => 'booking', 'amount' => 22000, 'currency' => 'INR', 'status' => 'paid', 'booking_id' => $booking->id]);
        $booking->update(['payment_status' => 'Paid', 'payment_session_id' => $session->id]);
        $this->assertStringContainsString('INR 22,000', $this->html($booking->fresh()));
    }

    public function test_without_rates_the_original_currency_is_shown(): void
    {
        Cache::put('hk_exchange_rates_usd', []);

        $this->assertStringContainsString('THB 9,000', $this->html($this->booking(['display_currency_code' => 'INR'])));
    }

    public function test_normal_tickets_fit_on_one_page(): void
    {
        $notes = "Pickup Time: 09:00\nHotel Name: Patong Resort\nPlease arrange a child seat.";

        $this->assertSame(1, $this->pages($this->booking(['notes' => $notes])));
        $this->assertSame(1, $this->pages($this->transfer(['notes' => $notes, 'flight_number' => 'TG 316'])));
        $this->assertSame(1, $this->pages($this->booking(['notes' => $notes, 'activity_meta' => $this->customMeta(2)])));
    }

    private function html(Booking|TransferBooking $booking): string
    {
        return BookingPdfService::make($booking)->getDomPDF()->outputHtml();
    }

    private function pages(Booking|TransferBooking $booking): int
    {
        $pdf = BookingPdfService::make($booking);
        $pdf->output();

        return $pdf->getDomPDF()->getCanvas()->get_page_count();
    }

    private function assertPdf(string $url): void
    {
        $response = $this->get($url)->assertOk();
        $this->assertStringStartsWith('%PDF', (string) $response->getContent());
    }

    private function customer(string $email): Customer
    {
        return Customer::create(['name' => 'Customer', 'email' => $email, 'phone' => '9876543210', 'password' => 'password']);
    }

    private function package(): TravelPackage
    {
        $country = TradingCountry::firstOrCreate(['code' => 'TH'], ['name' => 'Thailand', 'currency_code' => 'THB', 'currency_symbol' => '฿', 'is_active' => true]);

        return TravelPackage::firstOrCreate(['slug' => 'phuket'], [
            'title' => 'Phuket Beach', 'description' => 'd', 'price' => 5000, 'discount_price' => 4500, 'duration' => '3 Days',
            'location' => 'Phuket', 'country' => 'Thailand', 'trading_country_id' => $country->id, 'status' => 'published', 'type' => 'package',
        ]);
    }

    private function booking(array $data = []): Booking
    {
        return Booking::create($data + [
            'package_id' => $this->package()->id, 'customer_name' => 'Test Customer', 'email' => 'someone@example.com', 'phone' => '9876543210',
            'travel_date' => now()->addDays(20)->toDateString(), 'persons' => 2, 'booking_status' => 'Pending', 'payment_status' => 'Pending',
            'subtotal_amount' => 9000, 'tax_amount' => 0, 'total_amount' => 9000,
        ])->fresh();
    }

    private function transfer(array $data = []): TransferBooking
    {
        return TransferBooking::create($data + [
            'booking_ref' => 'TRF-'.strtoupper(uniqid()), 'customer_name' => 'Test Customer', 'customer_email' => 'someone@example.com',
            'customer_phone' => '9876543210', 'pickup_custom' => 'Phuket Airport', 'dropoff_custom' => 'Patong', 'pickup_time' => '09:00',
            'travel_date' => now()->addDays(20)->toDateString(), 'passengers' => 2, 'status' => 'pending', 'payment_status' => 'Pending',
            'subtotal_amount' => 1200, 'tax_amount' => 0, 'quoted_price' => 1200, 'source_currency_code' => 'THB', 'source_currency_symbol' => '฿',
        ])->fresh();
    }

    private function customMeta(int $days): array
    {
        $plan = [];
        for ($day = 1; $day <= $days; $day++) {
            $plan[] = ['day' => $day, 'city' => 'Phuket', 'items' => [
                ['type' => 'transfer', 'title' => 'Airport to Hotel', 'vehicle_label' => 'Sedan', 'vehicle_qty' => 1, 'quote' => ['subtotal' => 2000]],
                ['type' => 'activity', 'title' => 'Island Tour', 'activity_service_mode' => 'sic', 'quote' => ['subtotal' => 3000]],
            ]];
        }

        return [
            'is_custom' => true, 'title' => 'Phuket, Krabi (2 Days)', 'custom_data' => $plan,
            'subtotal' => 10000, 'tax_amount' => 500, 'currency_code' => 'USD', 'currency_symbol' => '$',
        ];
    }
}
