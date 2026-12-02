<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\TransferVehicle;
use Illuminate\Http\Request;

class TransferVehicleController extends Controller
{
    public function index()
    {
        $vehicles = TransferVehicle::orderBy('sort_order')->orderBy('capacity')->get();
        return view('admin.transfer.vehicles.index', compact('vehicles'));
    }

    public function create()
    {
        return view('admin.transfer.vehicles.create', ['types' => TransferVehicle::typesForForm()]);
    }

    public function store(Request $request)
    {
        TransferVehicle::create($this->validated($request));
        return redirect()->route('admin.transfer-vehicles.index')->with('success', 'Vehicle added.');
    }

    public function edit(TransferVehicle $transfer_vehicle)
    {
        return view('admin.transfer.vehicles.edit', [
            'vehicle' => $transfer_vehicle,
            'types' => TransferVehicle::typesForForm($transfer_vehicle->vehicle_type),
        ]);
    }

    public function update(Request $request, TransferVehicle $transfer_vehicle)
    {
        $transfer_vehicle->update($this->validated($request));
        return redirect()->route('admin.transfer-vehicles.index')->with('success', 'Vehicle updated.');
    }

    public function destroy(TransferVehicle $transfer_vehicle)
    {
        $transfer_vehicle->delete();
        return back()->with('success', 'Vehicle removed.');
    }

    public function updateSortOrder(Request $request, TransferVehicle $transfer_vehicle)
    {
        $data = $request->validate([
            'sort_order' => 'required|integer|min:0',
        ]);

        $transfer_vehicle->update(['sort_order' => $data['sort_order']]);

        return back()->with('success', 'Sort order updated for ' . $transfer_vehicle->name . '.');
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'vehicle_type' => 'required|in:' . implode(',', TransferVehicle::validTypeSlugs()),
            'capacity' => 'required|integer|min:1|max:99',
            'luggage_capacity' => 'nullable|integer|min:0|max:99',
            'price' => 'nullable|numeric|min:0',
            'description' => 'nullable|string',
            'image' => 'nullable|string|max:255',
            'sort_order' => 'nullable|integer|min:0',
            'is_active' => 'nullable|boolean',
            'available_for_activity' => 'nullable|boolean',
            'activity_capacity' => 'nullable|required_if:available_for_activity,1|integer|min:1|max:99',
            'is_luxury' => 'nullable|boolean',
            'cancel_policy_1' => 'nullable|string|max:255',
            'cancel_policy_2' => 'nullable|string|max:255',
        ]);
        $data['is_active'] = $request->boolean('is_active');
        $data['available_for_activity'] = $request->boolean('available_for_activity');
        $data['is_luxury'] = $request->boolean('is_luxury');
        $data['activity_capacity'] = $data['available_for_activity']
            ? (int) $data['activity_capacity']
            : null;
        $data['sort_order'] = (int) ($data['sort_order'] ?? 0);
        $data['price'] = (float) ($data['price'] ?? 0);
        return $data;
    }
}
