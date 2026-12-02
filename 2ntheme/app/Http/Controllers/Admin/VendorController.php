<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Vendor;
use App\Models\TransferVehicle;
use App\Models\TravelPackage;
use Illuminate\Http\Request;

class VendorController extends Controller
{
    public function index()
    {
        $vendors = Vendor::withCount(['vehicles', 'packages'])->paginate(10);
        return view('admin.transfer.vendors.index', compact('vendors'));
    }

    public function create()
    {
        $vehicles = TransferVehicle::orderBy('name')->get();
        $packages = TravelPackage::orderBy('title')->get();
        return view('admin.transfer.vendors.create', compact('vehicles', 'packages'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:vendors,email',
            'password' => 'nullable|string|min:6',
            'phone' => 'nullable|string|max:50',
            'whatsapp_number' => 'nullable|string|max:50',
            'line_number' => 'nullable|string|max:50',
            'is_active' => 'nullable',
            'vendor_type' => 'required|in:transfer,package',
            'vehicles' => 'nullable|array',
            'vehicles.*' => 'exists:transfer_vehicles,id',
            'packages' => 'nullable|array',
            'packages.*' => 'exists:travel_packages,id',
        ]);

        $data['is_active'] = $request->has('is_active');
        if (empty($data['password'])) {
            $data['password'] = 'Password@123';
        }
        $data['password'] = bcrypt($data['password']);

        $vendor = Vendor::create($data);

        // Assign vehicles or packages based on type
        TransferVehicle::where('vendor_id', $vendor->id)->update(['vendor_id' => null]);
        TravelPackage::where('vendor_id', $vendor->id)->update(['vendor_id' => null]);

        if ($vendor->vendor_type === 'transfer' && !empty($request->vehicles)) {
            TransferVehicle::whereIn('id', $request->vehicles)->update(['vendor_id' => $vendor->id]);
        } elseif ($vendor->vendor_type === 'package' && !empty($request->packages)) {
            TravelPackage::whereIn('id', $request->packages)->update(['vendor_id' => $vendor->id]);
        }

        return redirect()->route('admin.vendors.index')->with('success', 'Vendor created successfully.');
    }

    public function edit(Vendor $vendor)
    {
        $vehicles = TransferVehicle::orderBy('name')->get();
        $packages = TravelPackage::orderBy('title')->get();
        return view('admin.transfer.vendors.edit', compact('vendor', 'vehicles', 'packages'));
    }

    public function update(Request $request, Vendor $vendor)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:vendors,email,' . $vendor->id,
            'password' => 'nullable|string|min:6',
            'phone' => 'nullable|string|max:50',
            'whatsapp_number' => 'nullable|string|max:50',
            'line_number' => 'nullable|string|max:50',
            'is_active' => 'nullable',
            'vendor_type' => 'required|in:transfer,package',
            'vehicles' => 'nullable|array',
            'vehicles.*' => 'exists:transfer_vehicles,id',
            'packages' => 'nullable|array',
            'packages.*' => 'exists:travel_packages,id',
        ]);

        $data['is_active'] = $request->has('is_active');
        if (!empty($data['password'])) {
            $data['password'] = bcrypt($data['password']);
        } else {
            unset($data['password']);
        }

        $vendor->update($data);

        // Assign vehicles or packages based on type
        TransferVehicle::where('vendor_id', $vendor->id)->update(['vendor_id' => null]);
        TravelPackage::where('vendor_id', $vendor->id)->update(['vendor_id' => null]);

        if ($vendor->vendor_type === 'transfer' && !empty($request->vehicles)) {
            TransferVehicle::whereIn('id', $request->vehicles)->update(['vendor_id' => $vendor->id]);
        } elseif ($vendor->vendor_type === 'package' && !empty($request->packages)) {
            TravelPackage::whereIn('id', $request->packages)->update(['vendor_id' => $vendor->id]);
        }

        return redirect()->route('admin.vendors.index')->with('success', 'Vendor updated successfully.');
    }

    public function destroy(Vendor $vendor)
    {
        // Nullify vehicles and packages
        TransferVehicle::where('vendor_id', $vendor->id)->update(['vendor_id' => null]);
        TravelPackage::where('vendor_id', $vendor->id)->update(['vendor_id' => null]);
        $vendor->delete();

        return redirect()->route('admin.vendors.index')->with('success', 'Vendor deleted successfully.');
    }
}
