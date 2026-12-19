<?php

namespace App\Http\Controllers;

use App\Mail\CustomPackageInquiryConfirmationMail;
use App\Mail\CustomPackageInquiryMail;
use App\Mail\CustomPackageLeadMail;
use App\Models\CustomPackageSave;
use App\Models\Destination;
use App\Models\Inquiry;
use App\Models\Setting;
use App\Models\Tax;
use App\Models\TradingCountry;
use App\Models\TransferRoute;
use App\Models\TransferSpot;
use App\Models\TransferVehicle;
use App\Models\TravelPackage;
use App\Services\BookingService;
use App\Services\CustomPackageDraftService;
use App\Services\PaymentCheckoutService;
use App\Services\RazorpayService;
use App\Services\TaxCalculator;
use App\Support\BookingPdfAccess;
use App\Support\PriceMarkup;
use App\Support\QuoteDisplayRounding;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;

class CustomPackageController extends Controller
{
    public function __construct(
        protected BookingService $bookingService,
        protected CustomPackageDraftService $drafts
    ) {}

    public function build(Request $request)
    {
        // Canonical UX lives on packages hub customize tab.
        return redirect()->route('packages', ['tab' => 'customize']);
    }

    /**
     * Payload for the day-wise customize builder (Blade + JS).
     *
     * @return array{destinations: mixed, activities: array, transfers: array, vehicles: array, activityCities: array, transferCities: array, quoteUrl: string, quoteTransferUrl: string, startInquiryUrl: string, submitInquiryUrl: string, csrf: string}
     */
    public function builderPayload(): array
    {
        $restoreSave = $this->restoreSavePayload();

        $destinations = Destination::where('status', 'published')->orderBy('name')->get(['id', 'name', 'country']);

        $vehicles = TransferVehicle::active()
            ->get(['id', 'name', 'capacity'])
            ->keyBy('id')
            ->map(fn ($v) => [
                'id' => (int) $v->id,
                'name' => (string) $v->name,
                'capacity' => (int) ($v->capacity ?? 0),
            ])
            ->all();

        $activities = TravelPackage::with(['tradingCountry'])
            ->where('type', 'activity')
            ->where('status', 'published')
            ->where('slug', '!=', 'custom-package')
            ->orderBy('sort_order')
            ->orderBy('title')
            ->get()
            ->map(fn (TravelPackage $activity) => $this->serializeActivity($activity, $vehicles))
            ->values()
            ->all();

        $transfers = TransferRoute::with(['tradingCountry', 'pickupSpot', 'dropoffSpot'])
            ->active()
            ->orderByRaw("CASE category WHEN 'arrival' THEN 0 WHEN 'departure' THEN 1 ELSE 2 END")
            ->orderBy('sort_order')
            ->orderBy('title')
            ->get()
            ->map(fn (TransferRoute $route) => $this->serializeTransfer($route))
            ->values()
            ->all();

        $activityCities = $this->uniqueCityNames(
            collect($activities)->pluck('location')->all()
        );
        if ($activityCities === []) {
            $activityCities = $this->uniqueCityNames($destinations->pluck('name')->all());
        }

        $transferCities = $this->uniqueCityNames(
            array_merge(
                TransferSpot::query()
                    ->whereIn('is_active', [1, true])
                    ->whereNotNull('city')
                    ->where('city', '!=', '')
                    ->pluck('city')
                    ->all(),
                collect($transfers)->pluck('pickup_city')->all(),
                collect($transfers)->pluck('dropoff_city')->all()
            )
        );
        if ($transferCities === []) {
            $transferCities = $activityCities;
        }

        $cities = $this->uniqueCityNames(array_merge($activityCities, $transferCities));
        if ($cities === []) {
            $cities = $this->uniqueCityNames($destinations->pluck('name')->all());
        }

        $customPackageTaxes = Tax::forCustomPackage()
            ->map(fn (Tax $tax) => [
                'id' => (int) $tax->id,
                'name' => (string) $tax->name,
                'percentage' => (float) $tax->percentage,
            ])
            ->values()
            ->all();

        return [
            'destinations' => $destinations,
            'activities' => $activities,
            'transfers' => $transfers,
            'vehicles' => array_values($vehicles),
            'activityCities' => $activityCities,
            'transferCities' => $transferCities,
            'cities' => $cities,
            'customPackageTaxes' => $customPackageTaxes,
            'quoteUrl' => route('cart.quote-activity'),
            'quoteTransferUrl' => route('packages.custom.quote-transfer'),
            'startInquiryUrl' => route('packages.custom.start-inquiry'),
            'submitInquiryUrl' => route('packages.custom.submit-inquiry'),
            'saveUrl' => route('packages.custom.save'),
            'bookNowUrl' => route('packages.custom.book-now'),
            'loginUrl' => route('user.login', ['redirect' => '/packages?tab=customize']),
            'registerUrl' => route('user.register', ['redirect' => '/packages?tab=customize']),
            'loggedIn' => Auth::guard('customer')->check(),
            'restoreSave' => $restoreSave,
            'draftUrl' => route('packages.custom.draft'),
            'builderUrl' => route('packages', ['tab' => 'customize']),
            'restoreDraft' => $restoreSave ? null : $this->drafts->restorePayload(Auth::guard('customer')->user()),
            'csrf' => csrf_token(),
        ];
    }

