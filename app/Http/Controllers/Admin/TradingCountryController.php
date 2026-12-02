<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\TradingCountry;
use Illuminate\Http\Request;

class TradingCountryController extends Controller
{
    public function index()
    {
        $countries = TradingCountry::orderBy('sort_order')->orderBy('name')->get();

        return view('admin.trading-countries.index', compact('countries'));
    }

    public function create()
    {
        return view('admin.trading-countries.create');
    }

    public function store(Request $request)
    {
        TradingCountry::create($this->validated($request));

        return redirect()->route('admin.trading-countries.index')
            ->with('success', 'Trading country added successfully.');
    }

    public function edit(TradingCountry $trading_country)
    {
        return view('admin.trading-countries.edit', ['country' => $trading_country]);
    }

    public function update(Request $request, TradingCountry $trading_country)
    {
        $trading_country->update($this->validated($request));

        return redirect()->route('admin.trading-countries.index')
            ->with('success', 'Trading country updated successfully.');
    }

    public function destroy(TradingCountry $trading_country)
    {
        if ($trading_country->packages()->exists()) {
            return back()->with('error', 'Cannot delete — packages or activities are linked to this country.');
        }

        $trading_country->delete();

        return back()->with('success', 'Trading country removed.');
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'code' => 'nullable|string|max:10',
            'currency_code' => 'required|string|max:10',
            'currency_symbol' => 'required|string|max:10',
            'sort_order' => 'nullable|integer|min:0',
            'is_active' => 'nullable|boolean',
        ]);

        $data['is_active'] = $request->boolean('is_active', true);
        $data['sort_order'] = intval($data['sort_order'] ?? 0);

        return $data;
    }
}
