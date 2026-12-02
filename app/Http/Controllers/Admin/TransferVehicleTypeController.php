<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\TransferVehicle;
use App\Models\TransferVehicleType;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class TransferVehicleTypeController extends Controller
{
    public function index()
    {
        $types = TransferVehicleType::orderBy('sort_order')->orderBy('label')->get();

        return view('admin.transfer.vehicle-types.index', compact('types'));
    }

    public function create()
    {
        return view('admin.transfer.vehicle-types.create');
    }

    public function store(Request $request)
    {
        TransferVehicleType::create($this->validated($request));

        return redirect()->route('admin.transfer-vehicle-types.index')->with('success', 'Vehicle type added.');
    }

    public function edit(TransferVehicleType $transfer_vehicle_type)
    {
        return view('admin.transfer.vehicle-types.edit', ['type' => $transfer_vehicle_type]);
    }

    public function update(Request $request, TransferVehicleType $transfer_vehicle_type)
    {
        $oldSlug = $transfer_vehicle_type->slug;
        $data = $this->validated($request, $transfer_vehicle_type);
        $transfer_vehicle_type->update($data);

        if ($oldSlug !== $transfer_vehicle_type->slug) {
            TransferVehicle::where('vehicle_type', $oldSlug)->update(['vehicle_type' => $transfer_vehicle_type->slug]);
        }

        return redirect()->route('admin.transfer-vehicle-types.index')->with('success', 'Vehicle type updated.');
    }

    public function destroy(TransferVehicleType $transfer_vehicle_type)
    {
        if ($transfer_vehicle_type->vehiclesCount() > 0) {
            return back()->with('error', 'Cannot delete: vehicles are using this type. Deactivate it or reassign those vehicles first.');
        }

        $transfer_vehicle_type->delete();

        return back()->with('success', 'Vehicle type removed.');
    }

    private function validated(Request $request, ?TransferVehicleType $existing = null): array
    {
        $slugRule = ['required', 'string', 'max:64', 'regex:/^[a-z0-9_]+$/'];
        if ($existing) {
            $slugRule[] = Rule::unique('transfer_vehicle_types', 'slug')->ignore($existing->id);
        } else {
            $slugRule[] = Rule::unique('transfer_vehicle_types', 'slug');
        }

        $data = $request->validate([
            'label' => 'required|string|max:120',
            'slug' => $slugRule,
            'sort_order' => 'nullable|integer|min:0',
            'is_active' => 'nullable|boolean',
        ]);

        $data['slug'] = strtolower($data['slug']);
        $data['is_active'] = $request->boolean('is_active');
        $data['sort_order'] = (int) ($data['sort_order'] ?? 0);

        return $data;
    }
}
