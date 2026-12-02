<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Tax;
use App\Models\TradingCountry;
use App\Models\TransferRoute;
use App\Models\TransferSpot;
use App\Models\TransferVehicle;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class TransferRouteController extends Controller
{
    public function index()
    {
        $routes = TransferRoute::with(['pickupSpot', 'dropoffSpot', 'tradingCountry'])
            ->orderBy('sort_order')
            ->orderBy('title')
            ->get();

        return view('admin.transfer.routes.index', compact('routes'));
    }

    public function create()
    {
        return view('admin.transfer.routes.create', $this->formData());
    }

    public function store(Request $request)
    {
        $route = TransferRoute::create($this->validated($request));
        $route->taxes()->sync($request->input('tax_ids', []));

        return redirect()->route('admin.transfer-routes.index')->with('success', 'Transfer route added.');
    }

    public function edit(TransferRoute $transfer_route)
    {
        $transfer_route->load('taxes');

        return view('admin.transfer.routes.edit', array_merge($this->formData(), [
            'route' => $transfer_route,
        ]));
    }

    public function update(Request $request, TransferRoute $transfer_route)
    {
        $transfer_route->update($this->validated($request));
        $transfer_route->taxes()->sync($request->input('tax_ids', []));

        return redirect()->route('admin.transfer-routes.index')->with('success', 'Transfer route updated.');
    }

    public function destroy(TransferRoute $transfer_route)
    {
        $transfer_route->delete();

        return back()->with('success', 'Transfer route removed.');
    }

    private function formData(): array
    {
        return [
            'spots' => TransferSpot::orderBy('sort_order')->orderBy('name')->get(),
            'vehicles' => TransferVehicle::active()->get(),
            'taxes' => Tax::orderBy('name')->get(),
            'tradingCountries' => TradingCountry::active()->get(),
        ];
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'title' => 'required|string|max:255',
            'slug' => 'nullable|string|max:255|unique:transfer_routes,slug,'.optional($request->route('transfer_route'))->id,
            'trading_country_id' => [
                'required',
                Rule::exists('trading_countries', 'id')->where(
                    fn ($query) => $query->where('is_active', true)
                ),
            ],
            'duration' => 'nullable|string|max:100',
            'base_price' => 'nullable|numeric|min:0',
            'admin_commission' => 'nullable|numeric|min:0',
            'discount' => 'nullable|numeric|min:0',
            'category' => 'nullable|string|in:arrival,departure,intercity',
            'image' => 'nullable|string|max:255',
            'gallery' => 'nullable|string',
            'pickup_spot_id' => 'nullable|exists:transfer_spots,id',
            'dropoff_spot_id' => 'nullable|exists:transfer_spots,id',
            'pickup_label' => 'nullable|string|max:255',
            'dropoff_label' => 'nullable|string|max:255',
            'description' => 'nullable|string',
            'sort_order' => 'nullable|integer|min:0',
            'is_active' => 'nullable|boolean',
            'allowed_vehicle_ids' => 'nullable|array',
            'allowed_vehicle_ids.*' => 'integer|exists:transfer_vehicles,id',
            'vehicle_base_price' => 'nullable|array',
            'vehicle_base_price.*' => 'nullable|numeric|min:0',
            'vehicle_admin_commission' => 'nullable|array',
            'vehicle_admin_commission.*' => 'nullable|numeric|min:0',
            'vehicle_discount' => 'nullable|array',
            'vehicle_discount.*' => 'nullable|numeric|min:0',
            'tax_ids' => 'nullable|array',
            'tax_ids.*' => 'exists:taxes,id',
        ]);

        $baseVal = floatval($data['base_price'] ?? 0);
        $commVal = floatval($data['admin_commission'] ?? 0);
        $discVal = floatval($data['discount'] ?? 0);

        $data['price'] = $baseVal + $commVal;
        $data['base_price'] = $baseVal;
        $data['admin_commission'] = $commVal;
        $data['discount'] = $discVal;
        $data['is_active'] = $request->boolean('is_active');
        $data['sort_order'] = (int) ($data['sort_order'] ?? 0);
        $data['gallery_images'] = $this->decodeJsonField($request->input('gallery')) ?? [];
        $data['allowed_vehicle_ids'] = $request->input('allowed_vehicle_ids') ?? [];
        $data['vehicle_prices'] = $this->buildVehiclePrices($request);
        unset($data['gallery']);

        if (empty($data['slug'])) {
            $data['slug'] = Str::slug($data['title']);
        }

        return $data;
    }

    /**
     * Build the per-vehicle price breakdown (base cost + admin commission - discount)
     * from the submitted form fields into the vehicle_prices JSON structure.
     */
    private function buildVehiclePrices(Request $request): array
    {
        $baseInputs = $request->input('vehicle_base_price', []);
        $commissionInputs = $request->input('vehicle_admin_commission', []);
        $discountInputs = $request->input('vehicle_discount', []);

        $vehicleIds = array_unique(array_merge(
            array_keys($baseInputs),
            array_keys($commissionInputs),
            array_keys($discountInputs)
        ));

        $vehiclePrices = [];
        foreach ($vehicleIds as $vehicleId) {
            $base = floatval($baseInputs[$vehicleId] ?? 0);
            $commission = floatval($commissionInputs[$vehicleId] ?? 0);
            $discount = floatval($discountInputs[$vehicleId] ?? 0);

            if ($base <= 0 && $commission <= 0 && $discount <= 0) {
                continue;
            }

            $vehiclePrices[$vehicleId] = [
                'base_price' => $base,
                'admin_commission' => $commission,
                'discount' => $discount,
                'price' => max(0, $base + $commission - $discount),
            ];
        }

        return $vehiclePrices;
    }

    private function decodeJsonField(mixed $value): ?array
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
}
