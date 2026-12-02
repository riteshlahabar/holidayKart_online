<?php

namespace App\Http\Controllers;

use App\Models\Destination;
use App\Models\TradingCountry;
use App\Models\TransferRoute;
use App\Models\TransferVehicle;
use App\Models\TravelPackage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class CustomPackageController extends Controller
{
    public function build()
    {
        $destinations = Destination::all();

        $transferRoutes = collect();
        if (Schema::hasTable('transfer_routes')) {
            $transferRoutes = TransferRoute::active()->with('taxes')->orderBy('sort_order')->get();
        }

        $activities = TravelPackage::with(['taxes', 'tradingCountry'])
            ->where('type', 'activity')
            ->where('status', 'published')
            ->get();

        $vehicles = TransferVehicle::active()->get();

        // Meal options (defined in Baht / THB)
        $meals = [
            [
                'id' => 'breakfast',
                'name' => 'Premium Breakfast Buffet',
                'price' => 300, // THB
                'description' => 'A variety of continental and local breakfast options.'
            ],
            [
                'id' => 'lunch',
                'name' => 'Gourmet Lunch',
                'price' => 600, // THB
                'description' => 'Multi-cuisine buffet lunch at selected resort.'
            ],
            [
                'id' => 'dinner',
                'name' => 'Sunset Seafood Dinner',
                'price' => 900, // THB
                'description' => 'Exquisite seafood dinner experience with scenic view.'
            ],
        ];

        return view('frontend.packages.custom-builder', compact(
            'destinations',
            'transferRoutes',
            'activities',
            'vehicles',
            'meals'
        ));
    }

    public function addToCart(Request $request)
    {
        $data = $request->validate([
            'travel_date' => 'required|date|after_or_equal:today',
            'days' => 'required|integer|min:1|max:30',
            'adults' => 'required|integer|min:1',
            'children' => 'nullable|integer|min:0',
            'infants' => 'nullable|integer|min:0',
            'notes' => 'nullable|string',
            'days_data' => 'required|array',
            'subtotal' => 'required|numeric|min:0',
            'tax_amount' => 'required|numeric|min:0',
            'total_price' => 'required|numeric|min:0',
        ]);

        $customPackagePlaceholderId = $this->getCustomPackagePlaceholderId();

        $cart = session()->get('cart', []);

        $adults = (int)$data['adults'];
        $children = (int)($data['children'] ?? 0);
        $infants = (int)($data['infants'] ?? 0);

        $item = [
            'id' => uniqid('custom_'),
            'type' => 'package',
            'package_id' => $customPackagePlaceholderId,
            'is_custom' => true,
            'title' => 'Customized Holiday Package (' . $data['days'] . ' Days)',
            'travel_date' => $data['travel_date'],
            'adults' => $adults,
            'children' => $children,
            'infants' => $infants,
            'persons' => $adults + $children + $infants,
            'notes' => $data['notes'] ?? '',
            'days_data' => $data['days_data'],
            'subtotal' => (float)$data['subtotal'],
            'tax_amount' => (float)$data['tax_amount'],
            'total_price' => (float)$data['total_price'],
            'currency_code' => 'THB',
            'currency_symbol' => '฿',
        ];

        $cart[] = $item;
        session()->put('cart', $cart);

        return response()->json([
            'success' => true,
            'redirect' => route('cart')
        ]);
    }

    private function getCustomPackagePlaceholderId()
    {
        $package = TravelPackage::where('slug', 'custom-package')->first();
        if (!$package) {
            $tc = TradingCountry::first();
            $package = TravelPackage::create([
                'title' => 'Customized Package Placeholder',
                'slug' => 'custom-package',
                'description' => 'User customized package',
                'price' => 0,
                'discount_price' => 0,
                'duration' => 'Custom',
                'location' => 'Custom',
                'country' => 'Thailand',
                'trading_country_id' => $tc ? $tc->id : 1,
                'status' => 'published',
                'type' => 'package',
            ]);
        }
        return $package->id;
    }
}
