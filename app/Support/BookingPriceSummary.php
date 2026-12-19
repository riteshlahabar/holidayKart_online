<?php

namespace App\Support;

use App\Models\Booking;
use App\Models\Setting;
use App\Models\TransferBooking;

/** Price lines for a ticket. The lines always add up to the stored total. */
class BookingPriceSummary
{
    /**
     * @return array{subtotal: float, taxes: list<array{label: string, amount: float}>, points: float, discount: float, adjustment: float, total: float, total_label: string}
     */
    public static function for(Booking|TransferBooking $booking): array
    {
        $total = (float) ($booking instanceof TransferBooking ? $booking->quoted_price : $booking->total_amount);
        $subtotal = (float) $booking->subtotal_amount;
        $tax = (float) $booking->tax_amount;

        // Customise bookings keep the tax split in activity_meta; the columns hold the gross price.
        $meta = $booking instanceof Booking ? ($booking->activity_meta ?? []) : [];
        if (! empty($meta['is_custom']) && isset($meta['subtotal'])) {
            $subtotal = (float) $meta['subtotal'];
            $tax = (float) ($meta['tax_amount'] ?? 0);
        }

        $taxes = self::taxLines($booking->tax_breakdown, $tax);
        $taxTotal = array_sum(array_column($taxes, 'amount'));

        // Old bookings saved before the price breakdown existed.
        if ($subtotal <= 0) {
            $subtotal = max(0.0, $total - $taxTotal);
        }

        // Coupon amounts are not stored on the booking, so whatever points do not explain is a discount.
        $gap = round($subtotal + $taxTotal - $total, 2);
        $pointsValue = (int) $booking->points_redeemed * (float) Setting::get('points_value', 1.0);
        $points = round(min($pointsValue, max(0.0, $gap)), 2);

        return [
            'subtotal' => $subtotal,
            'taxes' => $taxes,
            'points' => $points,
            'discount' => round(max(0.0, $gap - $points), 2),
            'adjustment' => round(max(0.0, -$gap), 2),
            'total' => $total,
            'total_label' => self::totalLabel($booking),
        ];
    }

    public static function totalLabel(Booking|TransferBooking $booking): string
    {
        return strtolower((string) $booking->payment_status) === 'paid' ? 'Amount Paid' : 'Amount Payable';
    }

    /**
     * @return list<array{label: string, amount: float}>
     */
    private static function taxLines(mixed $breakdown, float $tax): array
    {
        if (is_array($breakdown) && $breakdown !== []) {
            return array_values(array_map(fn (array $line) => [
                'label' => ($line['name'] ?? 'Tax').' ('.number_format((float) ($line['percentage'] ?? 0), 2).'%)',
                'amount' => (float) ($line['amount'] ?? 0),
            ], $breakdown));
        }

        return $tax > 0 ? [['label' => 'Tax', 'amount' => $tax]] : [];
    }
}
