<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Destination;
use App\Models\Tax;
use App\Models\TradingCountry;
use App\Models\TransferVehicle;
use App\Models\TravelPackage;
use App\Repositories\Contracts\PackageRepositoryInterface;
use App\Services\TravelPackageFormService;
use Illuminate\Http\Request;

class ActivityController extends Controller
{
    public function __construct(
        protected PackageRepositoryInterface $packageRepo,
        protected TravelPackageFormService $formService
    ) {}

    public function index()
    {
        $activities = TravelPackage::with('tradingCountry')
            ->where('type', 'activity')
            ->orderBy('sort_order')
            ->orderBy('title')
            ->get();

        return view('admin.activities.index', compact('activities'));
    }

    public function create()
    {
        return view('admin.activities.create', $this->formViewData());
    }

    public function store(Request $request)
    {
        $data = $this->formService->validatedPackageData($request, null, 'activity');
        $data['slug'] = $this->formService->makeSlug($data['title'], $data['slug']);

        $activity = $this->packageRepo->create($data);
        $activity->taxes()->sync($request->input('tax_ids', []));

        return redirect()->route('admin.activities.index')
            ->with('success', 'Activity created successfully.');
    }

    public function edit($id)
    {
        $activity = TravelPackage::with('taxes')->where('type', 'activity')->findOrFail($id);

        return view('admin.activities.edit', array_merge($this->formViewData(), compact('activity')));
    }

    public function update(Request $request, $id)
    {
        $activity = TravelPackage::where('type', 'activity')->findOrFail($id);
        $data = $this->formService->validatedPackageData($request, $activity->id, 'activity');
        $data['slug'] = $this->formService->makeSlug($data['title'], $data['slug']);

        $activity = $this->packageRepo->update($id, $data);
        $activity->taxes()->sync($request->input('tax_ids', []));

        return redirect()->route('admin.activities.index')
            ->with('success', 'Activity updated successfully.');
    }

    public function destroy($id)
    {
        $activity = TravelPackage::where('type', 'activity')->findOrFail($id);
        $this->packageRepo->delete($activity->id);

        return redirect()->route('admin.activities.index')
            ->with('success', 'Activity deleted successfully.');
    }

    private function formViewData(): array
    {
        $activityVehicles = TransferVehicle::active()
            ->forActivity()
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get()
            ->map(fn ($v) => [
                'id' => $v->id,
                'name' => $v->name,
                'type_label' => $v->typeLabel(),
                'activity_capacity' => $v->effectiveActivityCapacity(),
                'is_luxury' => (bool) $v->is_luxury,
            ])
            ->values()
            ->all();

        return [
            'destinations' => Destination::where('status', 'published')->orderBy('name')->get(),
            'tradingCountries' => TradingCountry::active()->get(),
            'taxes' => Tax::orderBy('name')->get(),
            'activityVehicles' => $activityVehicles,
            'transferVehiclesUrl' => route('admin.transfer-vehicles.index'),
        ];
    }
}
