<?php

namespace App\Http\Controllers;

use App\Models\Coupon;
use App\Models\Customer;
use App\Models\PaymentSession;
use App\Models\Setting;
use App\Models\TransferBooking;
use App\Models\TransferRoute;
use App\Models\TransferVehicle;
use App\Models\TravelPackage;
use App\Services\BookingService;
use App\Services\RazorpayService;
use App\Services\TransferBookingService;
use App\Support\BookingPdfAccess;
use App\Support\CurrencyFormatter;
use App\Support\IndianStates;
use App\Support\TransferBookingRules;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class CartController extends Controller
{
    protected $bookingService;

    protected $transferBookingService;

    public function __construct(
        BookingService $bookingService,
        TransferBookingService $transferBookingService
    ) {
        $this->bookingService = $bookingService;
        $this->transferBookingService = $transferBookingService;
    }

    public function index(Request $request)
    {
        $cart = $this->enrichCartWithCurrency(session('cart', []));
        $cart = $this->enrichCartWithActivityMeta($cart);
        session(['cart' => $cart]);
        $guestContact = $this->resolveGuestContactFromCart($cart);
        $activityCatalogs = $this->buildActivityCatalogs($cart);
        $cartHasActivities = collect($cart)->contains(fn ($item) => ! empty($item['is_activity']));
        $activityVehicles = $cartHasActivities ? TransferVehicle::forActivityBooking() : collect();
        $vehicleTypesMap = TransferVehicle::types();
        $loggedInCustomer = Auth::guard('customer')->user();
        $cartHasTransfers = collect($cart)->contains(fn ($item) => ($item['type'] ?? '') === 'transfer');
        $customerHasIdentityDocs = $loggedInCustomer?->hasIdentityDocuments() ?? false;

        return view('frontend.cart', compact(
            'cart',
            'guestContact',
            'activityCatalogs',
            'activityVehicles',
            'vehicleTypesMap',
            'cartHasTransfers',
            'customerHasIdentityDocs',
        ));
    }

    /**
     * @param  array<int, array<string, mixed>>  $cart
     * @return array<string, array<string, mixed>>
     */
    private function buildActivityCatalogs(array $cart): array
    {
        $packageIds = collect($cart)
            ->where('type', 'package')
            ->filter(fn ($item) => ! empty($item['is_activity']))
            ->pluck('package_id')
            ->filter()
            ->unique();

        if ($packageIds->isEmpty()) {
            return [];
        }

        $packages = TravelPackage::with(['taxes', 'tradingCountry'])
            ->whereIn('id', $packageIds)
            ->get()
            ->keyBy('id');

        $catalogs = [];
        foreach ($cart as $item) {
            if (empty($item['is_activity']) || empty($item['package_id'])) {
                continue;
            }
            $package = $packages->get($item['package_id']);
            if ($package) {
                $catalogs[$item['id']] = $this->buildActivityCatalog($package);
            }
        }

        return $catalogs;
    }

    /**
     * @return array<string, mixed>
     */
    private function buildActivityCatalog(TravelPackage $package): array
    {
        $mapRoutes = function (array $routes, string $mode) use ($package) {
            return collect($routes)->map(function ($route, int $idx) use ($package, $mode) {
                $path = trim(($route['from'] ?? '').' → '.($route['to'] ?? ''), ' →');

                return [
                    'index' => $idx,
                    'title' => $route['title'] ?? ('Route '.($idx + 1)),
                    'from' => $route['from'] ?? '',
                    'to' => $route['to'] ?? '',
                    'path' => $path !== '' ? $path : null,
                    'price' => $package->routeSalePrice($route, $mode),
                    'spots' => collect($route['spots'] ?? [])->map(function ($spot) {
                        $adultPrice = (float) ($spot['price'] ?? 0);
                        $childPrice = array_key_exists('child_price', $spot) && $spot['child_price'] !== null && $spot['child_price'] !== ''
                            ? (float) $spot['child_price']
                            : $adultPrice;

                        return [
                            'name' => $spot['name'] ?? '',
                            'price' => $adultPrice,
                            'child_price' => $childPrice,
                        ];
                    })->filter(fn ($spot) => $spot['name'] !== '')->values()->all(),
                    'activity_vehicles' => $mode === 'pvt' ? $package->routeActivityVehicles($route) : [],
                ];
            })->values()->all();
        };

        return [
            'sic' => $mapRoutes($package->sicRoutes(), 'sic'),
            'pvt' => $mapRoutes($package->pvtRoutes(), 'pvt'),
            'taxes' => $package->taxes->where('is_active', true)->map(fn ($tax) => [
                'name' => $tax->name,
                'percentage' => (float) $tax->percentage,
            ])->values()->all(),
            'offers_both' => $package->offersBothServices(),
        ];
    }

    /**
     * @param  array<int, array<string, mixed>>  $cart
     * @return array<int, array<string, mixed>>
     */
    private function enrichCartWithActivityMeta(array $cart): array
    {
        $packageIds = collect($cart)->where('type', 'package')->pluck('package_id')->filter()->unique();
        $packages = TravelPackage::with('taxes')->whereIn('id', $packageIds)->get()->keyBy('id');

        $transferRouteIds = collect($cart)->where('type', 'transfer')->pluck('transfer_route_id')->filter()->unique();
        $transferRoutes = TransferRoute::with('taxes')->whereIn('id', $transferRouteIds)->get()->keyBy('id');
        $transferVehicles = TransferVehicle::transportTypeOptions();

        return array_map(function (array $item) use ($packages, $transferRoutes, $transferVehicles) {
            $item['admin_discount'] = 0.0;

            if ($item['type'] === 'package' && ! empty($item['package_id'])) {
                $package = $packages->get($item['package_id']);
                if ($package) {
                    $item['is_activity'] = $package->isActivity();
                    $item['offers_both_services'] = $package->offersBothServices();
                    $item['taxes_config'] = $this->taxesConfigForPackage($package);

                    if ($package->isActivity() && ! $package->offersBothServices()) {
                        $item['activity_service_mode'] = $package->offersPvt() && ! $package->offersSic() ? 'pvt' : 'sic';
                    }

                    if ($item['offers_both_services']) {
                        $item['sic_price'] = $package->displayPrice('sic');
                        $item['pvt_price'] = $package->displayPrice('pvt');
                    }

                    // Calculate discount
                    if ($package->isActivity()) {
                        $serviceMode = $item['activity_service_mode'] ?? null;
                        if (! $serviceMode && ! $package->offersBothServices()) {
                            $serviceMode = $package->offersPvt() && ! $package->offersSic() ? 'pvt' : 'sic';
                        }
                        if ($serviceMode) {
                            $routes = $package->activityRoutes($serviceMode);
                            $routeIndex = (int) ($item['activity_route_index'] ?? 0);
                            $route = $routes[$routeIndex] ?? null;
                            if ($route) {
                                $item['admin_discount'] = floatval($route['discount'] ?? 0) * intval($item['persons']);
                            }
                        }
                    } else {
                        $item['admin_discount'] = floatval($package->discount) * intval($item['persons']);
                    }

                    $item = $this->appendActivityDisplayMeta($package, $item);
                }
            } elseif ($item['type'] === 'transfer' && ! empty($item['transfer_route_id'])) {
                $route = $transferRoutes->get($item['transfer_route_id']);
                if ($route) {
                    $item['taxes_config'] = $route->taxes->where('is_active', true)->map(fn ($tax) => [
                        'id' => $tax->id,
                        'name' => $tax->name,
                        'percentage' => (float) $tax->percentage,
                    ])->values()->all();

                    $totalDiscount = 0.0;
                    $mix = $item['vehicle_selection'] ?? [];
                    if (! empty($mix)) {
                        foreach ($mix as $type => $qty) {
                            $option = collect($transferVehicles)->firstWhere('type', $type);
                            if ($option && ! empty($option['vehicle_id'])) {
                                $breakdown = $route->vehicleBreakdownFor((int) $option['vehicle_id']);
                                $totalDiscount += floatval($breakdown['discount'] ?? 0) * intval($qty);
                            }
                        }
                    } else {
                        $totalDiscount = floatval($route->discount);
                    }
                    $item['admin_discount'] = $totalDiscount;
                }
            }

            return $item;
        }, $cart);
    }

    /**
     * @param  array<string, mixed>  $item
     * @return array<string, mixed>
     */
    private function appendActivityDisplayMeta(TravelPackage $package, array $item): array
    {
        if (! $package->isActivity()) {
            return $item;
        }

        $item['sic_route_count'] = count($package->sicRoutes());
        $item['pvt_route_count'] = count($package->pvtRoutes());

        $serviceMode = $item['activity_service_mode'] ?? null;
        if (! $serviceMode && ! $package->offersBothServices()) {
            $serviceMode = $package->offersPvt() && ! $package->offersSic() ? 'pvt' : 'sic';
        }

        if (! $serviceMode) {
            return $item;
        }

        $routes = $package->activityRoutes($serviceMode);
        $routeIndex = (int) ($item['activity_route_index'] ?? 0);
        $route = $routes[$routeIndex] ?? null;

        if ($route) {
            $item['route_title'] = $route['title'] ?? ('Route '.($routeIndex + 1));
            $item['route_from'] = $route['from'] ?? '';
            $item['route_to'] = $route['to'] ?? '';
            $path = trim(($route['from'] ?? '').' → '.($route['to'] ?? ''), ' →');
            $item['route_path'] = $path !== '' ? $path : null;
        } else {
            $item['route_title'] = null;
            $item['route_from'] = null;
            $item['route_to'] = null;
            $item['route_path'] = null;
        }

        $item['routes_count_for_mode'] = count($routes);

        $selectedSpotNames = $item['activity_spots'] ?? '[]';
        if (is_string($selectedSpotNames)) {
            $selectedSpotNames = json_decode($selectedSpotNames, true) ?: [];
        }

        $spotDetails = [];
        $addonsTotal = 0.0;
        $adults = (int) ($item['adults'] ?? $item['persons'] ?? 1);
        $children = (int) ($item['children'] ?? 0);
        foreach ($selectedSpotNames as $spotName) {
            $adultPrice = 0.0;
            $childPrice = 0.0;
            if ($route) {
                foreach ($route['spots'] ?? [] as $spot) {
                    if (($spot['name'] ?? '') === $spotName) {
                        $adultPrice = (float) ($spot['price'] ?? 0);
                        $childPrice = array_key_exists('child_price', $spot) && $spot['child_price'] !== null && $spot['child_price'] !== ''
                            ? (float) $spot['child_price']
                            : $adultPrice;
                        break;
                    }
                }
            }
            $spotDetails[] = [
                'name' => $spotName,
                'price' => $adultPrice,
                'child_price' => $childPrice,
            ];
            $addonsTotal += ($adults * $adultPrice) + ($children * $childPrice);
        }

        $item['selected_spots'] = $spotDetails;
        $item['addons_total'] = $addonsTotal;

        if (! empty($item['activity_vehicle_id'])) {
            $vehicle = TransferVehicle::find($item['activity_vehicle_id']);
            if ($vehicle) {
                $item['activity_vehicle_name'] = $vehicle->name;
                $item['activity_vehicle_type'] = $vehicle->typeLabel();
                $routes = $package->activityRoutes($item['activity_service_mode'] ?? 'pvt');
                $routeIndex = (int) ($item['activity_route_index'] ?? 0);
                $route = $routes[$routeIndex] ?? null;
                if ($route) {
                    $item['activity_vehicle_price'] = $package->routeActivityVehiclePrice($route, $vehicle->id);
                }
            }
        }

        $selection = $item['activity_vehicle_selection'] ?? null;
        if (is_string($selection)) {
            $selection = json_decode($selection, true);
        }
        if (is_array($selection) && ! empty($selection)) {
            $item['activity_vehicle_mix_label'] = TransferVehicle::activityMixSummaryLabel($selection);
            $item['activity_vehicle_name'] = $item['activity_vehicle_mix_label'];
            if (count($selection) > 1) {
                $item['activity_vehicle_type'] = 'Mixed fleet';
            }
        }

        return $item;
    }

    /** @return array<int, int>|null */
    private function normalizeActivityVehicleSelectionInput(mixed $raw): ?array
    {
        if (is_string($raw)) {
            $raw = json_decode($raw, true);
        }
        if (! is_array($raw)) {
            return null;
        }
        $out = [];
        foreach ($raw as $vehicleId => $qty) {
            $id = (int) $vehicleId;
            $count = (int) $qty;
            if ($id > 0 && $count > 0) {
                $out[$id] = $count;
            }
        }

        return $out ?: null;
    }

    /**
     * @param  array<int, array<string, mixed>>  $cart
     * @return array<int, array<string, mixed>>
     */
    private function enrichCartWithCurrency(array $cart): array
    {
        $packageIds = collect($cart)->where('type', 'package')->pluck('package_id')->filter()->unique();
        $packages = TravelPackage::with('tradingCountry')->whereIn('id', $packageIds)->get()->keyBy('id');
        $transferRouteIds = collect($cart)->where('type', 'transfer')->pluck('transfer_route_id')->filter()->unique();
        $transferRoutes = TransferRoute::with('tradingCountry')->whereIn('id', $transferRouteIds)->get()->keyBy('id');

        return array_map(function (array $item) use ($packages, $transferRoutes) {
            if (($item['type'] ?? '') === 'transfer') {
                $route = $transferRoutes->get($item['transfer_route_id'] ?? null);
                $item['currency_code'] = $route?->currencyCode() ?? 'THB';
                $item['currency_symbol'] = $route?->currencySymbol() ?? '฿';

                return $item;
            }

            if (! empty($item['currency_code'])) {
                return $item;
            }

            if ($item['type'] === 'package' && ! empty($item['package_id'])) {
                $package = $packages->get($item['package_id']);
                if ($package) {
                    $item['currency_code'] = CurrencyFormatter::codeForPackage($package);
                    $item['currency_symbol'] = CurrencyFormatter::forPackage($package);

                    return $item;
                }
            }

            $item['currency_code'] = 'INR';
            $item['currency_symbol'] = '₹';

            return $item;
        }, $cart);
    }

    /**
     * @param  array<int, array<string, mixed>>  $cart
     * @return array{customer_name?: string, customer_email?: string, customer_phone?: string}
     */
    private function resolveGuestContactFromCart(array $cart): array
    {
        $guestContact = session('cart_guest_contact', []);

        foreach ($cart as $item) {
            if (! empty($item['customer_phone'])) {
                $guestContact['customer_phone'] = $item['customer_phone'];
            }
            if (! empty($item['customer_name'])) {
                $guestContact['customer_name'] = $item['customer_name'];
            }
            if (! empty($item['customer_email'])) {
                $guestContact['customer_email'] = $item['customer_email'];
            }
        }

        return is_array($guestContact) ? $guestContact : [];
    }

    private function persistGuestContactFromRequest(Request $request): void
    {
        if (Auth::guard('customer')->check()) {
            return;
        }

        $name = $request->input('customer_name');
        $email = $request->input('customer_email');
        $phone = $request->input('customer_phone');

        if ($request->input('contact_info_mode') === 'different' && $request->filled('items')) {
            $first = collect($request->input('items'))->first();
            if ($first) {
                $name = $name ?: ($first['customer_name'] ?? null);
                $email = $email ?: ($first['customer_email'] ?? null);
                $phone = $phone ?: ($first['customer_phone'] ?? null);
            }
        }

        $contact = array_filter([
            'customer_name' => $name,
            'customer_email' => $email,
            'customer_phone' => $phone,
        ], fn ($value) => $value !== null && $value !== '');

        if ($contact !== []) {
            session([
                'cart_guest_contact' => array_merge(session('cart_guest_contact', []), $contact),
            ]);
        }
    }

    public function quoteActivity(Request $request)
    {
        $data = $request->validate([
            'package_id' => 'required|exists:travel_packages,id',
            'persons' => 'required|integer|min:1',
            'adults' => 'nullable|integer|min:0',
            'children' => 'nullable|integer|min:0',
            'infants' => 'nullable|integer|min:0',
            'activity_booking_type' => 'nullable|in:full,ticket_only',
            'activity_service_mode' => 'nullable|in:sic,pvt',
            'activity_route_index' => 'nullable|integer|min:0',
            'activity_spots' => 'nullable',
            'activity_vehicle_id' => 'nullable|exists:transfer_vehicles,id',
            'activity_vehicle_qty' => 'nullable|integer|min:1',
            'activity_vehicle_selection' => 'nullable',
            'billing_state' => ['nullable', 'string', Rule::in(IndianStates::list())],
        ]);

        $package = TravelPackage::with(['taxes', 'tradingCountry'])->findOrFail($data['package_id']);

        if (isset($data['activity_spots']) && is_array($data['activity_spots'])) {
            $data['activity_spots'] = json_encode(array_values($data['activity_spots']));
        } elseif (! isset($data['activity_spots'])) {
            $data['activity_spots'] = '[]';
        }

        if ($package->isActivity() && ! $package->offersBothServices()) {
            $data['activity_service_mode'] = $package->offersPvt() && ! $package->offersSic() ? 'pvt' : 'sic';
        }

        try {
            $quote = $this->bookingService->quotePackage($package, $data);

            return response()->json([
                'success' => true,
                'quote' => $quote,
            ]);
        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => collect($e->errors())->flatten()->first() ?: 'Invalid activity selection.',
                'errors' => $e->errors(),
            ], 422);
        }
    }

    public function validateCoupon(Request $request)
    {
        $data = $request->validate([
            'code' => 'required|string|max:50',
        ]);

        $cart = $this->enrichCartWithCurrency(session('cart', []));
        $orderTotal = collect($cart)->sum(fn ($item) => (float) ($item['total_price'] ?? 0));
        $orderCurrency = collect($cart)->pluck('currency_code')->filter()->unique();
        $currencyCode = $orderCurrency->count() === 1
            ? strtoupper((string) $orderCurrency->first())
            : strtoupper((string) ($cart[0]['currency_code'] ?? 'INR'));

        if ($orderTotal <= 0) {
            return response()->json([
                'success' => false,
                'message' => 'Your cart is empty.',
            ], 422);
        }

        $coupon = Coupon::findByCode($data['code']);
        if (! $coupon) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid coupon code.',
            ], 422);
        }

        $customer = Auth::guard('customer')->user();
        $error = $coupon->validationError($orderTotal, $customer);
        if ($error) {
            return response()->json([
                'success' => false,
                'message' => $error,
            ], 422);
        }

        $discount = $coupon->calculateDiscount($orderTotal, $currencyCode);

        return response()->json([
            'success' => true,
            'coupon' => [
                'code' => $coupon->code,
                'type' => $coupon->type,
                'value' => (float) $coupon->value,
                'discount_amount' => $discount,
                'currency_code' => $currencyCode,
                'description' => $coupon->description,
            ],
        ]);
    }

    public function add(Request $request)
    {
        $type = $request->input('type');

        if ($type === 'package') {
            $data = $request->validate([
                'package_id' => 'required|exists:travel_packages,id',
                'travel_date' => 'required|date|after_or_equal:today',
                'adults' => 'required|integer|min:1',
                'children' => 'nullable|integer|min:0',
                'infants' => 'nullable|integer|min:0',
                'notes' => 'nullable|string',
                'activity_service_mode' => 'nullable|in:sic,pvt',
                'activity_route_index' => 'nullable|integer|min:0',
                'activity_spots' => 'nullable',
                'activity_booking_type' => 'nullable|in:full,ticket_only',
                'activity_vehicle_id' => 'nullable|exists:transfer_vehicles,id',
                'activity_vehicle_selection' => 'nullable',
                'display_currency_code' => 'nullable|string|max:10',
                'billing_state' => ['nullable', 'string', Rule::in(IndianStates::list())],
            ]);

            $billingState = IndianStates::normalize($request->input('billing_state'));

            $package = TravelPackage::with(['taxes', 'tradingCountry'])->findOrFail($data['package_id']);
            $bookingType = $request->input('activity_booking_type', 'full');
            if ($bookingType === 'ticket_only' && ! $package->offersTicketOnlyBooking()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Ticket-only booking is not available for this activity.',
                ], 422);
            }

            if ($package->isActivity() && $package->isDateOff($data['travel_date'])) {
                $dayNames = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];
                $dow = (int) date('w', strtotime($data['travel_date']));

                return response()->json([
                    'success' => false,
                    'message' => 'This activity is not available on '.$dayNames[$dow].'.',
                ], 422);
            }

            $adults = (int) $data['adults'];
            $children = (int) ($data['children'] ?? 0);
            $infants = (int) ($data['infants'] ?? 0);
            $persons = $adults + $children + $infants;

            if (! $package->isActivity() && $persons > 9) {
                return response()->json([
                    'success' => false,
                    'message' => 'Online booking is available for up to 9 travelers. For groups of 10 or more, please connect with us on WhatsApp.',
                ], 422);
            }

            $serviceMode = $data['activity_service_mode'] ?? null;
            if ($package->isActivity() && ! $package->offersBothServices()) {
                $serviceMode = $package->offersPvt() && ! $package->offersSic() ? 'pvt' : 'sic';
            }

            $quoteData = [
                'package_id' => $package->id,
                'persons' => $persons,
                'adults' => $adults,
                'children' => $children,
                'infants' => $infants,
                'activity_booking_type' => $bookingType,
                'activity_service_mode' => $serviceMode ?: ($package->offersBothServices() ? 'sic' : $serviceMode),
                'activity_route_index' => (int) $request->input('activity_route_index', 0),
                'activity_spots' => $request->input('activity_spots', '[]'),
                'activity_vehicle_id' => $request->input('activity_vehicle_id'),
                'activity_vehicle_qty' => $request->input('activity_vehicle_qty'),
                'activity_vehicle_selection' => $request->input('activity_vehicle_selection'),
                'billing_state' => $billingState ?: null,
            ];

            if ($bookingType !== 'ticket_only' && ($serviceMode === 'pvt' || ($package->offersPvt() && ! $package->offersSic()))) {
                // Vehicle capacity validated via BookingService::quotePackage
            }

            $quote = $this->bookingService->quotePackage($package, $quoteData);

            $displayCurrency = strtoupper((string) $request->input('display_currency_code', ''));
            if ($displayCurrency === '') {
                $displayCurrency = CurrencyFormatter::codeForPackage($package);
            }

            $cartItem = [
                'id' => uniqid('pkg_'),
                'type' => 'package',
                'package_id' => $package->id,
                'title' => $package->title.($bookingType === 'ticket_only' ? ' (Entry Ticket)' : ''),
                'image' => $package->featured_image,
                'location' => $package->location,
                'duration' => $package->duration,
                'travel_date' => $data['travel_date'],
                'adults' => $adults,
                'children' => $children,
                'infants' => $infants,
                'persons' => $persons,
                'notes' => $data['notes'] ?? '',
                'unit_price' => $quote['unit_price'],
                'vehicle_surcharge' => $quote['vehicle_surcharge'] ?? 0,
                'subtotal' => $quote['subtotal'],
                'tax_amount' => $quote['tax_amount'],
                'tax_breakdown' => $quote['tax_breakdown'],
                'taxes_config' => $this->taxesConfigForPackage($package),
                'total_price' => $quote['total_price'],
                'currency_code' => CurrencyFormatter::codeForPackage($package),
                'currency_symbol' => CurrencyFormatter::forPackage($package),
                'display_currency_code' => $displayCurrency,
                'is_activity' => $package->isActivity(),
                'activity_booking_type' => $bookingType,
                'offers_both_services' => $package->offersBothServices(),
                'activity_service_mode' => $serviceMode,
                'activity_route_index' => $quoteData['activity_route_index'],
                'activity_spots' => is_string($quoteData['activity_spots'])
                    ? $quoteData['activity_spots']
                    : json_encode($quoteData['activity_spots']),
                'activity_vehicle_id' => $request->input('activity_vehicle_id') ? (int) $request->input('activity_vehicle_id') : null,
                'activity_vehicle_qty' => $request->input('activity_vehicle_qty') ? (int) $request->input('activity_vehicle_qty') : null,
                'activity_vehicle_selection' => $this->normalizeActivityVehicleSelectionInput($request->input('activity_vehicle_selection')),
                'billing_state' => $billingState,
            ];

            $cartItem = $this->appendActivityDisplayMeta($package, $cartItem);

            $cart = session('cart', []);
            $cart[] = $cartItem;
            session(['cart' => $cart]);

            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => true,
                    'cart_count' => count($cart),
                    'message' => 'Package successfully added to your cart!',
                ]);
            }

            return redirect()->route('cart')->with('success', 'Package added to cart!');
        }

        if ($type === 'transfer') {
            $route = null;
            if ($request->filled('transfer_route_id')) {
                $route = TransferRoute::with('tradingCountry')->find($request->transfer_route_id);
            }

            $allowedVehicleIds = ($route && is_array($route->allowed_vehicle_ids) && count($route->allowed_vehicle_ids) > 0)
                ? $route->allowed_vehicle_ids
                : null;
            $transportTypes = TransferVehicle::transportTypeOptions($allowedVehicleIds, $route?->vehicle_prices);
            $validTypes = collect($transportTypes)->pluck('type')->all();
            $category = $route ? ($route->category ?: 'arrival') : 'arrival';
            if ($route && $category !== 'intercity') {
                $titleLower = strtolower($route->title);
                if (str_contains($titleLower, 'hotel to hotel') || (str_contains($titleLower, 'hotel') && str_contains($titleLower, 'to') && substr_count($titleLower, 'hotel') >= 2)) {
                    $category = 'intercity';
                }
            }
            $isIntercity = ($category === 'intercity');

            $rules = [
                'transfer_route_id' => 'nullable|exists:transfer_routes,id',
                'pickup_spot_id' => 'nullable|exists:transfer_spots,id',
                'dropoff_spot_id' => 'nullable|exists:transfer_spots,id',
                'pickup_custom' => 'nullable|string|max:255',
                'dropoff_custom' => 'nullable|string|max:255',
                'travel_date' => array_merge(
                    ['required', 'date'],
                    TransferBookingRules::advanceRestrictionEnabled()
                        ? [
                            function (string $attribute, mixed $value, \Closure $fail): void {
                                if (! TransferBookingRules::isAllowedDate((string) $value)) {
                                    $fail(TransferBookingRules::validationMessage());
                                }
                            },
                        ]
                        : ['after_or_equal:today']
                ),
                'pickup_time' => 'nullable|string|max:50',
                'flight_number' => 'nullable|string|max:100',
                'adults' => 'required|integer|min:1',
                'children' => 'nullable|integer|min:0',
                'infants' => 'nullable|integer|min:0',
                'vehicles' => 'nullable|array',
                'vehicles.*' => 'integer|min:0|max:20',
                'air_ticket' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120',
                'notes' => 'nullable|string|max:2000',
                'hotel_name' => 'nullable|string|max:255',
                'customer_name' => 'nullable|string|max:255',
                'customer_email' => 'nullable|email|max:255',
                'customer_phone' => 'nullable|string|max:50',
                'display_currency_code' => 'nullable|string|max:10',
            ];

            $data = $request->validate($rules);
            $this->persistGuestContactFromRequest($request);

            $adults = (int) $data['adults'];
            $children = (int) ($data['children'] ?? 0);
            $infants = (int) ($data['infants'] ?? 0);
            $passengers = $adults + $children + $infants;

            if (empty($data['pickup_spot_id']) && $route?->pickup_spot_id) {
                $data['pickup_spot_id'] = $route->pickup_spot_id;
            }
            if (empty($data['dropoff_spot_id']) && $route?->dropoff_spot_id) {
                $data['dropoff_spot_id'] = $route->dropoff_spot_id;
            }

            $mix = [];
            foreach ($validTypes as $vType) {
                $qty = (int) ($data['vehicles'][$vType] ?? 0);
                if ($qty > 0) {
                    $mix[$vType] = $qty;
                }
            }

            if (! empty($transportTypes)) {
                if (empty($mix)) {
                    return $this->cartValidationFail($request, ['vehicles' => 'Please select at least one vehicle.']);
                }

                $totalCapacity = TransferVehicle::totalCapacityForMix($mix, $transportTypes);
                $capacityPassengers = $adults + $children;
                if ($totalCapacity < $capacityPassengers) {
                    return $this->cartValidationFail($request, [
                        'vehicles' => 'Selected vehicles provide '.$totalCapacity.' seats but you have '.$capacityPassengers.' passengers (excluding infants). Add more vehicles.',
                    ]);
                }
            }

            $airTicketPath = null;
            if ($request->hasFile('air_ticket')) {
                $airTicketPath = TransferBookingService::storeAirTicket($request->file('air_ticket'));
            }

            // Price Calculation (match TransferController::store — per-vehicle route prices)
            $totalVehicles = array_sum($mix);
            $optionsByType = collect($transportTypes)->keyBy('type');

            if ($route) {
                $totalPrice = 0.0;
                foreach ($mix as $vType => $qty) {
                    if (isset($optionsByType[$vType])) {
                        $totalPrice += (float) $optionsByType[$vType]['price'] * $qty;
                    }
                }
                if ($totalPrice <= 0) {
                    $totalPrice = (float) $route->price * max(1, $totalVehicles);
                }
            } else {
                $totalPrice = 0.0;
                foreach ($mix as $vType => $qty) {
                    $option = $optionsByType[$vType] ?? null;
                    if ($option) {
                        $totalPrice += $qty * (float) $option['price'];
                    }
                }
            }

            $itemNotes = $data['notes'] ?? '';
            if ($request->filled('hotel_name')) {
                $itemNotes = trim('Hotel Name: '.$request->hotel_name."\n".$itemNotes);
            }

            $transferDisplayCurrency = strtoupper((string) $request->input('display_currency_code', ''));
            if ($transferDisplayCurrency === '') {
                $transferDisplayCurrency = $route?->currencyCode() ?? 'THB';
            }

            $routeForTax = $route ? TransferRoute::with('taxes')->find($route->id) : null;
            $quote = TransferBookingService::quoteFromSubtotal($routeForTax, (float) $totalPrice);

            $taxesConfig = $routeForTax
                ? $routeForTax->taxes->where('is_active', true)->map(fn ($tax) => [
                    'id' => $tax->id,
                    'name' => $tax->name,
                    'percentage' => (float) $tax->percentage,
                ])->values()->all()
                : [];

            $cartItem = [
                'id' => uniqid('trf_'),
                'type' => 'transfer',
                'transfer_route_id' => $route?->id,
                'title' => $route ? $route->title : 'Custom Route Transfer',
                'image' => $route ? $route->image : null,
                'travel_date' => $data['travel_date'],
                'pickup_time' => $data['pickup_time'] ?? '',
                'flight_number' => $data['flight_number'] ?? '',
                'pickup_spot_id' => $data['pickup_spot_id'] ?? null,
                'dropoff_spot_id' => $data['dropoff_spot_id'] ?? null,
                'pickup_custom' => $data['pickup_custom'] ?? '',
                'dropoff_custom' => $data['dropoff_custom'] ?? '',
                'adults' => $adults,
                'children' => $children,
                'infants' => $infants,
                'persons' => $passengers,
                'vehicle_selection' => $mix,
                'air_ticket' => $airTicketPath,
                'notes' => $itemNotes,
                'subtotal' => $quote['subtotal'],
                'tax_amount' => $quote['tax_amount'],
                'tax_breakdown' => $quote['tax_breakdown'],
                'taxes_config' => $taxesConfig,
                'total_price' => $quote['total_price'],
                'customer_name' => $request->input('customer_name', ''),
                'customer_email' => $request->input('customer_email', ''),
                'customer_phone' => $request->input('customer_phone', ''),
                'billing_state' => null,
                'currency_code' => $route?->currencyCode() ?? 'THB',
                'currency_symbol' => $route?->currencySymbol() ?? '฿',
                'display_currency_code' => $transferDisplayCurrency,
            ];

            $cart = session('cart', []);
            $cart[] = $cartItem;
            session(['cart' => $cart]);

            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => true,
                    'cart_count' => count($cart),
                    'message' => 'Transfer successfully added to your cart!',
                ]);
            }

            return redirect()->route('cart')->with('success', 'Transfer added to cart!');
        }

        return back()->withErrors('Invalid product type.');
    }

    public function remove(Request $request)
    {
        $id = $request->input('id');
        $cart = session('cart', []);

        $cart = array_filter($cart, function ($item) use ($id) {
            return $item['id'] !== $id;
        });

        session(['cart' => array_values($cart)]);

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'cart_count' => count($cart),
                'message' => 'Item removed from cart.',
            ]);
        }

        return redirect()->route('cart')->with('success', 'Item removed from cart.');
    }

    public function checkout(Request $request)
    {
        $cart = $this->enrichCartWithCurrency(session('cart', []));
        $cart = $this->enrichCartWithActivityMeta($cart);
        if (empty($cart)) {
            return redirect()->route('cart')->withErrors('Your cart is empty.');
        }

        $packageIds = collect($cart)->where('type', 'package')->pluck('package_id')->filter()->unique();
        $packagesById = TravelPackage::with(['tradingCountry', 'taxes'])->whereIn('id', $packageIds)->get()->keyBy('id');

        $loggedInCustomer = Auth::guard('customer')->user();
        $bookingForOther = $request->boolean('booking_for_other');
        $needsContactFields = ! $loggedInCustomer || $bookingForOther;
        $isDiff = $request->input('contact_info_mode') === 'different' && count($cart) > 1;

        $rules = [
            'booking_for_other' => 'nullable|boolean',
            'contact_info_mode' => 'nullable|string|in:same,different',
            'display_currency_code' => 'nullable|string|max:10',
            'items' => 'nullable|array',
            'items.*.customer_name' => 'nullable|string|max:255',
            'items.*.customer_email' => 'nullable|email|max:255',
            'items.*.customer_phone' => 'nullable|string|max:50',
            'items.*.billing_state' => ['required', 'string', Rule::in(IndianStates::list())],
        ];

        if ($isDiff) {
            $rules['items.*.customer_name'] = 'required|string|max:255';
            $rules['items.*.customer_email'] = 'required|email|max:255';
            $rules['items.*.customer_phone'] = 'required|string|max:50';
        } else {
            if ($needsContactFields) {
                $rules['customer_name'] = 'required|string|max:255';
                $rules['customer_email'] = 'required|email|max:255';
                $rules['customer_phone'] = 'required|string|max:50';
            } else {
                $rules['customer_name'] = 'nullable|string|max:255';
                $rules['customer_email'] = 'nullable|email|max:255';
                $rules['customer_phone'] = 'nullable|string|max:50';
            }
        }

        // Dynamic validation for cart items (time, pickup, dropoff, flight details, air ticket)
        foreach ($cart as $item) {
            $rules["items.{$item['id']}.pickup_time"] = 'required|string|max:50';

            if ($item['type'] === 'package') {
                $package = $packagesById->get($item['package_id']);
                $isTicketOnly = ($item['activity_booking_type'] ?? 'full') === 'ticket_only';

                // If the activity defines fixed time slots, only allow those values.
                if ($package && $package->isActivity()) {
                    $activitySlots = $package->bookingTimeSlots();
                    if (! empty($activitySlots)) {
                        $rules["items.{$item['id']}.pickup_time"] = ['required', 'string', Rule::in($activitySlots)];
                    }
                }
                if ($package && $package->offersBothServices() && ! $isTicketOnly) {
                    $rules["items.{$item['id']}.activity_service_mode"] = 'required|in:sic,pvt';
                }
                if ($package && $package->isActivity() && ! $isTicketOnly) {
                    $rules["items.{$item['id']}.activity_route_index"] = 'nullable|integer|min:0';
                    $rules["items.{$item['id']}.activity_spots"] = 'nullable|array';
                    $rules["items.{$item['id']}.activity_spots.*"] = 'string|max:255';

                    $itemServiceMode = $request->input("items.{$item['id']}.activity_service_mode")
                        ?? $item['activity_service_mode']
                        ?? ($package->offersPvt() && ! $package->offersSic() ? 'pvt' : 'sic');
                    if ($itemServiceMode === 'pvt' && TransferVehicle::forActivityBooking()->isNotEmpty()) {
                        $rules["items.{$item['id']}.activity_vehicle_id"] = 'required|exists:transfer_vehicles,id';
                    } else {
                        $rules["items.{$item['id']}.activity_vehicle_id"] = 'nullable|exists:transfer_vehicles,id';
                    }
                }

                if ($package && $package->isActivity()) {
                    $rules["items.{$item['id']}.flight_number"] = 'required|string|max:100';
                    $rules["items.{$item['id']}.hotel_name"] = 'required|string|max:255';
                    if (empty($item['air_ticket'])) {
                        $rules["items.{$item['id']}.air_ticket"] = 'required|file|mimes:pdf,jpg,jpeg,png|max:5120';
                    } else {
                        $rules["items.{$item['id']}.air_ticket"] = 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120';
                    }
                    if (empty($item['hotel_booking'])) {
                        $rules["items.{$item['id']}.hotel_booking"] = 'required|file|mimes:pdf,jpg,jpeg,png|max:5120';
                    } else {
                        $rules["items.{$item['id']}.hotel_booking"] = 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120';
                    }
                }
            }

            if ($item['type'] === 'transfer') {
                $route = ! empty($item['transfer_route_id']) ? TransferRoute::find($item['transfer_route_id']) : null;
                $category = $route ? ($route->category ?: 'arrival') : 'arrival';
                if ($route && $category !== 'intercity') {
                    $titleLower = strtolower($route->title);
                    if (str_contains($titleLower, 'hotel to hotel') || (str_contains($titleLower, 'hotel') && str_contains($titleLower, 'to') && substr_count($titleLower, 'hotel') >= 2)) {
                        $category = 'intercity';
                    }
                }

                if ($category === 'intercity') {
                    $rules["items.{$item['id']}.pickup_custom"] = 'required|string|max:255';
                    $rules["items.{$item['id']}.dropoff_custom"] = 'required|string|max:255';
                } else {
                    $rules["items.{$item['id']}.flight_number"] = 'required|string|max:100';
                    $rules["items.{$item['id']}.hotel_name"] = 'required|string|max:255';

                    // Air ticket is required unless we already have one stored in session
                    if (empty($item['air_ticket'])) {
                        $rules["items.{$item['id']}.air_ticket"] = 'required|file|mimes:pdf,jpg,jpeg,png|max:5120';
                    } else {
                        $rules["items.{$item['id']}.air_ticket"] = 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120';
                    }
                }
            }
        }

        $cartHasTransfers = collect($cart)->contains(fn ($item) => ($item['type'] ?? '') === 'transfer');
        $cartHasPackages = collect($cart)->contains(fn ($item) => ($item['type'] ?? '') === 'package');
        $customerHasIdentityDocs = $loggedInCustomer?->hasIdentityDocuments() ?? false;

        if (($cartHasTransfers || $cartHasPackages) && ! $isDiff) {
            $rules['customer_phone'] = 'required|string|max:50';
        }

        if (($cartHasTransfers || $cartHasPackages) && ! $customerHasIdentityDocs) {
            $identityDocRule = 'required|file|mimes:pdf,jpg,jpeg,png|max:5120';
            $rules['passport_front'] = $identityDocRule;
            $rules['passport_back'] = $identityDocRule;
            $rules['pan_card_registration'] = $identityDocRule;
        }

        if (Setting::get('cart_terms_enabled', true)) {
            $rules['accept_terms'] = 'accepted';
        }

        $contactData = $request->validate($rules, [
            'accept_terms.accepted' => 'Please accept the Terms & Conditions to continue.',
        ]);

        if (! $loggedInCustomer) {
            $this->persistGuestContactFromRequest($request);
        }

        $name = $loggedInCustomer && ! $bookingForOther ? $loggedInCustomer->name : ($contactData['customer_name'] ?? '');
        $email = $loggedInCustomer && ! $bookingForOther ? $loggedInCustomer->email : ($contactData['customer_email'] ?? '');
        $phone = trim((string) ($contactData['customer_phone'] ?? ''));
        if ($phone === '' && $loggedInCustomer && ! $bookingForOther) {
            $phone = trim((string) ($loggedInCustomer->phone ?? ''));
        }

        if ($loggedInCustomer && $phone !== '' && empty(trim((string) ($loggedInCustomer->phone ?? '')))) {
            $loggedInCustomer->phone = $phone;
            $loggedInCustomer->save();
        }

        $itemsData = $contactData['items'] ?? [];
        $identityDocuments = $this->resolveIdentityDocuments($request, $loggedInCustomer, $cartHasTransfers || $cartHasPackages, $customerHasIdentityDocs);

        // Apply cart selections and refresh package pricing before totals
        foreach ($cart as $index => $item) {
            $itemForm = $itemsData[$item['id']] ?? [];
            $itemBillingState = IndianStates::normalize($itemForm['billing_state'] ?? $item['billing_state'] ?? null);
            $cart[$index]['billing_state'] = $itemBillingState;

            if ($item['type'] !== 'package') {
                continue;
            }

            $package = $packagesById->get($item['package_id']);
            if (! $package) {
                continue;
            }

            if ($package->isActivity()) {
                $isTicketOnly = ($cart[$index]['activity_booking_type'] ?? 'full') === 'ticket_only';

                if (! $isTicketOnly) {
                    if ($package->offersBothServices()) {
                        $cart[$index]['activity_service_mode'] = $itemForm['activity_service_mode'] ?? null;
                    } elseif (empty($cart[$index]['activity_service_mode'])) {
                        $cart[$index]['activity_service_mode'] = $package->offersPvt() && ! $package->offersSic() ? 'pvt' : 'sic';
                    }

                    if (isset($itemForm['activity_route_index'])) {
                        $cart[$index]['activity_route_index'] = (int) $itemForm['activity_route_index'];
                    }

                    if (isset($itemForm['activity_spots']) && is_array($itemForm['activity_spots'])) {
                        $cart[$index]['activity_spots'] = json_encode(array_values($itemForm['activity_spots']));
                    } elseif (! empty($itemForm['activity_spots_json'])) {
                        $cart[$index]['activity_spots'] = $itemForm['activity_spots_json'];
                    }

                    if (array_key_exists('activity_vehicle_id', $itemForm)) {
                        $vehicleId = (int) ($itemForm['activity_vehicle_id'] ?? 0);
                        $cart[$index]['activity_vehicle_id'] = $vehicleId > 0 ? $vehicleId : null;
                    }

                    if (array_key_exists('activity_vehicle_qty', $itemForm)) {
                        $cart[$index]['activity_vehicle_qty'] = max(1, (int) ($itemForm['activity_vehicle_qty'] ?? 1));
                    }

                    if (! empty($itemForm['activity_vehicle_selection'])) {
                        $cart[$index]['activity_vehicle_selection'] = $this->normalizeActivityVehicleSelectionInput($itemForm['activity_vehicle_selection']);
                    } elseif (! empty($itemForm['activity_vehicle_selection_json'])) {
                        $cart[$index]['activity_vehicle_selection'] = $this->normalizeActivityVehicleSelectionInput($itemForm['activity_vehicle_selection_json']);
                    }
                }
            }

            $quote = $this->bookingService->quotePackage($package, [
                'package_id' => $item['package_id'],
                'persons' => $item['persons'],
                'infants' => $item['infants'] ?? 0,
                'billing_state' => $itemBillingState,
                'activity_booking_type' => $cart[$index]['activity_booking_type'] ?? 'full',
                'activity_service_mode' => $cart[$index]['activity_service_mode'] ?? null,
                'activity_route_index' => $cart[$index]['activity_route_index'] ?? 0,
                'activity_spots' => $cart[$index]['activity_spots'] ?? '[]',
                'activity_vehicle_id' => $cart[$index]['activity_vehicle_id'] ?? null,
                'activity_vehicle_qty' => $cart[$index]['activity_vehicle_qty'] ?? null,
                'activity_vehicle_selection' => $cart[$index]['activity_vehicle_selection'] ?? null,
            ]);

            $cart[$index]['unit_price'] = $quote['unit_price'];
            $cart[$index]['vehicle_surcharge'] = $quote['vehicle_surcharge'] ?? 0;
            $cart[$index]['subtotal'] = $quote['subtotal'];
            $cart[$index]['tax_amount'] = $quote['tax_amount'];
            $cart[$index]['tax_breakdown'] = $quote['tax_breakdown'];
            $cart[$index]['total_price'] = $quote['total_price'];
            $cart[$index] = $this->appendActivityDisplayMeta($package, $cart[$index]);
        }

        foreach ($cart as $index => $item) {
            if (($item['type'] ?? '') !== 'transfer') {
                continue;
            }

            $subtotal = (float) ($item['subtotal'] ?? 0);
            if ($subtotal <= 0) {
                $subtotal = (float) ($item['total_price'] ?? 0);
            }

            $route = ! empty($item['transfer_route_id'])
                ? TransferRoute::with('taxes')->find($item['transfer_route_id'])
                : null;

            $itemBillingState = IndianStates::normalize(
                $itemsData[$item['id']]['billing_state'] ?? $item['billing_state'] ?? $cart[$index]['billing_state'] ?? null
            );
            $cart[$index]['billing_state'] = $itemBillingState;

            $quote = TransferBookingService::quoteFromSubtotal($route, $subtotal, $itemBillingState);

            $cart[$index]['subtotal'] = $quote['subtotal'];
            $cart[$index]['tax_amount'] = $quote['tax_amount'];
            $cart[$index]['tax_breakdown'] = $quote['tax_breakdown'];
            $cart[$index]['total_price'] = $quote['total_price'];
            if ($route) {
                $cart[$index]['taxes_config'] = $route->taxes->where('is_active', true)->map(fn ($tax) => [
                    'id' => $tax->id,
                    'name' => $tax->name,
                    'percentage' => (float) $tax->percentage,
                ])->values()->all();
            }
        }

        session(['cart' => $cart]);

        // Points System Calculations
        $pointsEnabled = Setting::get('points_enabled', true);
        $pointsValue = (float) Setting::get('points_value', 1.0);
        $totalCartSum = collect($cart)->sum('total_price');
        $cartCurrencyCodes = collect($cart)->pluck('currency_code')->filter()->unique();
        $cartCurrencyCode = $cartCurrencyCodes->count() === 1
            ? strtoupper((string) $cartCurrencyCodes->first())
            : strtoupper((string) ($cart[0]['currency_code'] ?? 'INR'));

        $couponDiscountTotal = 0.0;
        $appliedCoupon = null;
        if ($request->filled('coupon_code')) {
            $appliedCoupon = Coupon::findByCode($request->input('coupon_code'));
            if ($appliedCoupon) {
                $couponError = $appliedCoupon->validationError($totalCartSum, $loggedInCustomer);
                if ($couponError) {
                    return redirect()->route('cart')->withErrors(['coupon_code' => $couponError]);
                }
                $couponDiscountTotal = $appliedCoupon->calculateDiscount($totalCartSum, $cartCurrencyCode);
            } else {
                return redirect()->route('cart')->withErrors(['coupon_code' => 'Invalid coupon code.']);
            }
        }

        $redeemedPoints = 0;
        $discountAmount = 0.0;

        if ($pointsEnabled && $loggedInCustomer && $request->boolean('redeem_points') && $loggedInCustomer->points > 0) {
            $maxDiscount = $loggedInCustomer->points * $pointsValue;
            $discountAmount = min($maxDiscount, max(0, $totalCartSum - $couponDiscountTotal));
            $redeemedPoints = (int) ceil($discountAmount / $pointsValue);
        }

        $remainingCouponDiscount = $couponDiscountTotal;
        $remainingDiscount = $discountAmount;
        $totalPointsEarned = 0;
        $createdBookings = [];
        $pendingCreations = [];
        $checkoutDisplayCurrency = strtoupper((string) ($contactData['display_currency_code'] ?? ''));

        foreach ($cart as $item) {
            // Allocate coupon discount to this item
            $itemCouponDiscount = 0.0;
            if ($remainingCouponDiscount > 0) {
                $itemCouponDiscount = min($remainingCouponDiscount, $item['total_price']);
                $remainingCouponDiscount -= $itemCouponDiscount;
            }

            // Allocate points discount to this item
            $itemDiscount = 0.0;
            if ($remainingDiscount > 0) {
                $itemDiscount = min($remainingDiscount, max(0, $item['total_price'] - $itemCouponDiscount));
                $remainingDiscount -= $itemDiscount;
            }
            $itemPointsRedeemed = (int) ceil($itemDiscount / $pointsValue);

            // Calculate points earned for this item
            $itemPointsEarned = 0;
            if ($pointsEnabled && $loggedInCustomer) {
                if ($item['type'] === 'package') {
                    $earnType = Setting::get('points_earn_packages_type', 'percent');
                    $earnVal = (float) Setting::get('points_earn_packages_val', 5);
                    if ($earnType === 'percent') {
                        $itemPointsEarned = (int) round(($item['total_price'] * $earnVal) / 100);
                    } else {
                        $itemPointsEarned = (int) $earnVal;
                    }
                } elseif ($item['type'] === 'transfer') {
                    $earnType = Setting::get('points_earn_transfers_type', 'percent');
                    $earnVal = (float) Setting::get('points_earn_transfers_val', 5);
                    if ($earnType === 'percent') {
                        $itemPointsEarned = (int) round(($item['total_price'] * $earnVal) / 100);
                    } else {
                        $itemPointsEarned = (int) $earnVal;
                    }
                }
            }
            $totalPointsEarned += $itemPointsEarned;

            $itemName = $name;
            $itemEmail = $email;
            $itemPhone = $phone;
            if ($isDiff && isset($itemsData[$item['id']])) {
                $itemName = $itemsData[$item['id']]['customer_name'] ?? $name;
                $itemEmail = $itemsData[$item['id']]['customer_email'] ?? $email;
                $itemPhone = $itemsData[$item['id']]['customer_phone'] ?? $phone;
            }

            if ($item['type'] === 'package') {
                $packageNotes = $item['notes'] ?? '';
                $packageTime = $itemsData[$item['id']]['pickup_time'] ?? $item['pickup_time'] ?? '';
                if ($packageTime !== '') {
                    $packageNotes = trim("Pickup/Start time: {$packageTime}\n".$packageNotes);
                }
                $bookingData = [
                    'package_id' => $item['package_id'],
                    'travel_date' => $item['travel_date'],
                    'persons' => $item['persons'],
                    'infants' => $item['infants'] ?? 0,
                    'notes' => trim($packageNotes."\nAdults: ".$item['adults'].', Children: '.$item['children'].', Infants: '.$item['infants']),
                    'customer_name' => $itemName,
                    'email' => $itemEmail,
                    'phone' => $itemPhone,
                    'billing_state' => IndianStates::normalize($item['billing_state'] ?? $itemsData[$item['id']]['billing_state'] ?? null),
                    'points_earned' => $itemPointsEarned,
                    'points_redeemed' => $itemPointsRedeemed,
                    'coupon_discount' => $itemCouponDiscount,
                ];

                if ($appliedCoupon && $itemCouponDiscount > 0) {
                    $bookingData['notes'] = trim($bookingData['notes']."\nCoupon {$appliedCoupon->code}: -₹".number_format($itemCouponDiscount, 2));
                }

                if (! empty($item['is_custom'])) {
                    $bookingData['is_custom'] = true;
                    $bookingData['custom_price'] = $item['total_price'];
                    $bookingData['activity_meta'] = [
                        'is_custom' => true,
                        'custom_data' => $item['days_data'],
                    ];
                }

                if (! empty($item['is_activity'])) {
                    $bookingData['activity_booking_type'] = $item['activity_booking_type'] ?? 'full';
                    $bookingData['activity_service_mode'] = $item['activity_service_mode'] ?? null;
                    $bookingData['activity_route_index'] = $item['activity_route_index'] ?? 0;
                    $bookingData['activity_spots'] = $item['activity_spots'] ?? '[]';
                    $bookingData['activity_vehicle_id'] = $item['activity_vehicle_id'] ?? null;
                    $bookingData['activity_vehicle_selection'] = $item['activity_vehicle_selection'] ?? null;
                    $bookingData['adults'] = $item['adults'] ?? $item['persons'];
                    $bookingData['children'] = $item['children'] ?? 0;

                    $bookingData['flight_number'] = $itemsData[$item['id']]['flight_number'] ?? $item['flight_number'] ?? null;
                    $bookingData['hotel_name'] = $itemsData[$item['id']]['hotel_name'] ?? $item['hotel_name'] ?? null;

                    $airTicketFile = $request->file("items.{$item['id']}.air_ticket");
                    if ($airTicketFile) {
                        $bookingData['air_ticket'] = $airTicketFile->store('uploads/activity-tickets', 'public');
                    } elseif (! empty($item['air_ticket'])) {
                        $bookingData['air_ticket'] = $item['air_ticket'];
                    }

                    $hotelBookingFile = $request->file("items.{$item['id']}.hotel_booking");
                    if ($hotelBookingFile) {
                        $bookingData['hotel_booking'] = $hotelBookingFile->store('uploads/activity-hotel-bookings', 'public');
                    } elseif (! empty($item['hotel_booking'])) {
                        $bookingData['hotel_booking'] = $item['hotel_booking'];
                    }
                }

                if ($loggedInCustomer) {
                    $bookingData['customer_id'] = $loggedInCustomer->id;
                }

                if (! empty($item['display_currency_code'])) {
                    $bookingData['display_currency_code'] = $checkoutDisplayCurrency ?: $item['display_currency_code'];
                } elseif ($checkoutDisplayCurrency !== '') {
                    $bookingData['display_currency_code'] = $checkoutDisplayCurrency;
                }

                foreach (['passport_front', 'passport_back', 'pan_card_registration'] as $docField) {
                    if (! empty($identityDocuments[$docField])) {
                        $bookingData[$docField] = $identityDocuments[$docField];
                    }
                }

                $pendingCreations[] = [
                    'type' => 'package',
                    'title' => $item['title'],
                    'data' => $bookingData,
                    'item_total' => (float) ($item['total_price'] ?? 0),
                    'base_currency' => strtoupper((string) ($item['currency_code'] ?? 'INR')),
                    'currency' => strtoupper((string) ($bookingData['display_currency_code'] ?? $item['display_currency_code'] ?? $item['currency_code'] ?? 'INR')),
                ];
            } elseif ($item['type'] === 'transfer') {
                $transportTypes = TransferVehicle::transportTypeOptions();

                $itemData = $itemsData[$item['id']] ?? [];

                $itemNotes = $item['notes'] ?? '';
                if (! empty($itemData['notes'])) {
                    $itemNotes = trim($itemNotes."\n".$itemData['notes']);
                }
                if (! empty($itemData['hotel_name'])) {
                    $itemNotes = trim('Hotel Name: '.$itemData['hotel_name']."\n".$itemNotes);
                }

                // Get ticket path from upload or fallback to item's session value
                $airTicketPath = $item['air_ticket'] ?? null;
                if ($request->hasFile("items.{$item['id']}.air_ticket")) {
                    $airTicketPath = TransferBookingService::storeAirTicket($request->file("items.{$item['id']}.air_ticket"));
                }

                $hotelBookingPath = $item['hotel_booking'] ?? null;
                if ($request->hasFile("items.{$item['id']}.hotel_booking")) {
                    $hotelBookingPath = $request->file("items.{$item['id']}.hotel_booking")->store('uploads/transfer-hotel-bookings', 'public');
                }

                $bookingData = [
                    'transfer_route_id' => $item['transfer_route_id'],
                    'pickup_spot_id' => $item['pickup_spot_id'],
                    'dropoff_spot_id' => $item['dropoff_spot_id'],
                    'pickup_custom' => $itemData['pickup_custom'] ?? $item['pickup_custom'],
                    'dropoff_custom' => $itemData['dropoff_custom'] ?? $item['dropoff_custom'],
                    'travel_date' => $item['travel_date'],
                    'pickup_time' => $itemData['pickup_time'] ?? $item['pickup_time'] ?? '',
                    'flight_number' => $itemData['flight_number'] ?? $item['flight_number'] ?? '',
                    'passengers' => $item['persons'],
                    'notes' => trim(
                        TransferBooking::passengerBreakdownNote(
                            (int) ($item['adults'] ?? $item['persons']),
                            (int) ($item['children'] ?? 0),
                            (int) ($item['infants'] ?? 0)
                        )."\n".$itemNotes
                    ),
                    'customer_name' => $itemName,
                    'customer_email' => $itemEmail,
                    'customer_phone' => $itemPhone,
                    'customer_whatsapp' => $itemPhone,
                    'billing_state' => IndianStates::normalize($item['billing_state'] ?? $itemData['billing_state'] ?? null),
                    'subtotal_amount' => $item['subtotal'] ?? $item['total_price'],
                    'tax_amount' => $item['tax_amount'] ?? 0,
                    'tax_breakdown' => $item['tax_breakdown'] ?? [],
                    'quoted_price' => $item['total_price'],
                    'points_earned' => $itemPointsEarned,
                    'points_redeemed' => $itemPointsRedeemed,
                    'coupon_discount' => $itemCouponDiscount,
                ];

                if ($appliedCoupon && $itemCouponDiscount > 0) {
                    $bookingData['notes'] = trim(($bookingData['notes'] ?? '')."\nCoupon {$appliedCoupon->code}: -₹".number_format($itemCouponDiscount, 2));
                }

                if ($loggedInCustomer) {
                    $bookingData['customer_id'] = $loggedInCustomer->id;
                }

                $mix = $item['vehicle_selection'];
                if (! empty($mix)) {
                    $optionsByType = collect($transportTypes)->keyBy('type');
                    $primaryType = collect($mix)->sortByDesc(fn ($qty, $t) => $qty * ($optionsByType[$t]['capacity'] ?? 0))->keys()->first();
                    $bookingData['vehicle_id'] = $optionsByType[$primaryType]['vehicle_id'] ?? null;
                    $bookingData['vehicle_selection'] = $mix;
                    $vehicleNote = 'Transport: '.TransferVehicle::mixSummaryLabel($mix, $transportTypes);
                    $bookingData['notes'] = trim(($bookingData['notes'] ?? '')."\n".$vehicleNote);
                }

                if ($airTicketPath) {
                    $bookingData['air_ticket'] = $airTicketPath;
                }

                if ($hotelBookingPath) {
                    $bookingData['hotel_booking'] = $hotelBookingPath;
                }

                if ($checkoutDisplayCurrency !== '') {
                    $bookingData['display_currency_code'] = $checkoutDisplayCurrency;
                } elseif (! empty($item['display_currency_code'])) {
                    $bookingData['display_currency_code'] = $item['display_currency_code'];
                }

                foreach (['passport_front', 'passport_back', 'pan_card_registration'] as $docField) {
                    if (! empty($identityDocuments[$docField])) {
                        $bookingData[$docField] = $identityDocuments[$docField];
                    }
                }

                $pendingCreations[] = [
                    'type' => 'transfer',
                    'title' => $item['title'],
                    'data' => $bookingData,
                    'item_total' => (float) ($item['total_price'] ?? 0),
                    'base_currency' => strtoupper((string) ($item['currency_code'] ?? 'THB')),
                    'currency' => strtoupper((string) ($bookingData['display_currency_code'] ?? $item['display_currency_code'] ?? $item['currency_code'] ?? 'THB')),
                ];
            }
        }

        // Razorpay charges INR. Cart totals are stored in each item's base currency
        // (transfers = THB) while the UI may convert to the customer's display currency.
        // Convert each net line from its base currency → INR so the charge matches the cart.
        $payableInr = 0.0;
        $remainingCouponForPay = $couponDiscountTotal;
        $remainingPointsForPay = $discountAmount;
        foreach ($pendingCreations as $pending) {
            $itemTotal = (float) ($pending['item_total'] ?? 0);
            $itemCoupon = 0.0;
            if ($remainingCouponForPay > 0) {
                $itemCoupon = min($remainingCouponForPay, $itemTotal);
                $remainingCouponForPay -= $itemCoupon;
            }
            $itemPointsDisc = 0.0;
            if ($remainingPointsForPay > 0) {
                $itemPointsDisc = min($remainingPointsForPay, max(0, $itemTotal - $itemCoupon));
                $remainingPointsForPay -= $itemPointsDisc;
            }
            $netBase = max(0, $itemTotal - $itemCoupon - $itemPointsDisc);
            $baseCode = strtoupper((string) ($pending['base_currency'] ?? 'INR')) ?: 'INR';
            $payableInr += RazorpayService::amountInInr($netBase, $baseCode);
        }
        // Keep paise so Razorpay matches the cart total (e.g. ₹5,727.48 → 572748 paise).
        $payableInr = round($payableInr, 2);

        $checkoutMeta = [
            'customer_id' => $loggedInCustomer?->id,
            'points_enabled' => (bool) $pointsEnabled,
            'redeemed_points' => $redeemedPoints,
            'total_points_earned' => $totalPointsEarned,
            'discount_amount' => $discountAmount,
            'coupon_id' => $appliedCoupon?->id,
            'coupon_discount_total' => $couponDiscountTotal,
            'payable_inr' => $payableInr,
        ];

        // Razorpay required when enabled and there is something to charge.
        if (RazorpayService::isEnabled() && $payableInr >= 1) {
            $session = PaymentSession::create([
                'type' => PaymentSession::TYPE_CART,
                'amount' => $payableInr,
                'currency' => 'INR',
                'status' => PaymentSession::STATUS_PENDING,
                'customer_id' => $loggedInCustomer?->id,
                'customer_name' => $name,
                'customer_email' => $email,
                'customer_phone' => $phone,
                'cart_payload' => [
                    'items' => $pendingCreations,
                    'meta' => $checkoutMeta,
                    'title' => 'Cart checkout ('.count($pendingCreations).' item'.(count($pendingCreations) === 1 ? '' : 's').')',
                ],
            ]);

            // Keep enriched cart until payment succeeds (cleared on verify).
            session(['cart' => $cart]);

            return redirect()->route('payment.razorpay.show', ['uuid' => $session->uuid]);
        }

        // Gateway off, or zero payable (e.g. full points): create bookings immediately.
        foreach ($pendingCreations as $pending) {
            $data = $pending['data'];
            if ($payableInr < 1 && RazorpayService::isEnabled()) {
                $data['payment_status'] = 'Paid';
                if ($pending['type'] === 'package') {
                    $data['booking_status'] = 'Confirmed';
                    $data['payment_method'] = 'points_or_zero';
                } else {
                    $data['status'] = 'confirmed';
                    $data['payment_method'] = 'points_or_zero';
                }
            }

            if ($pending['type'] === 'package') {
                $booking = $this->bookingService->createBooking($data);
                $createdBookings[] = [
                    'type' => 'package',
                    'ref' => $booking->booking_id,
                    'title' => $pending['title'],
                ];
            } else {
                $status = $data['status'] ?? 'pending';
                $booking = $this->transferBookingService->create($data, null, $status);
                $createdBookings[] = [
                    'type' => 'transfer',
                    'ref' => $booking->booking_ref,
                    'title' => $pending['title'],
                ];
            }
        }

        if ($appliedCoupon && $couponDiscountTotal > 0) {
            $refs = collect($createdBookings)->pluck('ref')->filter()->implode(', ');
            $appliedCoupon->recordUsage(
                $couponDiscountTotal,
                $loggedInCustomer,
                $email,
                $refs ?: null
            );
        }

        // Update Customer Points balance in database
        if ($loggedInCustomer && $pointsEnabled) {
            $customer = Customer::find($loggedInCustomer->id);
            if ($customer) {
                $customer->points = max(0, $customer->points - $redeemedPoints + $totalPointsEarned);
                $customer->save();
            }
        }

        // Clear Cart
        session()->forget('cart');
        BookingPdfAccess::remember(...array_column($createdBookings, 'ref'));

        // Flash message with transaction points info
        if ($pointsEnabled && $loggedInCustomer) {
            $msg = '';
            if ($redeemedPoints > 0) {
                $msg .= "Used {$redeemedPoints} points for ฿".number_format($discountAmount).' discount. ';
            }
            if ($totalPointsEarned > 0) {
                $msg .= "Earned {$totalPointsEarned} points for this booking!";
            }
            if ($msg) {
                session()->flash('success', $msg);
            }
        }

        return view('frontend.cart-success', compact('createdBookings', 'name', 'email'));
    }

    private function cartValidationFail(Request $request, array $errors)
    {
        if ($request->ajax() || $request->wantsJson()) {
            $formatted = [];
            foreach ($errors as $key => $message) {
                $formatted[$key] = is_array($message) ? $message : [$message];
            }

            return response()->json([
                'message' => 'The given data was invalid.',
                'errors' => $formatted,
            ], 422);
        }

        return back()->withInput()->withErrors($errors);
    }

    /**
     * @return array{passport_front?: string, passport_back?: string, pan_card_registration?: string}
     */
    private function resolveIdentityDocuments(
        Request $request,
        ?Customer $loggedInCustomer,
        bool $cartHasTransfersOrPackages,
        bool $customerHasIdentityDocs
    ): array {
        if (! $cartHasTransfersOrPackages) {
            return [];
        }

        if ($loggedInCustomer && $customerHasIdentityDocs) {
            return [
                'passport_front' => $loggedInCustomer->passport_front,
                'passport_back' => $loggedInCustomer->passport_back,
                'pan_card_registration' => $loggedInCustomer->pan_card_registration,
            ];
        }

        $documents = [];
        $customerUpdates = [];

        foreach (['passport_front', 'passport_back', 'pan_card_registration'] as $field) {
            if ($request->hasFile($field)) {
                $path = TransferBookingService::storeCustomerDocument($request->file($field));
                $documents[$field] = $path;
                $customerUpdates[$field] = $path;
            }
        }

        if ($loggedInCustomer && ! empty($customerUpdates)) {
            $loggedInCustomer->fill($customerUpdates);
            $loggedInCustomer->save();
        }

        return $documents;
    }

    /**
     * @return list<array{id: int, name: string, percentage: float}>
     */
    private function taxesConfigForPackage(TravelPackage $package): array
    {
        $package->loadMissing('taxes');

        return $package->taxes->where('is_active', true)->map(fn ($tax) => [
            'id' => $tax->id,
            'name' => $tax->name,
            'percentage' => (float) $tax->percentage,
        ])->values()->all();
    }
}