    public function quoteTransfer(Request $request)
    {
        $data = $request->validate([
            'transfer_route_id' => 'required|integer|exists:transfer_routes,id',
            'vehicle_type' => 'required|string|max:50',
            'vehicle_qty' => 'required|integer|min:1|max:20',
            'billing_state' => 'nullable|string|max:100',
        ]);

        $route = TransferRoute::with(['taxes', 'tradingCountry'])->findOrFail($data['transfer_route_id']);
        if (! $route->is_active) {
            throw ValidationException::withMessages([
                'transfer_route_id' => 'This transfer route is unavailable.',
            ]);
        }

        $transportTypes = TransferVehicle::transportTypeOptions(
            $route->allowed_vehicle_ids,
            $route->vehicle_prices
        );
        $option = collect($transportTypes)->firstWhere('type', $data['vehicle_type']);
        if (! $option) {
            throw ValidationException::withMessages([
                'vehicle_type' => 'Please select a valid vehicle for this transfer.',
            ]);
        }

        $qty = max(1, (int) $data['vehicle_qty']);
        $subtotal = (float) $option['price'] * $qty;
        // Line quotes are pre-tax; customize-package taxes apply on the package total.
        $quote = QuoteDisplayRounding::apply([
            'subtotal' => $subtotal,
            'tax_amount' => 0.0,
            'tax_breakdown' => [],
            'total_price' => $subtotal,
        ]);

        return response()->json([
            'success' => true,
            'quote' => $quote,
            'currency_code' => strtoupper((string) ($route->currencyCode() ?? 'THB')),
            'currency_symbol' => (string) ($route->currencySymbol() ?? '฿'),
        ]);
    }

    public function startInquiry(Request $request)
    {
        $data = $request->validate([
            'travel_date' => 'required|date|after_or_equal:today',
            'adults' => 'required|integer|min:1|max:30',
            'children' => 'nullable|integer|min:0|max:30',
            'infants' => 'nullable|integer|min:0|max:30',
            'contact_name' => 'required|string|max:150',
            'contact_email' => 'required|email|max:150',
            'contact_phone' => ['required', 'string', 'max:30', 'regex:/^[0-9+\-\s()]{7,30}$/'],
            'cities' => 'required|array|min:1',
            'cities.*.city' => 'required|string|max:120',
            'cities.*.transfer_city' => 'nullable|string|max:120',
            'cities.*.nights' => 'required|integer|min:1|max:14',
        ]);

        $adults = (int) $data['adults'];
        $children = (int) ($data['children'] ?? 0);
        $infants = (int) ($data['infants'] ?? 0);
        $passengersLabel = $this->passengersLabel($adults, $children, $infants);
        $cityLines = [];
        foreach ($data['cities'] as $index => $row) {
            if (empty($data['cities'][$index]['transfer_city'])) {
                $data['cities'][$index]['transfer_city'] = $row['city'];
            }
            $nights = (int) $row['nights'];
            $cityLines[] = $data['cities'][$index]['city'].' ('.$nights.' night'.($nights !== 1 ? 's' : '').')';
        }

        $messageLines = [
            'A guest started a custom package enquiry on the website.',
            'They have not submitted the full itinerary yet.',
            '',
            'Name: '.$data['contact_name'],
            'Email: '.$data['contact_email'],
            'Phone: '.$data['contact_phone'],
            'Travel date: '.$data['travel_date'],
            'Passengers: '.$passengersLabel,
            '',
            'Trip plan:',
            ...$cityLines,
        ];

        Inquiry::create([
            'name' => $data['contact_name'],
            'email' => $data['contact_email'],
            'phone' => $data['contact_phone'],
            'subject' => 'Custom Package Enquiry Started',
            'message' => implode("\n", $messageLines),
            'status' => 'unread',
        ]);

        $leadData = [
            'contact_name' => $data['contact_name'],
            'contact_email' => $data['contact_email'],
            'contact_phone' => $data['contact_phone'],
            'travel_date' => $data['travel_date'],
            'passengers_label' => $passengersLabel,
            'cities' => $data['cities'],
            'cities_label' => implode(', ', $this->uniqueCityNames(array_column($data['cities'], 'city'))),
        ];

        $meta = [
            'submitted_at' => now(),
            'page_url' => $request->headers->get('referer') ?: route('packages', ['tab' => 'customize']),
            'ip' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ];

        $adminEmail = Setting::get('contact_email', config('mail.from.address'));
        dispatch(function () use ($adminEmail, $leadData, $meta) {
            try {
                if ($adminEmail) {
                    Mail::to($adminEmail)->send(new CustomPackageLeadMail($leadData, $meta));
                }
            } catch (\Throwable $e) {
                report($e);
            }
        })->afterResponse();

        return response()->json([
            'success' => true,
            'message' => 'Enquiry received. Continue adding transfers and activities.',
        ]);
    }

