<?php

namespace App\Http\Controllers;

use App\Models\Brand;
use App\Models\Vehicle;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class VehicleController extends Controller
{
    public function index(Request $request)
    {
        $activeLocation = $this->getActiveLocation();
        $selectedLocationIds = $this->getSelectedLocationIds();

        if ($selectedLocationIds->isEmpty()) {
            return $this->missingLocationResponse();
        }

        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'brand_id' => ['nullable', 'integer', 'exists:brands,id'],
        ]);

        $search = trim((string) ($filters['search'] ?? ''));
        $brandId = (int) ($filters['brand_id'] ?? 0);
        $vehicleQuery = Vehicle::query()
            ->with(['brand'])
            ->withCount([
                'purchases as purchases_count' => fn ($purchaseQuery) => $purchaseQuery->whereIn('location_id', $selectedLocationIds->all()),
                'sells as sells_count' => fn ($sellQuery) => $sellQuery->whereIn('location_id', $selectedLocationIds->all()),
            ]);

        return view('vehicles.index', [
            'businessSetting' => $this->getBusinessSetting(),
            'activeLocation' => $activeLocation,
            'vehicles' => $vehicleQuery
                ->when($search !== '', function ($query) use ($search) {
                    $query->where(function ($vehicleQuery) use ($search) {
                        $vehicleQuery
                            ->where('name', 'like', "%{$search}%")
                            ->orWhere('code', 'like', "%{$search}%")
                            ->orWhere('model', 'like', "%{$search}%")
                            ->orWhere('registration_number', 'like', "%{$search}%")
                            ->orWhere('engine_number', 'like', "%{$search}%")
                            ->orWhere('chassis_number', 'like', "%{$search}%")
                            ->orWhere('color', 'like', "%{$search}%")
                            ->orWhereHas('brand', fn ($brandQuery) => $brandQuery->where('name', 'like', "%{$search}%"));
                    });
                })
                ->when($brandId > 0, fn ($query) => $query->where('brand_id', $brandId))
                ->latest()
                ->paginate(12)
                ->withQueryString(),
            'search' => $search,
            'selectedBrandId' => $brandId ?: null,
            'hasFilters' => $search !== '' || $brandId > 0,
            'brands' => Brand::query()->orderBy('name')->get(),
        ]);
    }

    public function create()
    {
        return view('vehicles.create', $this->formViewData([
            'vehicle' => new Vehicle(),
        ]));
    }

    public function store(Request $request)
    {
        $vehicle = Vehicle::create($this->validatedData($request));

        return $this->redirectAfterSave([
            ['permission' => 'view vehicles', 'route' => 'vehicles.show', 'params' => $vehicle],
            ['permission' => 'edit vehicles', 'route' => 'vehicles.edit', 'params' => $vehicle],
            ['permission' => 'create vehicles', 'route' => 'vehicles.create'],
        ], 'Vehicle created successfully.');
    }

    public function quickStore(Request $request): JsonResponse
    {
        $vehicle = Vehicle::create($this->validatedData($request));
        $vehicle->load(['brand']);

        return response()->json([
            'message' => 'Vehicle created successfully.',
            'vehicle' => $this->vehiclePayload($vehicle),
        ], 201);
    }

    public function show(Vehicle $vehicle)
    {
        $activeLocation = $this->getActiveLocation();
        $selectedLocationIds = $this->getSelectedLocationIds();

        if ($selectedLocationIds->isEmpty()) {
            return $this->missingLocationResponse();
        }

        $vehicle->load([
            'brand',
            'purchases' => function ($query) use ($selectedLocationIds) {
                $query
                    ->with(['vehicle', 'location'])
                    ->whereIn('location_id', $selectedLocationIds->all())
                    ->latest('purchasing_date')
                    ->latest('id');
            },
            'sells' => function ($query) use ($selectedLocationIds) {
                $query
                    ->with(['vehicle', 'location'])
                    ->whereIn('location_id', $selectedLocationIds->all())
                    ->latest('selling_date')
                    ->latest('id');
            },
        ]);

        return view('vehicles.show', [
            'businessSetting' => $this->getBusinessSetting(),
            'activeLocation' => $activeLocation,
            'vehicle' => $vehicle,
        ]);
    }

    public function edit(Vehicle $vehicle)
    {
        $vehicle->load(['brand']);

        return view('vehicles.edit', $this->formViewData([
            'vehicle' => $vehicle,
        ]));
    }

    public function update(Request $request, Vehicle $vehicle)
    {
        $vehicle->update($this->validatedData($request));

        return $this->redirectAfterSave([
            ['permission' => 'view vehicles', 'route' => 'vehicles.show', 'params' => $vehicle],
            ['permission' => 'edit vehicles', 'route' => 'vehicles.edit', 'params' => $vehicle],
        ], 'Vehicle updated successfully.');
    }

    public function destroy(Vehicle $vehicle)
    {
        $vehicle->delete();

        return redirect()
            ->route('vehicles.index')
            ->with('status', 'Vehicle deleted successfully.');
    }

    private function formViewData(array $overrides = []): array
    {
        return array_merge([
            'businessSetting' => $this->getBusinessSetting(),
            'brands' => Brand::query()->orderBy('name')->get(),
        ], $overrides);
    }

    private function validatedData(Request $request): array
    {
        return $request->validate([
            'brand_id' => ['required', 'exists:brands,id'],
            'name' => ['required', 'string', 'max:255'],
            'code' => ['nullable', 'string', 'max:100'],
            'model' => ['nullable', 'string', 'max:255'],
            'registration_number' => ['nullable', 'string', 'max:255'],
            'engine_number' => ['nullable', 'string', 'max:255'],
            'chassis_number' => ['nullable', 'string', 'max:255'],
            'color' => ['nullable', 'string', 'max:100'],
            'year' => ['nullable', 'integer', 'between:1900,2100'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);
    }

    private function vehiclePayload(Vehicle $vehicle): array
    {
        $brandName = $vehicle->brand?->name ?: 'No brand';

        return [
            'id' => (int) $vehicle->id,
            'label' => $vehicle->display_name . ' | ' . $brandName,
            'search' => strtolower(implode(' ', array_filter([
                $vehicle->name,
                $vehicle->code,
                $vehicle->model,
                $vehicle->registration_number,
                $vehicle->engine_number,
                $vehicle->chassis_number,
                $vehicle->color,
                $brandName,
            ]))),
            'brand_name' => $brandName,
            'registration_number' => $vehicle->registration_number ?: 'Not added',
            'engine_number' => $vehicle->engine_number ?: 'Not added',
        ];
    }
}
