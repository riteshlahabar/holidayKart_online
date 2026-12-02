<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\TransferBooking;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    public function index(Request $request)
    {
        $status = $request->status;
        $startDate = $request->start_date;
        $endDate = $request->end_date;

        // 1. Package Bookings Query
        $pQuery = Booking::with('package');
        if ($status) {
            $pQuery->where('booking_status', $status);
        }
        if ($startDate) {
            $pQuery->whereDate('created_at', '>=', $startDate);
        }
        if ($endDate) {
            $pQuery->whereDate('created_at', '<=', $endDate);
        }
        $bookings = $pQuery->latest()->get();

        // 2. Transfer Bookings Query
        $tQuery = TransferBooking::with('transferRoute.tradingCountry');
        if ($status) {
            // Match status lowercase/uppercase
            $tQuery->where('status', 'like', $status);
        }
        if ($startDate) {
            $tQuery->whereDate('created_at', '>=', $startDate);
        }
        if ($endDate) {
            $tQuery->whereDate('created_at', '<=', $endDate);
        }
        $transferBookings = $tQuery->latest()->get();

        // Aggregates
        $totalBookingsCount = $bookings->count() + $transferBookings->count();
        $confirmedBookingsCount = $bookings->whereIn('booking_status', ['Confirmed', 'Completed', 'Approved', 'Vendor Confirmed'])->count() +
                                  $transferBookings->whereIn('status', ['confirmed', 'completed', 'approved', 'vendor_confirmed', 'Confirmed', 'Completed'])->count();

        // Financials
        $totalRevenue = 0.00;
        $totalVendorPayout = 0.00;
        $totalAdminCommission = 0.00;
        $totalDiscounts = 0.00;
        $totalNetProfit = 0.00;

        // Package Bookings aggregation (priced per person)
        foreach ($bookings as $b) {
            if (strtolower($b->booking_status) === 'cancelled') {
                continue;
            }

            $persons = intval($b->persons ?: 1);
            $fin = $b->financialBreakdown();
            $base = $fin['base'];
            $comm = $fin['commission'];
            $disc = $fin['discount'];

            $payout = $base * $persons;
            $commission = $comm * $persons;
            $discount = $disc * $persons;
            $revenue = floatval($b->total_amount);

            $totalRevenue += $revenue;
            $totalVendorPayout += $payout;
            $totalAdminCommission += $commission;
            $totalDiscounts += $discount;
            $totalNetProfit += ($commission - $discount);
        }

        // Transfer Bookings aggregation (flat price per trip)
        foreach ($transferBookings as $tb) {
            if (strtolower($tb->status) === 'cancelled') {
                continue;
            }

            $base = floatval($tb->base_price ?: ($tb->transferRoute->base_price ?? 0));
            $comm = floatval($tb->admin_commission ?: ($tb->transferRoute->admin_commission ?? 0));
            $disc = floatval($tb->discount ?: ($tb->transferRoute->discount ?? 0));

            $payout = $base;
            $commission = $comm;
            $discount = $disc;
            $revenue = floatval($tb->quoted_price);

            $totalRevenue += $revenue;
            $totalVendorPayout += $payout;
            $totalAdminCommission += $commission;
            $totalDiscounts += $discount;
            $totalNetProfit += ($commission - $discount);
        }

        return view('admin.reports.index', compact(
            'bookings',
            'transferBookings',
            'totalBookingsCount',
            'confirmedBookingsCount',
            'totalRevenue',
            'totalVendorPayout',
            'totalAdminCommission',
            'totalDiscounts',
            'totalNetProfit'
        ));
    }
}
