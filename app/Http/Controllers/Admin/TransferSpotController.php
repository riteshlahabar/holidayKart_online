<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\TransferSpot;
use Illuminate\Http\Request;

class TransferSpotController extends Controller
{
    public function index()
    {
        $spots = TransferSpot::orderBy('sort_order')->orderBy('name')->get();

        return view('admin.transfer.spots.index', compact('spots'));
    }

    public function create()
    {
        return view('admin.transfer.spots.create', ['types' => TransferSpot::types()]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        TransferSpot::create($data);

        return redirect()->route('admin.transfer-spots.index')->with('success', 'Transfer spot added.');
    }

    public function edit(TransferSpot $transfer_spot)
    {
        return view('admin.transfer.spots.edit', [
            'spot' => $transfer_spot,
            'types' => TransferSpot::types(),
        ]);
    }

    public function update(Request $request, TransferSpot $transfer_spot)
    {
        $transfer_spot->update($this->validated($request));

        return redirect()->route('admin.transfer-spots.index')->with('success', 'Transfer spot updated.');
    }

    public function destroy(TransferSpot $transfer_spot)
    {
        $transfer_spot->delete();

        return back()->with('success', 'Transfer spot removed.');
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'type' => 'required|in:airport,hotel,landmark,other',
            'city' => 'nullable|string|max:255',
            'address' => 'nullable|string|max:500',
            'sort_order' => 'nullable|integer|min:0',
            'is_active' => 'nullable|boolean',
        ]);
        $data['is_active'] = $request->boolean('is_active');
        $data['sort_order'] = (int) ($data['sort_order'] ?? 0);

        return $data;
    }
}
