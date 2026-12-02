<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Models\Tax;
use Illuminate\Http\Request;

class TaxController extends Controller
{
    public function index()
    {
        $taxes = Tax::withCount('packages')->orderBy('name')->get();
        $customPackageTaxIds = Setting::get('custom_package_tax_ids', []);
        if (! is_array($customPackageTaxIds)) {
            $customPackageTaxIds = [];
        }

        return view('admin.taxes.index', compact('taxes', 'customPackageTaxIds'));
    }

    public function updateCustomPackageTaxes(Request $request)
    {
        $data = $request->validate([
            'tax_ids' => 'nullable|array',
            'tax_ids.*' => 'integer|exists:taxes,id',
        ]);

        $ids = array_values(array_unique(array_map('intval', $data['tax_ids'] ?? [])));
        Setting::set('custom_package_tax_ids', $ids);

        return redirect()->route('admin.taxes.index')
            ->with('success', 'Customize package taxes updated. These rates apply to all custom packages.');
    }

    public function create()
    {
        return view('admin.taxes.create');
    }

    public function store(Request $request)
    {
        Tax::create($this->validated($request));

        return redirect()->route('admin.taxes.index')
            ->with('success', 'Tax added successfully.');
    }

    public function edit(Tax $tax)
    {
        $tax->loadCount('packages');

        return view('admin.taxes.edit', compact('tax'));
    }

    public function update(Request $request, Tax $tax)
    {
        $tax->update($this->validated($request));

        return redirect()->route('admin.taxes.index')
            ->with('success', 'Tax updated successfully.');
    }

    public function destroy(Tax $tax)
    {
        $tax->packages()->detach();
        if (method_exists($tax, 'transferRoutes')) {
            $tax->transferRoutes()->detach();
        }

        $ids = Setting::get('custom_package_tax_ids', []);
        if (is_array($ids)) {
            Setting::set(
                'custom_package_tax_ids',
                array_values(array_filter($ids, fn ($id) => (int) $id !== (int) $tax->id))
            );
        }

        $tax->delete();

        return back()->with('success', 'Tax removed.');
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'percentage' => 'required|numeric|min:0|max:100',
            'is_active' => 'nullable|boolean',
        ]);

        $data['is_active'] = $request->boolean('is_active', true);

        return $data;
    }
}