    public function saveDraft(Request $request)
    {
        CustomPackageSave::pruneExpired();

        $customer = Auth::guard('customer')->user();
        if (! $customer) {
            return response()->json([
                'success' => false,
                'auth_required' => true,
                'message' => 'Unable to save without login or signup.',
                'login_url' => route('user.login', ['redirect' => '/packages?tab=customize']),
                'register_url' => route('user.register', ['redirect' => '/packages?tab=customize']),
            ], 401);
        }

        $assembled = $this->assembleCustomPackage($request);
        $data = $assembled['data'];
        $builderState = $request->input('builder_state');
        if (! is_array($builderState)) {
            $builderState = null;
        }

        $save = CustomPackageSave::create([
            'customer_id' => $customer->id,
            'title' => $assembled['title'],
            'travel_date' => $data['travel_date'],
            'days' => $assembled['daysCount'],
            'adults' => $assembled['adults'],
            'children' => $assembled['children'],
            'infants' => $assembled['infants'],
            'contact_name' => $data['contact_name'],
            'contact_email' => $data['contact_email'],
            'contact_phone' => $data['contact_phone'],
            'cities' => $data['cities'],
            'days_data' => $assembled['normalizedDays'],
            'builder_state' => $builderState,
            'subtotal' => $assembled['subtotal'],
            'tax_amount' => $assembled['taxAmount'],
            'total_amount' => $assembled['totalPrice'],
            'currency_code' => $assembled['currencyCode'],
            'currency_symbol' => $assembled['currencySymbol'],
            'expires_at' => now()->addDays(CustomPackageSave::VALID_DAYS),
        ]);
        $this->drafts->forget($customer);

        return response()->json([
            'success' => true,
            'message' => 'Saved to your account. Valid for 7 days.',
            'save_id' => $save->id,
            'expires_at' => $save->expires_at->toIso8601String(),
            'valid_until' => $save->expires_at->format('d M Y'),
            'pdf_url' => route('packages.custom.save.pdf', $save),
            'continue_url' => route('packages', ['tab' => 'customize', 'save' => $save->id]),
        ]);
    }

    public function bookNow(Request $request, PaymentCheckoutService $payments)
    {
        $assembled = $this->assembleCustomPackage($request);
        $data = $assembled['data'];
        $customer = Auth::guard('customer')->user();

        $bookingData = [
            'package_id' => $this->getCustomPackagePlaceholderId(),
            'travel_date' => $data['travel_date'],
            'persons' => $assembled['persons'],
            'adults' => $assembled['adults'],
            'children' => $assembled['children'],
            'infants' => $assembled['infants'],
            'notes' => $data['notes'] ?? '',
            'customer_name' => $data['contact_name'],
            'email' => $data['contact_email'],
            'phone' => $data['contact_phone'],
            'is_custom' => true,
            'custom_price' => $assembled['totalPrice'],
            'activity_meta' => [
                'is_custom' => true,
                'title' => $assembled['title'],
                'custom_data' => $assembled['normalizedDays'],
                'subtotal' => $assembled['subtotal'],
                'tax_amount' => $assembled['taxAmount'],
                'currency_code' => $assembled['currencyCode'],
                'currency_symbol' => $assembled['currencySymbol'],
            ],
        ];

        if ($customer) {
            $bookingData['customer_id'] = $customer->id;
        }

        $booking = $this->bookingService->createBooking($bookingData);
        BookingPdfAccess::remember($booking->booking_id);
        $this->drafts->forget($customer);
        $payment = RazorpayService::isEnabled() ? $payments->startBookingPayment($booking) : null;

        return response()->json([
            'success' => true,
            'message' => 'Booking created. Redirecting…',
            'redirect' => $payment
                ? route('payment.razorpay.show', ['uuid' => $payment->uuid])
                : route('booking.success', $booking->booking_id),
        ]);
    }

    public function downloadPdf(CustomPackageSave $save)
    {
        $customer = Auth::guard('customer')->user();
        if (! $customer || (int) $save->customer_id !== (int) $customer->id || $save->isExpired()) {
            abort(404);
        }

        $siteName = Setting::get('site_name', 'HolidayKart');
        $logo = Setting::get('site_logo');
        $email = Setting::get('contact_email');
        $phone = Setting::get('contact_phone');
        $address = Setting::get('contact_address');

        $pdf = Pdf::loadView('pdf.custom-package-save', compact('save', 'siteName', 'logo', 'email', 'phone', 'address'));

        return $pdf->download('custom-package-'.$save->id.'.pdf');
    }

