<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use App\Models\TransferBooking;
use App\Models\TransferRoute;
use App\Models\TransferSpot;
use App\Models\TransferVehicle;
use App\Services\TransferBookingService;
use App\Support\IndianStates;
use App\Support\PriceMarkup;
use App\Support\TransferBookingRules;
use Barryvdh\DomPDF\Facade\Pdf;
use Database\Seeders\TransferSeeder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;

class TransferController extends Controller
{
    public function index(Request $request)
    {
        $this->ensureTransferData();

        $routes = collect();
        if (Schema::hasTable('transfer_routes')) {
            $query = TransferRoute::with('tradingCountry')
                ->active()
                ->orderBy('sort_order')
                ->orderBy('title');

            if ($request->filled('keyword')) {
                $tokens = preg_split('/\s+/u', trim((string) $request->keyword), -1, PREG_SPLIT_NO_EMPTY) ?: [];
                foreach ($tokens as $token) {
                    $like = '%' . $token . '%';
                    $query->where(function ($q) use ($like) {
                        $q->where('title', 'like', $like)
                            ->orWhere('pickup_label', 'like', $like)
                            ->orWhere('dropoff_label', 'like', $like)
                            ->orWhere('category', 'like', $like);
                    });
                }
            }

            $routes = $query->get();
        }

        return view('frontend.transfer-list', compact('routes'));
    }

    public function book(Request $request)
    {
        $this->ensureTransferData();

        $selectedRoute = null;
        if ($request->filled('route') && Schema::hasTable('transfer_routes')) {
            $selectedRoute = TransferRoute::with(['taxes', 'tradingCountry'])->active()->find($request->route);
        }

        if (! $selectedRoute && Schema::hasTable('transfer_routes')) {
            $selectedRoute = TransferRoute::findActiveForEndpoints(
                (int) $request->get('pickup_spot_id') ?: null,
                (int) $request->get('dropoff_spot_id') ?: null,
                (string) $request->get('pickup_custom', ''),
                (string) $request->get('dropoff_custom', ''),
            );
        }

        $spots = TransferSpot::active()->get();
        if ($spots->isEmpty()) {
            $spots = TransferSpot::orderBy('sort_order')->orderBy('name')->get();
        }

        $adults = max(1, (int) $request->get('adults', (int) $request->get('passengers', 1)));
        $children = max(0, (int) $request->get('children', 0));
        $infants = max(0, (int) $request->get('infants', 0));
        $passengers = $adults + $children + $infants;

        $allowedVehicleIds = ($selectedRoute && is_array($selectedRoute->allowed_vehicle_ids) && count($selectedRoute->allowed_vehicle_ids) > 0)
            ? $selectedRoute->allowed_vehicle_ids
            : null;

        $transportTypes = TransferVehicle::transportTypeOptions($allowedVehicleIds, $selectedRoute?->vehicle_prices);
        $suggestedMix = TransferVehicle::suggestMixForPassengers($passengers, $transportTypes);

        $vehicleMix = $suggestedMix;
        if (old('vehicles') && is_array(old('vehicles'))) {
            $vehicleMix = array_merge($suggestedMix, old('vehicles'));
        }

        $pickupSpotId = old('pickup_spot_id', $request->get('pickup_spot_id', $selectedRoute?->pickup_spot_id));
        $dropoffSpotId = old('dropoff_spot_id', $request->get('dropoff_spot_id', $selectedRoute?->dropoff_spot_id));
        $pickupCustom = old('pickup_custom', $request->get('pickup_custom', $pickupSpotId ? '' : $selectedRoute?->pickup_label));
        $dropoffCustom = old('dropoff_custom', $request->get('dropoff_custom', $dropoffSpotId ? '' : $selectedRoute?->dropoff_label));
        $travelDate = old('travel_date', $request->get('travel_date'));
        $travelDateError = null;
        if ($travelDate && TransferBookingRules::advanceRestrictionEnabled() && ! TransferBookingRules::isAllowedDate($travelDate)) {
            $travelDateError = TransferBookingRules::validationMessage();
            if (! old('travel_date')) {
                $travelDate = null;
            }
        }

        $minTravelDate = TransferBookingRules::minTravelDateString();
        $transferAdvanceRestriction = TransferBookingRules::advanceRestrictionEnabled();

        $vehiclesListQuery = TransferVehicle::active();
        if ($allowedVehicleIds) {
            $vehiclesListQuery = $vehiclesListQuery->whereIn('id', $allowedVehicleIds);
        }
        $vehiclesList = $vehiclesListQuery->get()->map(function ($v) use ($selectedRoute) {
            $routePrice = $selectedRoute ? $selectedRoute->vehiclePriceFor($v->id) : null;
            $base = $routePrice !== null ? (float) $routePrice : (float) $v->price;
            $v->price = PriceMarkup::apply($base);

            return $v;
        })->filter(fn ($v) => (float) $v->price > 0)->values();

        $routeTaxes = $selectedRoute
            ? $selectedRoute->taxes->where('is_active', true)->map(fn ($tax) => [
                'id' => $tax->id,
                'name' => $tax->name,
                'percentage' => (float) $tax->percentage,
            ])->values()
            : collect();

        $viewData = compact(
            'spots',
            'passengers',
            'adults',
            'children',
            'infants',
            'transportTypes',
            'suggestedMix',
            'vehicleMix',
            'selectedRoute',
            'pickupSpotId',
            'dropoffSpotId',
            'pickupCustom',
            'dropoffCustom',
            'travelDate',
            'travelDateError',
            'minTravelDate',
            'transferAdvanceRestriction',
            'vehiclesList',
            'routeTaxes',
        );

        if ($request->ajax() || $request->boolean('modal')) {
            return view('frontend.partials.transfer-book-modal-content', $viewData);
        }

        return view('frontend.transfer', $viewData);
    }

