<?php

namespace App\Services;

use App\Models\TradingCountry;
use App\Models\TravelPackage;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class TravelPackageFormService
{
    public function validatedPackageData(Request $request, ?int $packageId = null, string $type = 'package'): array
    {
        $slugRule = 'nullable|string|max:255|unique:travel_packages,slug';
        if ($packageId) {
            $slugRule .= ','.$packageId;
        }

        $rules = [
            'title' => 'required|string|max:255',
            'slug' => $slugRule,
            'overview' => 'nullable|string',
            'package_details' => 'nullable|string',
            'policies' => 'nullable|string',
            'package_options' => 'nullable|string',
            'package_rates' => 'nullable|string',
            'duration' => 'required|string|max:255',
            'location' => 'required|string|max:255',
            'trading_country_id' => 'required|exists:trading_countries,id',
            'featured_image' => 'nullable|string',
            'itinerary' => 'nullable|string',
            'inclusions' => 'nullable|string',
            'exclusions' => 'nullable|string',
            'gallery' => 'nullable|string',
            'seo_title' => 'nullable|string|max:255',
            'seo_description' => 'nullable|string',
            'seo_keywords' => 'nullable|string',
            'card_boxes' => 'nullable|string',
            'inquiry_only' => 'nullable|boolean',
            'status' => 'required|in:published,draft',
            'featured' => 'nullable|boolean',
            'person_pricing' => 'nullable',
            'tax_ids' => 'nullable|array',
            'tax_ids.*' => 'exists:taxes,id',
        ];

        if ($type === 'package') {
            $rules['base_price'] = 'required|numeric|min:0';
            $rules['admin_commission'] = 'nullable|numeric|min:0';
            $rules['discount'] = 'nullable|numeric|min:0';
        } else {
            $rules['offer_sic'] = 'nullable|boolean';
            $rules['offer_pvt'] = 'nullable|boolean';
            $rules['activity_mode'] = 'nullable|in:sic,pvt,both';
            $rules['base_price'] = 'nullable|numeric|min:0';
            $rules['adult_base_price'] = 'nullable|numeric|min:0';
            $rules['children_base_price'] = 'nullable|numeric|min:0';
            $rules['admin_commission'] = 'nullable|numeric|min:0';
            $rules['discount'] = 'nullable|numeric|min:0';
            $rules['sic_routes'] = 'nullable|string';
            $rules['pvt_routes'] = 'nullable|string';
            $rules['offers_ticket_only'] = 'nullable|boolean';
            $rules['ticket_price'] = 'nullable|numeric|min:0';
            $rules['ticket_apply_tax'] = 'nullable|boolean';
            $rules['weekday_off'] = 'nullable|array';
            $rules['weekday_off.*'] = 'integer|between:0,6';
            $rules['time_slots'] = 'nullable|array';
            $rules['time_slots.*'] = 'nullable|date_format:H:i';
            $rules['sort_order'] = 'nullable|integer|min:0';
        }

        if (in_array($type, ['package', 'activity'], true)) {
            $rules['package_info_sections'] = 'nullable|array';
            foreach (array_keys(TravelPackage::packageInfoSectionDefinitions()) as $sectionKey) {
                $rules['package_info_sections.'.$sectionKey] = 'nullable|string';
            }
        }

        $validated = $request->validate($rules);

        $tradingCountry = TradingCountry::findOrFail($validated['trading_country_id']);

        $itinerary = $this->decodeJsonField($request->input('itinerary'));
        if ($itinerary === null && $request->filled('itinerary')) {
            throw ValidationException::withMessages([
                'itinerary' => 'Itinerary data is invalid.',
            ]);
        }

        $sicRoutes = null;
        $pvtRoutes = null;
        if ($type === 'activity') {
            $sicRoutes = $this->decodeJsonField($request->input('sic_routes'));
            $pvtRoutes = $this->decodeJsonField($request->input('pvt_routes'));

            $offerSic = $request->boolean('offer_sic');
            $offerPvt = $request->boolean('offer_pvt');

            if (! $offerSic && ! $offerPvt) {
                throw ValidationException::withMessages([
                    'offer_sic' => 'Enable at least one service: SIC or PVT.',
                ]);
            }

            $mode = $offerSic && $offerPvt ? 'both' : ($offerPvt ? 'pvt' : 'sic');
            $validated['activity_mode'] = $mode;

            if ($offerSic) {
                $validated['base_price'] = $validated['base_price'] ?? 0;
                $validated['admin_commission'] = $validated['admin_commission'] ?? 0;
            }

            if ($offerPvt && empty($pvtRoutes)) {
                throw ValidationException::withMessages([
                    'pvt_routes' => 'Add at least one PVT route when PVT is enabled.',
                ]);
            }

            if ($request->boolean('offers_ticket_only')) {
                $ticketPrice = $request->input('ticket_price');
                if ($ticketPrice === null || $ticketPrice === '' || (float) $ticketPrice <= 0) {
                    throw ValidationException::withMessages([
                        'ticket_price' => 'Ticket price is required when ticket-only booking is enabled.',
                    ]);
                }
            }
        }

        $baseVal = floatval($validated['adult_base_price'] ?? $validated['base_price'] ?? 0);
        $adultBaseVal = floatval($validated['adult_base_price'] ?? $baseVal);
        $childBaseVal = floatval($validated['children_base_price'] ?? 0);
        $commVal = floatval($validated['admin_commission'] ?? 0);
        $discVal = floatval($validated['discount'] ?? 0);
        $listPrice = ($adultBaseVal + $commVal) - $discVal;
        $listCompare = $adultBaseVal + $commVal;

        $sicRouteMinPrice = function () use ($sicRoutes) {
            if (empty($sicRoutes)) {
                return null;
            }
            $prices = collect($sicRoutes)->map(function ($route) {
                $adultBase = floatval($route['adult_base_price'] ?? $route['base_price'] ?? 0);
                $commission = floatval($route['admin_commission'] ?? 0);
                $discount = floatval($route['discount'] ?? 0);
                $sale = ($adultBase + $commission) - $discount;

                return $sale > 0 ? $sale : null;
            })->filter();

            return $prices->isEmpty() ? null : (float) $prices->min();
        };

        if ($type === 'activity' && ($validated['activity_mode'] ?? '') === 'sic' && ! empty($sicRoutes)) {
            $sicMin = $sicRouteMinPrice();
            if ($sicMin !== null && $listPrice <= 0) {
                $listPrice = $sicMin;
                $listCompare = $sicMin;
            }
        } elseif ($type === 'activity' && ($validated['activity_mode'] ?? '') === 'pvt' && ! empty($pvtRoutes)) {
            $routePrices = collect($pvtRoutes)->map(function ($route) {
                $adultBase = floatval($route['adult_base_price'] ?? $route['base_price'] ?? 0);
                $commission = floatval($route['admin_commission'] ?? 0);
                $discount = floatval($route['discount'] ?? 0);

                return ($adultBase + $commission) - $discount;
            });
            $listPrice = $routePrices->min() ?: 0;
            $listCompare = $listPrice;
            $baseVal = $listPrice;
            $commVal = 0;
            $discVal = 0;
        } elseif ($type === 'activity' && ($validated['activity_mode'] ?? '') === 'both' && ! empty($pvtRoutes)) {
            $sicSale = ($baseVal + $commVal) - $discVal;
            if ($sicSale <= 0) {
                $sicMin = $sicRouteMinPrice();
                $sicSale = $sicMin ?? 0;
            }
            $pvtPrices = collect($pvtRoutes)->map(function ($route) {
                $adultBase = floatval($route['adult_base_price'] ?? $route['base_price'] ?? 0);
                $commission = floatval($route['admin_commission'] ?? 0);
                $discount = floatval($route['discount'] ?? 0);
                $routePrice = ($adultBase + $commission) - $discount;

                return $routePrice > 0 ? $routePrice : null;
            })->filter();
            $pvtMin = $pvtPrices->isEmpty() ? $sicSale : (float) $pvtPrices->min();
            $listPrice = min($sicSale, $pvtMin);
            $listCompare = $listPrice;
        }

        $data = [
            'title' => $validated['title'],
            'slug' => $validated['slug'] ?? null,
            'short_description' => null,
            'description' => $validated['overview'] ?? null,
            'package_details' => $validated['package_details'] ?? null,
            'package_options' => $this->normalizePackageOptions($request->input('package_options')),
            'package_rates' => $this->normalizePackageRates($request->input('package_rates')),
            'policies' => $validated['policies'] ?? null,
            'package_info_sections' => in_array($type, ['package', 'activity'], true)
                ? $this->normalizePackageInfoSections($request->input('package_info_sections'))
                : null,
            'price' => $listCompare,
            'discount_price' => $listPrice,
            'base_price' => $baseVal,
            'adult_base_price' => $adultBaseVal > 0 ? $adultBaseVal : null,
            'children_base_price' => $childBaseVal > 0 ? $childBaseVal : null,
            'admin_commission' => $commVal,
            'discount' => $discVal,
            'person_pricing' => $this->decodeJsonField($request->input('person_pricing')) ?? [],
            'duration' => $validated['duration'],
            'location' => $validated['location'],
            'country' => $tradingCountry->name,
            'trading_country_id' => $tradingCountry->id,
            'featured_image' => $validated['featured_image'] ?? null,
            'gallery_images' => $this->decodeJsonField($request->input('gallery')) ?? [],
            'included_services' => $this->decodeJsonField($request->input('inclusions')) ?? [],
            'excluded_services' => $this->decodeJsonField($request->input('exclusions')) ?? [],
            'itinerary' => $itinerary ?? [],
            'map_embed' => null,
            'seo_title' => $validated['seo_title'] ?? null,
            'seo_description' => $validated['seo_description'] ?? null,
            'seo_keywords' => $validated['seo_keywords'] ?? null,
            'card_boxes' => $this->normalizeCardBoxes($request->input('card_boxes')),
            'inquiry_only' => $request->boolean('inquiry_only'),
            'status' => $validated['status'],
            'featured' => $request->has('featured'),
            'type' => $type,
            'activity_mode' => $type === 'activity' ? $validated['activity_mode'] : null,
            'offers_ticket_only' => $type === 'activity' ? $request->boolean('offers_ticket_only') : false,
            'ticket_price' => $type === 'activity' && $request->boolean('offers_ticket_only')
                ? (float) ($validated['ticket_price'] ?? 0)
                : null,
            'ticket_apply_tax' => $type === 'activity' && $request->boolean('offers_ticket_only')
                ? $request->boolean('ticket_apply_tax')
                : true,
            'sic_routes' => $sicRoutes,
            'pvt_routes' => $pvtRoutes,
            'weekday_off' => $type === 'activity'
                ? array_map('intval', $request->input('weekday_off', []))
                : null,
            'time_slots' => $type === 'activity'
                ? $this->normalizeTimeSlots($request->input('time_slots', []))
                : null,
        ];

        if ($type === 'activity') {
            $data['sort_order'] = (int) ($validated['sort_order'] ?? 0);
        }

        return $data;
    }

    public function decodeJsonField(mixed $value): ?array
    {
        if ($value === null || $value === '') {
            return null;
        }
        if (is_array($value)) {
            return $value;
        }
        if (! is_string($value)) {
            return null;
        }
        $decoded = json_decode($value, true);

        return json_last_error() === JSON_ERROR_NONE && is_array($decoded) ? $decoded : null;
    }

    /**
     * @return array{hotels: array<int, array>, transfers: array<int, array>, sightseeing: array<int, array>, meals: array<int, array>}
     */
    private function normalizePackageOptions(mixed $raw): array
    {
        $decoded = $this->decodeJsonField($raw) ?? [];

        $hotels = [];
        foreach (($decoded['hotels'] ?? []) as $row) {
            if (! is_array($row)) {
                continue;
            }
            $hotelName = trim((string) ($row['hotel_name'] ?? ''));
            $location = trim((string) ($row['location'] ?? ''));
            if ($hotelName === '' && $location === '') {
                continue;
            }
            $hotels[] = [
                'location' => $location,
                'hotel_name' => $hotelName,
                'room_category' => trim((string) ($row['room_category'] ?? '')),
                'meal_plan' => trim((string) ($row['meal_plan'] ?? '')),
            ];
        }

        $simpleList = function (array $rows): array {
            $out = [];
            foreach ($rows as $row) {
                if (! is_array($row)) {
                    continue;
                }
                $title = trim((string) ($row['title'] ?? ''));
                if ($title === '') {
                    continue;
                }
                $out[] = [
                    'title' => $title,
                    'description' => trim((string) ($row['description'] ?? '')),
                ];
            }

            return $out;
        };

        return [
            'hotels' => $hotels,
            'transfers' => $simpleList($decoded['transfers'] ?? []),
            'sightseeing' => $simpleList($decoded['sightseeing'] ?? []),
            'meals' => $simpleList($decoded['meals'] ?? []),
        ];
    }

    private function normalizePackageRates(mixed $raw): array
    {
        $decoded = $this->decodeJsonField($raw) ?? [];
        $out = [];
        foreach ($decoded as $row) {
            if (! is_array($row)) {
                continue;
            }
            $paxType = trim((string) ($row['pax_type'] ?? ''));
            if ($paxType === '') {
                continue;
            }
            $out[] = [
                'pax_type' => $paxType,
                'rate' => trim((string) ($row['rate'] ?? '')),
            ];
        }

        return $out;
    }

    /**
     * @return array<string, string>
     */
    private function normalizePackageInfoSections(mixed $raw): array
    {
        $raw = is_array($raw) ? $raw : [];
        $out = [];

        foreach (TravelPackage::packageInfoSectionDefinitions() as $key => $label) {
            $content = trim((string) ($raw[$key] ?? ''));
            $plain = trim(html_entity_decode(strip_tags($content), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
            if ($plain !== '') {
                $out[$key] = $content;
            }
        }

        return $out;
    }

    private function normalizeCardBoxes(mixed $raw): array
    {
        $decoded = $this->decodeJsonField($raw) ?? [];
        $out = [];

        foreach ($decoded as $row) {
            if (! is_array($row)) {
                continue;
            }
            $title = trim((string) ($row['title'] ?? ''));
            $items = $row['items'] ?? [];
            if (is_string($items)) {
                $items = preg_split('/[,|\n]+/', $items) ?: [];
            }
            $items = array_values(array_filter(array_map(
                fn ($item) => trim((string) $item),
                is_array($items) ? $items : []
            ), fn ($item) => $item !== ''));

            if ($title === '' || empty($items)) {
                continue;
            }

            $out[] = [
                'title' => $title,
                'items' => array_slice($items, 0, 6),
            ];

            if (count($out) >= 2) {
                break;
            }
        }

        return $out;
    }

    public function makeSlug(string $title, ?string $slug = null): string
    {
        return $slug ?: Str::slug($title);
    }

    /**
     * Clean, de-duplicate and sort a list of "HH:MM" time slots.
     */
    private function normalizeTimeSlots(mixed $slots): array
    {
        if (! is_array($slots)) {
            return [];
        }

        $slots = array_filter(array_map('trim', $slots), function ($slot) {
            return $slot !== '' && preg_match('/^\d{2}:\d{2}$/', $slot);
        });

        $slots = array_values(array_unique($slots));
        sort($slots);

        return $slots;
    }
}