    public function submitInquiry(Request $request)
    {
        $assembled = $this->assembleCustomPackage($request);
        $data = $assembled['data'];
        $normalizedDays = $assembled['normalizedDays'];
        $inquiryData = $assembled['inquiryData'];
        $title = $assembled['title'];
        $taxAmount = $assembled['taxAmount'];
        $totalPrice = $assembled['totalPrice'];
        $currencyCode = $assembled['currencyCode'];
        $currencySymbol = $assembled['currencySymbol'];
        $passengersLabel = $assembled['passengersLabel'];
        $lineTitles = $assembled['lineTitles'];

        $meta = [
            'submitted_at' => now(),
            'page_url' => $request->headers->get('referer') ?: route('packages', ['tab' => 'customize']),
            'ip' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ];

        $messageLines = [
            'Custom package inquiry submitted from the website.',
            'Trip: '.$title,
            'Travel date: '.$data['travel_date'],
            'Phone: '.$data['contact_phone'],
            'Passengers: '.$passengersLabel,
            'Estimated total: '.$currencySymbol.number_format($totalPrice, 2).' '.$currencyCode,
            'Subtotal: '.$currencySymbol.number_format((float) $inquiryData['subtotal'], 2),
            'Tax: '.$currencySymbol.number_format($taxAmount, 2),
            '',
            'Day-wise plan:',
        ];

        foreach ($normalizedDays as $day) {
            $dayLabel = 'Day '.$day['day'];
            if (! empty($day['city'])) {
                $dayLabel .= ' ('.$day['city'].')';
            }
            if (! empty($day['transfer_city'])) {
                $dayLabel .= ' [transfer: '.$day['transfer_city'].']';
            }
            $itemLabels = [];
            foreach ($day['items'] as $item) {
                $itemLabels[] = ucfirst($item['type']).': '.$item['title']
                    .' — '.($item['currency_symbol'] ?? $currencySymbol).number_format((float) ($item['quote']['subtotal'] ?? 0), 2);
            }
            $messageLines[] = $dayLabel.': '.implode('; ', $itemLabels);
        }

        if (! empty($inquiryData['notes'])) {
            $messageLines[] = '';
            $messageLines[] = 'Notes: '.$inquiryData['notes'];
        }

        if ($lineTitles !== []) {
            $messageLines[] = '';
            $messageLines[] = 'Items: '.implode(', ', array_slice($lineTitles, 0, 12));
        }

        Inquiry::create([
            'name' => $data['contact_name'],
            'email' => $data['contact_email'],
            'phone' => $data['contact_phone'],
            'subject' => 'Custom Package Inquiry',
            'message' => implode("\n", $messageLines),
            'status' => 'unread',
        ]);
        $this->drafts->forget(Auth::guard('customer')->user());

        $adminEmail = Setting::get('contact_email', config('mail.from.address'));
        $customerEmail = $data['contact_email'];

        // Send mail after the HTTP response so the UI is not blocked by SMTP.
        dispatch(function () use ($adminEmail, $customerEmail, $inquiryData, $meta) {
            try {
                if ($adminEmail) {
                    Mail::to($adminEmail)->send(new CustomPackageInquiryMail($inquiryData, $meta));
                }
                Mail::to($customerEmail)->send(new CustomPackageInquiryConfirmationMail($inquiryData));
            } catch (\Throwable $e) {
                report($e);
            }
        })->afterResponse();

        session()->flash(
            'success',
            'Your custom package inquiry has been submitted. Please check your email for confirmation — our team will contact you shortly.'
        );

        return response()->json([
            'success' => true,
            'message' => 'Your custom package inquiry has been submitted. Please check your email for confirmation.',
            'redirect' => route('packages', ['tab' => 'customize']),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function assembleCustomPackage(Request $request): array
    {
        $data = $request->validate($this->customPackageRules());

        $adults = (int) $data['adults'];
        $children = (int) ($data['children'] ?? 0);
        $infants = (int) ($data['infants'] ?? 0);
        $persons = max(1, $adults + $children + $infants);

        $normalizedDays = [];
        $subtotal = 0.0;
        $currencyCode = null;
        $currencySymbol = null;
        $lineTitles = [];

        foreach ($data['days_data'] as $dayBlock) {
            $dayNo = (int) $dayBlock['day'];
            $items = [];

            foreach ($dayBlock['items'] as $rawItem) {
                $itemType = ($rawItem['type'] ?? 'activity') === 'transfer' ? 'transfer' : 'activity';

                if ($itemType === 'transfer') {
                    $route = TransferRoute::with(['taxes', 'tradingCountry'])->findOrFail($rawItem['transfer_route_id'] ?? 0);
                    if (! $route->is_active) {
                        throw ValidationException::withMessages([
                            'days_data' => 'Day '.$dayNo.' — one of the selected transfers is unavailable.',
                        ]);
                    }

                    $vehicleType = (string) ($rawItem['vehicle_type'] ?? '');
                    $vehicleQty = max(1, (int) ($rawItem['vehicle_qty'] ?? 1));
                    $transportTypes = TransferVehicle::transportTypeOptions(
                        $route->allowed_vehicle_ids,
                        $route->vehicle_prices
                    );
                    $option = collect($transportTypes)->firstWhere('type', $vehicleType);
                    if (! $option) {
                        throw ValidationException::withMessages([
                            'days_data' => 'Day '.$dayNo.' — '.$route->title.': please select a valid vehicle.',
                        ]);
                    }

                    // Prefer the already-quoted UI estimate so inquiry submit stays fast.
                    $lineSubtotal = isset($rawItem['quoted_subtotal']) && is_numeric($rawItem['quoted_subtotal'])
                        ? (float) $rawItem['quoted_subtotal']
                        : ((float) $option['price'] * $vehicleQty);
                    $code = strtoupper((string) ($route->currencyCode() ?? 'THB'));
                    $symbol = (string) ($route->currencySymbol() ?? '฿');
                    if ($currencyCode === null) {
                        $currencyCode = $code;
                        $currencySymbol = $symbol;
                    } elseif ($currencyCode !== $code) {
                        throw ValidationException::withMessages([
                            'days_data' => 'Please keep all items in the same currency for one custom package.',
                        ]);
                    }

                    $subtotal += $lineSubtotal;
                    $lineTitles[] = $route->title;

                    $items[] = [
                        'type' => 'transfer',
                        'transfer_route_id' => $route->id,
                        'title' => $route->title,
                        'vehicle_type' => $vehicleType,
                        'vehicle_qty' => $vehicleQty,
                        'vehicle_label' => (string) ($option['label'] ?? $vehicleType),
                        'quote' => [
                            'subtotal' => round($lineSubtotal, 2),
                            'tax_amount' => 0.0,
                            'total_price' => round($lineSubtotal, 2),
                        ],
                        'currency_code' => $code,
                        'currency_symbol' => $symbol,
                    ];

                    continue;
                }

                if (empty($rawItem['package_id']) || empty($rawItem['activity_service_mode'])) {
                    throw ValidationException::withMessages([
                        'days_data' => 'Day '.$dayNo.' — incomplete activity selection.',
                    ]);
                }

                $package = TravelPackage::with(['tradingCountry'])->findOrFail($rawItem['package_id']);

                if (! $package->isActivity() || $package->status !== 'published') {
                    throw ValidationException::withMessages([
                        'days_data' => 'One of the selected activities is unavailable.',
                    ]);
                }

                $code = strtoupper((string) ($package->currencyCode() ?? 'THB'));
                $symbol = (string) ($package->currencySymbol() ?? '฿');
                if ($currencyCode === null) {
                    $currencyCode = $code;
                    $currencySymbol = $symbol;
                } elseif ($currencyCode !== $code) {
                    throw ValidationException::withMessages([
                        'days_data' => 'Please keep all items in the same currency for one custom package.',
                    ]);
                }

                if (isset($rawItem['quoted_subtotal']) && is_numeric($rawItem['quoted_subtotal'])) {
                    $lineSubtotal = (float) $rawItem['quoted_subtotal'];
                } else {
                    $quotePayload = [
                        'persons' => $persons,
                        'adults' => $adults,
                        'children' => $children,
                        'infants' => $infants,
                        'activity_booking_type' => 'full',
                        'activity_service_mode' => $rawItem['activity_service_mode'],
                        'activity_route_index' => (int) $rawItem['activity_route_index'],
                        'activity_spots' => json_encode(array_values($rawItem['activity_spots'] ?? [])),
                        'billing_state' => $data['billing_state'] ?? null,
                    ];

                    if (! empty($rawItem['activity_vehicle_id'])) {
                        $quotePayload['activity_vehicle_id'] = (int) $rawItem['activity_vehicle_id'];
                        $quotePayload['activity_vehicle_qty'] = max(1, (int) ($rawItem['activity_vehicle_qty'] ?? 1));
                    }

                    try {
                        $quote = $this->bookingService->quotePackage($package, $quotePayload);
                    } catch (ValidationException $e) {
                        throw ValidationException::withMessages([
                            'days_data' => 'Day '.$dayNo.' — '.$package->title.': '.(collect($e->errors())->flatten()->first() ?: 'Invalid selection.'),
                        ]);
                    }

                    $lineSubtotal = (float) ($quote['subtotal'] ?? 0);
                }

                $subtotal += $lineSubtotal;
                $lineTitles[] = $package->title;

                $items[] = [
                    'type' => 'activity',
                    'package_id' => $package->id,
                    'title' => $package->title,
                    'activity_service_mode' => $rawItem['activity_service_mode'],
                    'activity_route_index' => (int) $rawItem['activity_route_index'],
                    'activity_spots' => array_values($rawItem['activity_spots'] ?? []),
                    'activity_vehicle_id' => $rawItem['activity_vehicle_id'] ?? null,
                    'activity_vehicle_qty' => $rawItem['activity_vehicle_qty'] ?? null,
                    'quote' => [
                        'subtotal' => round($lineSubtotal, 2),
                        'tax_amount' => 0.0,
                        'total_price' => round($lineSubtotal, 2),
                    ],
                    'currency_code' => $code,
                    'currency_symbol' => $symbol,
                ];
            }

            $normalizedDays[] = [
                'day' => $dayNo,
                'city' => isset($dayBlock['city']) ? (string) $dayBlock['city'] : null,
                'transfer_city' => isset($dayBlock['transfer_city']) ? (string) $dayBlock['transfer_city'] : null,
                'items' => $items,
            ];
        }

        if ($normalizedDays === []) {
            throw ValidationException::withMessages([
                'days_data' => 'Add at least one transfer or activity to your custom package.',
            ]);
        }

        $taxCalc = TaxCalculator::calculate(
            Tax::forCustomPackage(),
            $subtotal,
            $data['billing_state'] ?? null
        );
        $packageTaxQuote = QuoteDisplayRounding::apply([
            'subtotal' => (float) ($taxCalc['subtotal'] ?? $subtotal),
            'tax_amount' => (float) ($taxCalc['tax_amount'] ?? 0),
            'tax_breakdown' => $taxCalc['breakdown'] ?? [],
        ]);
        $taxAmount = (float) ($packageTaxQuote['tax_amount'] ?? 0);
        $totalPrice = (float) ($packageTaxQuote['total_price'] ?? ($subtotal + $taxAmount));

        $daysCount = (int) $data['days'];
        $cityNames = collect($data['cities'])
            ->pluck('city')
            ->filter()
            ->unique()
            ->values()
            ->all();
        $titleCities = $cityNames !== [] ? implode(', ', $cityNames) : 'Custom';
        $title = 'Custom Package — '.$titleCities.' ('.$daysCount.' Day'.($daysCount > 1 ? 's' : '').')';

        $passengersLabel = $this->passengersLabel($adults, $children, $infants);
        $currencyCode = $currencyCode ?: 'THB';
        $currencySymbol = $currencySymbol ?: '฿';
        $subtotalRounded = round((float) ($packageTaxQuote['subtotal'] ?? $subtotal), 2);
        $taxRounded = round($taxAmount, 2);
        $totalRounded = round($totalPrice, 2);

        $inquiryData = [
            'title' => $title,
            'contact_name' => $data['contact_name'],
            'contact_email' => $data['contact_email'],
            'contact_phone' => $data['contact_phone'],
            'travel_date' => $data['travel_date'],
            'days' => $daysCount,
            'cities_label' => $titleCities,
            'passengers_label' => $passengersLabel,
            'adults' => $adults,
            'children' => $children,
            'infants' => $infants,
            'notes' => $data['notes'] ?? '',
            'days_data' => $normalizedDays,
            'subtotal' => $subtotalRounded,
            'tax_amount' => $taxRounded,
            'total_price' => $totalRounded,
            'currency_code' => $currencyCode,
            'currency_symbol' => $currencySymbol,
        ];

        return [
            'data' => $data,
            'normalizedDays' => $normalizedDays,
            'inquiryData' => $inquiryData,
            'title' => $title,
            'subtotal' => $subtotalRounded,
            'taxAmount' => $taxRounded,
            'totalPrice' => $totalRounded,
            'currencyCode' => $currencyCode,
            'currencySymbol' => $currencySymbol,
            'passengersLabel' => $passengersLabel,
            'lineTitles' => $lineTitles,
            'adults' => $adults,
            'children' => $children,
            'infants' => $infants,
            'persons' => $persons,
            'daysCount' => $daysCount,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function customPackageRules(): array
    {
        return [
            'travel_date' => 'required|date|after_or_equal:today',
            'days' => 'required|integer|min:1|max:14',
            'adults' => 'required|integer|min:1|max:30',
            'children' => 'nullable|integer|min:0|max:30',
            'infants' => 'nullable|integer|min:0|max:30',
            'contact_name' => 'required|string|max:150',
            'contact_email' => 'required|email|max:150',
            'contact_phone' => ['required', 'string', 'max:30', 'regex:/^[0-9+\-\s()]{7,30}$/'],
            'cities' => 'required|array|min:1',
            'cities.*.city' => 'required|string|max:120',
            'cities.*.transfer_city' => 'nullable|string|max:120',
            'cities.*.nights' => 'required|integer|min:1|max:14',
            'notes' => 'nullable|string|max:2000',
            'days_data' => 'required|array|min:1',
            'days_data.*.day' => 'required|integer|min:1',
            'days_data.*.city' => 'nullable|string|max:120',
            'days_data.*.transfer_city' => 'nullable|string|max:120',
            'days_data.*.items' => 'required|array|min:1',
            'days_data.*.items.*.type' => 'nullable|in:activity,transfer',
            'days_data.*.items.*.package_id' => 'nullable|integer|exists:travel_packages,id',
            'days_data.*.items.*.activity_service_mode' => 'nullable|in:sic,pvt',
            'days_data.*.items.*.activity_route_index' => 'nullable|integer|min:0',
            'days_data.*.items.*.activity_spots' => 'nullable|array',
            'days_data.*.items.*.activity_vehicle_id' => 'nullable|integer',
            'days_data.*.items.*.activity_vehicle_qty' => 'nullable|integer|min:1',
            'days_data.*.items.*.transfer_route_id' => 'nullable|integer|exists:transfer_routes,id',
            'days_data.*.items.*.vehicle_type' => 'nullable|string|max:50',
            'days_data.*.items.*.vehicle_qty' => 'nullable|integer|min:1|max:20',
            'days_data.*.items.*.quoted_subtotal' => 'nullable|numeric|min:0',
            'billing_state' => 'nullable|string|max:100',
            'builder_state' => 'nullable|array',
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    private function restoreSavePayload(): ?array
    {
        $request = request();
        $id = (int) $request->query('save', 0);
        $customer = Auth::guard('customer')->user();
        if ($id < 1 || ! $customer) {
            return null;
        }

        CustomPackageSave::pruneExpired();

        $save = CustomPackageSave::query()
            ->where('customer_id', $customer->id)
            ->whereKey($id)
            ->active()
            ->first();

        if (! $save) {
            return null;
        }

        return [
            'id' => $save->id,
            'title' => $save->title,
            'travel_date' => $save->travel_date->toDateString(),
            'days' => (int) $save->days,
            'adults' => (int) $save->adults,
            'children' => (int) $save->children,
            'infants' => (int) $save->infants,
            'contact_name' => $save->contact_name,
            'contact_email' => $save->contact_email,
            'contact_phone' => $save->contact_phone,
            'cities' => $save->cities,
            'builder_state' => $save->builder_state,
            'expires_at' => $save->expires_at?->toIso8601String(),
            'valid_until' => $save->expires_at?->format('d M Y'),
            'pdf_url' => route('packages.custom.save.pdf', $save),
        ];
    }

    private function getCustomPackagePlaceholderId(): int
    {
        $package = TravelPackage::where('slug', 'custom-package')->first();
        if ($package) {
            return (int) $package->id;
        }

        $tc = TradingCountry::query()->orderBy('id')->first();
        $package = TravelPackage::create([
            'title' => 'Custom Package',
            'slug' => 'custom-package',
            'description' => 'User customized holiday package',
            'price' => 0,
            'discount_price' => 0,
            'duration' => 'Custom',
            'location' => 'Custom',
            'country' => 'Thailand',
            'trading_country_id' => $tc?->id,
            'status' => 'published',
            'type' => 'package',
        ]);

        return (int) $package->id;
    }

    /**
     * @return array<string, mixed>
     */
    private function serializeTransfer(TransferRoute $route): array
    {
        $category = (string) ($route->category ?: 'arrival');
        $categoryLabels = [
            'arrival' => 'Airport Arrival',
            'departure' => 'Airport Departure',
            'intercity' => 'Hotel to Hotel',
        ];

        $pickup = trim((string) ($route->pickup_label ?? ''));
        $dropoff = trim((string) ($route->dropoff_label ?? ''));
        $path = ($pickup !== '' && $dropoff !== '') ? ($pickup.' → '.$dropoff) : null;
        $pickupCity = trim((string) ($route->pickupSpot?->city ?? ''));
        $dropoffCity = trim((string) ($route->dropoffSpot?->city ?? ''));

        $vehicleOptions = TransferVehicle::transportTypeOptions(
            $route->allowed_vehicle_ids,
            $route->vehicle_prices
        );

        $lowest = $route->lowestVehiclePrice();
        $fromPrice = ($lowest !== null && $lowest > 0) ? PriceMarkup::apply((float) $lowest) : null;

        return [
            'id' => (int) $route->id,
            'title' => (string) $route->title,
            'category' => $category,
            'category_label' => $categoryLabels[$category] ?? 'Transfer',
            'pickup_label' => $pickup,
            'dropoff_label' => $dropoff,
            'pickup_city' => $pickupCity,
            'dropoff_city' => $dropoffCity,
            'path' => $path,
            'duration' => $route->durationLabel(),
            'image' => $route->imageUrl(),
            'vehicles' => array_values($vehicleOptions),
            'from_price' => $fromPrice,
            'currency_code' => strtoupper((string) ($route->currencyCode() ?? 'THB')),
            'currency_symbol' => (string) ($route->currencySymbol() ?? '฿'),
        ];
    }

    /**
     * @param  array<int, array{id:int,name:string,capacity:int}>  $vehicles
     * @return array<string, mixed>
     */
    private function serializeActivity(TravelPackage $activity, array $vehicles): array
    {
        $mapRoutes = function (array $routes, string $mode) use ($activity, $vehicles): array {
            $out = [];
            foreach (array_values($routes) as $index => $route) {
                if (! is_array($route)) {
                    continue;
                }
                $spots = [];
                foreach ($route['spots'] ?? [] as $spot) {
                    if (! is_array($spot) || trim((string) ($spot['name'] ?? '')) === '') {
                        continue;
                    }
                    $spots[] = [
                        'name' => (string) $spot['name'],
                        'price' => (float) ($spot['price'] ?? 0),
                        'child_price' => isset($spot['child_price']) ? (float) $spot['child_price'] : null,
                    ];
                }

                $vehicleOptions = [];
                if ($mode === 'pvt') {
                    foreach ($activity->routeActivityVehicles($route) as $entry) {
                        $vid = (int) $entry['vehicle_id'];
                        if ($vid <= 0) {
                            continue;
                        }
                        $vehicleOptions[] = [
                            'vehicle_id' => $vid,
                            'name' => $vehicles[$vid]['name'] ?? ('Vehicle #'.$vid),
                            'price' => (float) $entry['price'],
                            'capacity' => $vehicles[$vid]['capacity'] ?? 0,
                        ];
                    }
                }

                $out[] = [
                    'index' => $index,
                    'title' => (string) ($route['title'] ?? ('Route '.($index + 1))),
                    'from' => (string) ($route['from'] ?? ''),
                    'to' => (string) ($route['to'] ?? ''),
                    'adult_price' => $activity->activityAdultSalePrice($route, $mode),
                    'child_price' => $activity->activityChildSalePrice($route, $mode),
                    'spots' => $spots,
                    'vehicles' => $vehicleOptions,
                ];
            }

            return $out;
        };

        $sicRoutes = $activity->offersSic() ? $mapRoutes($activity->sicRoutes(), 'sic') : [];
        $pvtRoutes = $activity->offersPvt() ? $mapRoutes($activity->pvtRoutes(), 'pvt') : [];
        $fromPrice = null;
        foreach (array_merge($sicRoutes, $pvtRoutes) as $route) {
            $price = (float) ($route['adult_price'] ?? 0);
            if ($price > 0 && ($fromPrice === null || $price < $fromPrice)) {
                $fromPrice = $price;
            }
        }

        return [
            'id' => $activity->id,
            'title' => $activity->title,
            'location' => (string) ($activity->location ?? ''),
            'country' => (string) ($activity->country ?? ''),
            'image' => $activity->featured_image
                ? asset($activity->featured_image)
                : asset('assets/img/home1/package-card-img1.jpg'),
            'offers_sic' => $activity->offersSic(),
            'offers_pvt' => $activity->offersPvt(),
            'sic_routes' => $sicRoutes,
            'pvt_routes' => $pvtRoutes,
            'from_price' => $fromPrice,
            'currency_code' => strtoupper((string) ($activity->currencyCode() ?? 'THB')),
            'currency_symbol' => (string) ($activity->currencySymbol() ?? '฿'),
            'details_url' => route('packages.details', $activity->slug),
        ];
    }

    /**
     * @param  array<int, mixed>  $values
     * @return array<int, string>
     */
    private function uniqueCityNames(array $values): array
    {
        $unique = [];
        foreach ($values as $value) {
            $city = trim((string) $value);
            if ($city === '') {
                continue;
            }
            $key = mb_strtolower($city);
            if (! isset($unique[$key])) {
                $unique[$key] = $city;
            }
        }
        natcasesort($unique);

        return array_values($unique);
    }

    private function passengersLabel(int $adults, int $children, int $infants): string
    {
        $persons = max(1, $adults + $children + $infants);
        $parts = [$adults.' Adult'.($adults !== 1 ? 's' : '')];
        if ($children > 0) {
            $parts[] = $children.' Child'.($children !== 1 ? 'ren' : '');
        }
        if ($infants > 0) {
            $parts[] = $infants.' Infant'.($infants !== 1 ? 's' : '');
        }

        return $persons.' total ('.implode(', ', $parts).')';
    }
}
