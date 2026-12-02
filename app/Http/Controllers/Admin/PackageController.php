<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Destination;
use App\Models\Tax;
use App\Models\TradingCountry;
use App\Models\TravelPackage;
use App\Repositories\Contracts\PackageRepositoryInterface;
use App\Services\TravelPackageFormService;
use Illuminate\Http\Request;

class PackageController extends Controller
{
    public function __construct(
        protected PackageRepositoryInterface $packageRepo,
        protected TravelPackageFormService $formService
    ) {}

    public function index()
    {
        $packages = TravelPackage::with('tradingCountry')
            ->where('type', 'package')
            ->latest()
            ->get();

        return view('admin.packages.index', compact('packages'));
    }

    public function create()
    {
        return view('admin.packages.create', $this->formViewData());
    }

    public function store(Request $request)
    {
        $data = $this->formService->validatedPackageData($request, null, 'package');
        $data['slug'] = $this->formService->makeSlug($data['title'], $data['slug']);

        $package = $this->packageRepo->create($data);
        $package->taxes()->sync($request->input('tax_ids', []));

        return redirect()->route('admin.packages.index')
            ->with('success', 'Travel Package created successfully.');
    }

    public function edit($id)
    {
        $package = TravelPackage::with('taxes')->where('type', 'package')->findOrFail($id);

        return view('admin.packages.edit', array_merge($this->formViewData(), compact('package')));
    }

    public function update(Request $request, $id)
    {
        $package = TravelPackage::where('type', 'package')->findOrFail($id);
        $data = $this->formService->validatedPackageData($request, $package->id, 'package');
        $data['slug'] = $this->formService->makeSlug($data['title'], $data['slug']);

        $package = $this->packageRepo->update($id, $data);
        $package->taxes()->sync($request->input('tax_ids', []));

        return redirect()->route('admin.packages.index')
            ->with('success', 'Travel Package updated successfully.');
    }

    public function destroy($id)
    {
        $package = TravelPackage::where('type', 'package')->findOrFail($id);
        $this->packageRepo->delete($package->id);

        return redirect()->route('admin.packages.index')
            ->with('success', 'Travel Package deleted successfully.');
    }

    private function formViewData(): array
    {
        return [
            'destinations' => Destination::where('status', 'published')->orderBy('name')->get(),
            'tradingCountries' => TradingCountry::active()->get(),
            'taxes' => Tax::orderBy('name')->get(),
        ];
    }
}