    public function store(Request $request)
    {
        $route = null;
        if ($request->filled('transfer_route_id')) {
            $route = TransferRoute::with(['taxes', 'tradingCountry'])->active()->find($request->transfer_route_id);
        }
        $category = $route ? ($route->category ?: 'arrival') : 'arrival';
        if ($route && $category !== 'intercity') {
            $titleLower = strtolower($route->title);
            if (str_contains($titleLower, 'hotel to hotel') || (str_contains($titleLower, 'hotel') && str_contains($titleLower, 'to') && substr_count($titleLower, 'hotel') >= 2)) {
                $category = 'intercity';
            }
        }

        $allowedVehicleIds = ($route && is_array($route->allowed_vehicle_ids) && count($route->allowed_vehicle_ids) > 0)
            ? $route->allowed_vehicle_ids
            : null;

        $transportTypes = TransferVehicle::transportTypeOptions($allowedVehicleIds, $route?->vehicle_prices);
        $validTypes = collect($transportTypes)->pluck('type')->all();
        $loggedInCustomer = Auth::guard('customer')->user();
        $bookingForOther = $request->boolean('booking_for_other');
        $needsContactFields = ! $loggedInCustomer || $bookingForOther;

        $isIntercity = ($category === 'intercity');

        $rules = [
            'transfer_route_id' => 'nullable|exists:transfer_routes,id',
            'pickup_spot_id' => 'nullable|exists:transfer_spots,id',
            'dropoff_spot_id' => 'nullable|exists:transfer_spots,id',
            'pickup_custom' => $isIntercity ? 'required|string|max:255' : 'nullable|string|max:255',
            'dropoff_custom' => $isIntercity ? 'required|string|max:255' : 'nullable|string|max:255',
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
            'flight_number' => $isIntercity ? 'nullable|string|max:100' : 'required|string|max:100',
            'passengers' => 'required|integer|min:1|max:99',
            'vehicles' => 'nullable|array',
            'vehicles.*' => 'integer|min:0|max:20',
            'vehicles_by_id' => 'nullable|array',
            'vehicles_by_id.*' => 'integer|min:0|max:20',
            'air_ticket' => $isIntercity ? 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120' : 'required|file|mimes:pdf,jpg,jpeg,png|max:5120',
            'booking_for_other' => 'nullable|boolean',
            'notes' => 'nullable|string|max:2000',
            'hotel_name' => $isIntercity ? 'nullable|string|max:255' : 'required|string|max:255',
            'display_currency_code' => 'nullable|string|max:10',
            'billing_state' => ['nullable', 'string', Rule::in(IndianStates::list())],
        ];

        if ($needsContactFields) {
            $rules['customer_name'] = 'required|string|max:255';
            $rules['customer_email'] = 'required|email|max:255';
            $rules['customer_phone'] = 'required|string|max:50';
        } else {
            $rules['customer_name'] = 'nullable|string|max:255';
            $rules['customer_email'] = 'nullable|email|max:255';
            $rules['customer_phone'] = 'required|string|max:50';
        }

        $data = $request->validate($rules);
        $data['billing_state'] = IndianStates::normalize($data['billing_state'] ?? null);

        if ($loggedInCustomer) {
            $data['customer_id'] = $loggedInCustomer->id;
            if (! $bookingForOther) {
                $data['customer_name'] = $loggedInCustomer->name;
                $data['customer_email'] = $loggedInCustomer->email;
                $phone = trim((string) ($request->input('customer_phone', '')));
                if ($phone === '') {
                    $phone = trim((string) ($loggedInCustomer->phone ?? ''));
                }
                $data['customer_phone'] = $phone;
            }
        }

        $data['customer_whatsapp'] = trim((string) ($data['customer_phone'] ?? ''));

        if ($loggedInCustomer && ! $bookingForOther && ! empty($data['customer_phone'])) {
            $loggedInCustomer->phone = $data['customer_phone'];
            $loggedInCustomer->save();
        }

        unset($data['booking_for_other']);

        // $route is already retrieved above

        if (empty($data['pickup_spot_id']) && empty(trim($data['pickup_custom'] ?? ''))) {
            if ($route?->pickup_spot_id) {
                $data['pickup_spot_id'] = $route->pickup_spot_id;
            } else {
                return $this->transferValidationFail($request, ['pickup_spot_id' => 'Please select or enter a pickup location.']);
            }
        }
        if (empty($data['dropoff_spot_id']) && empty(trim($data['dropoff_custom'] ?? ''))) {
            if ($route?->dropoff_spot_id) {
                $data['dropoff_spot_id'] = $route->dropoff_spot_id;
            } else {
                return $this->transferValidationFail($request, ['dropoff_spot_id' => 'Please select or enter a drop-off location.']);
            }
        }

        $vehicleQtyById = [];
        foreach (($data['vehicles_by_id'] ?? []) as $vehicleId => $qty) {
            $qty = (int) $qty;
            if ($qty > 0) {
                $vehicleQtyById[(int) $vehicleId] = $qty;
            }
        }

        $mix = [];
        if (! empty($vehicleQtyById)) {
            $vehicleQuery = TransferVehicle::active()->whereIn('id', array_keys($vehicleQtyById));
            if ($allowedVehicleIds) {
                $vehicleQuery = $vehicleQuery->whereIn('id', $allowedVehicleIds);
            }
            $vehicles = $vehicleQuery->get()->keyBy('id');

            if ($vehicles->count() !== count($vehicleQtyById)) {
                return $this->transferValidationFail($request, ['vehicles' => 'Invalid vehicle selection. Please refresh and try again.']);
            }

            foreach ($vehicleQtyById as $vehicleId => $qty) {
                $vehicle = $vehicles->get($vehicleId);
                if (! $vehicle) {
                    continue;
                }
                $type = $vehicle->vehicle_type ?? 'other';
                $mix[$type] = ($mix[$type] ?? 0) + $qty;
            }
        } else {
            foreach ($validTypes as $type) {
                $qty = (int) ($data['vehicles'][$type] ?? 0);
                if ($qty > 0) {
                    $mix[$type] = $qty;
                }
            }
        }

        if (! empty($transportTypes)) {
            if (empty($mix)) {
                return $this->transferValidationFail($request, ['vehicles' => 'Please select at least one vehicle.']);
            }

            $capacityPassengers = (int) $request->input('adults', 1) + (int) $request->input('children', 0);
            if (! empty($vehicleQtyById)) {
                $vehicleQuery = TransferVehicle::active()->whereIn('id', array_keys($vehicleQtyById));
                if ($allowedVehicleIds) {
                    $vehicleQuery = $vehicleQuery->whereIn('id', $allowedVehicleIds);
                }
                $vehicles = $vehicleQuery->get()->keyBy('id');
                $totalCapacity = 0;
                foreach ($vehicleQtyById as $vehicleId => $qty) {
                    $v = $vehicles->get($vehicleId);
                    if ($v) {
                        $totalCapacity += (int) $v->capacity * max(0, (int) $qty);
                    }
                }
                if ($totalCapacity < $capacityPassengers) {
                    return $this->transferValidationFail($request, [
                        'vehicles' => 'Selected vehicles provide '.$totalCapacity.' seats but you have '.$capacityPassengers.' passengers (excluding infants). Add more vehicles or adjust quantities.',
                    ]);
                }
            } else {
                $totalCapacity = TransferVehicle::totalCapacityForMix($mix, $transportTypes);
                if ($totalCapacity < $capacityPassengers) {
                    return $this->transferValidationFail($request, [
                        'vehicles' => 'Selected vehicles provide '.$totalCapacity.' seats but you have '.$capacityPassengers.' passengers (excluding infants). Add more vehicles or adjust quantities.',
                    ]);
                }
            }
        }

        $optionsByType = collect($transportTypes)->keyBy('type');
        $primaryType = collect($mix)->sortByDesc(fn ($qty, $type) => $qty * ($optionsByType[$type]['capacity'] ?? 0))->keys()->first();
        $data['vehicle_id'] = $optionsByType[$primaryType]['vehicle_id'] ?? null;
        $data['vehicle_selection'] = $mix;
        $vehicleNote = 'Transport: '.TransferVehicle::mixSummaryLabel($mix, $transportTypes);
        $data['notes'] = trim(($data['notes'] ?? '')."\n".$vehicleNote);

        if ($route) {
            $totalPrice = 0;
            if (! empty($vehicleQtyById)) {
                $vehicleQuery = TransferVehicle::active()->whereIn('id', array_keys($vehicleQtyById));
                if ($allowedVehicleIds) {
                    $vehicleQuery = $vehicleQuery->whereIn('id', $allowedVehicleIds);
                }
                $vehicles = $vehicleQuery->get()->keyBy('id');

                foreach ($vehicleQtyById as $vehicleId => $qty) {
                    $v = $vehicles->get($vehicleId);
                    if (! $v) {
                        continue;
                    }
                    $routePrice = TransferVehicle::resolveRoutePrice($route->vehicle_prices, (int) $vehicleId);
                    $base = $routePrice !== null ? (float) $routePrice : (float) $v->price;
                    $unit = PriceMarkup::apply($base);
                    $totalPrice += $unit * max(0, (int) $qty);
                }
            } else {
                foreach ($mix as $type => $qty) {
                    if (isset($optionsByType[$type])) {
                        $totalPrice += $optionsByType[$type]['price'] * $qty;
                    }
                }
            }

            $totalVehicles = ! empty($vehicleQtyById) ? array_sum($vehicleQtyById) : array_sum($mix);
            if ($totalPrice <= 0) {
                $totalPrice = PriceMarkup::apply((float) $route->price) * max(1, $totalVehicles);
            }
            $quote = TransferBookingService::quoteFromSubtotal($route, (float) $totalPrice, $data['billing_state'] ?? null);
            $data['subtotal_amount'] = $quote['subtotal'];
            $data['tax_amount'] = $quote['tax_amount'];
            $data['tax_breakdown'] = $quote['tax_breakdown'];
            $data['quoted_price'] = $quote['total_price'];
            $routeNote = 'Route: '.$route->title.' — '.$route->formattedPrice($quote['total_price']).($totalVehicles > 1 ? ' ('.$totalVehicles.' vehicles)' : '');
            $data['notes'] = trim(($data['notes'] ?? '')."\n".$routeNote);
        }

        if ($request->filled('hotel_name')) {
            $data['notes'] = trim('Hotel Name: '.$request->hotel_name."\n".($data['notes'] ?? ''));
        }

        $adults = (int) $request->input('adults', 1);
        $children = (int) $request->input('children', 0);
        $infants = (int) $request->input('infants', 0);
        $data['notes'] = trim(
            TransferBooking::passengerBreakdownNote($adults, $children, $infants)."\n".($data['notes'] ?? '')
        );

        unset($data['vehicles']);
        unset($data['vehicles_by_id']);

        $booking = app(TransferBookingService::class)->create(
            $data,
            $request->file('air_ticket'),
            'pending'
        );

        $successUrl = route('transfer.success', $booking->booking_ref);

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'redirect' => $successUrl,
                'message' => 'Your transfer request has been submitted. We will contact you shortly.',
            ]);
        }

        return redirect()->to($successUrl)
            ->with('success', 'Your transfer request has been submitted. We will contact you shortly.');
    }

    public function success(string $ref)
    {
        $booking = TransferBooking::with(['pickupSpot', 'dropoffSpot', 'transferRoute.tradingCountry'])->where('booking_ref', $ref)->firstOrFail();

        return view('frontend.transfer-success', compact('booking'));
    }

    public function transferPdf(string $ref)
    {
        $booking = TransferBooking::with(['pickupSpot', 'dropoffSpot', 'transferRoute.tradingCountry', 'vehicle'])->where('booking_ref', $ref)->firstOrFail();

        $logo = Setting::get('site_logo');
        $siteName = Setting::get('site_name', 'HolidayKart');
        $email = Setting::get('contact_email', 'info@holidaykart.com');
        $phone = Setting::get('contact_phone', '+916289684135');
        $address = Setting::get('contact_address', 'Jaipur, Rajasthan, India');

        $pdf = Pdf::loadView('pdf.transfer-ticket', compact('booking', 'logo', 'siteName', 'email', 'phone', 'address'));

        return $pdf->stream($booking->booking_ref.'.pdf');
    }

    private function transferValidationFail(Request $request, array $errors)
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

    private function ensureTransferData(): void
    {
        if (! Schema::hasTable('transfer_spots') || ! Schema::hasTable('transfer_vehicles')) {
            return;
        }

        if (TransferSpot::count() === 0 || TransferVehicle::count() === 0) {
            TransferSeeder::seedDefaults();
        }

        if (Schema::hasTable('transfer_routes') && TransferRoute::count() === 0) {
            TransferSeeder::seedRoutes();
        }
    }
}
