<?php

namespace App\Http\Controllers;

use App\Models\Location;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class LocationController extends Controller
{
    public function index()
    {
        $user = auth()->user();

        $query = Location::query()
            ->withCount(['users', 'purchases', 'sells'])
            ->orderBy('name');

        if ($user && ! $user->hasRole('super-admin')) {
            $query->whereHas('users', fn ($userQuery) => $userQuery->where('users.id', $user->id));
        }

        return view('locations.index', [
            'businessSetting' => $this->getBusinessSetting(),
            'locations' => $query->paginate(12),
        ]);
    }

    public function create()
    {
        return view('locations.create', [
            'businessSetting' => $this->getBusinessSetting(),
            'location' => new Location(),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $this->validatedData($request);
        $validated['is_active'] = $request->boolean('is_active', true);

        $location = Location::create($validated);

        if (auth()->check() && ! auth()->user()->hasRole('super-admin')) {
            auth()->user()->locations()->syncWithoutDetaching([$location->id]);

            if (! auth()->user()->default_location_id && $location->is_active) {
                auth()->user()->update(['default_location_id' => $location->id]);
            }
        }

        if ($location->is_active) {
            $this->setActiveLocation($location->id);
        }

        return $this->redirectAfterSave([
            ['permission' => 'edit locations', 'route' => 'locations.edit', 'params' => $location],
            ['permission' => 'view locations', 'route' => 'locations.index'],
            ['permission' => 'create locations', 'route' => 'locations.create'],
        ], 'Location created successfully.');
    }

    public function edit(Location $location)
    {
        $this->authorizeLocationAccess($location);

        return view('locations.edit', [
            'businessSetting' => $this->getBusinessSetting(),
            'location' => $location,
        ]);
    }

    public function update(Request $request, Location $location)
    {
        $this->authorizeLocationAccess($location);

        $validated = $this->validatedData($request, $location);
        $isActive = $request->boolean('is_active');

        if (! $isActive && $location->is_active && Location::query()->where('is_active', true)->count() <= 1) {
            return redirect()
                ->route('locations.edit', $location)
                ->withInput()
                ->withErrors(['is_active' => 'At least one active location must remain in the system.']);
        }

        $validated['is_active'] = $isActive;
        $location->update($validated);

        return $this->redirectAfterSave([
            ['permission' => 'edit locations', 'route' => 'locations.edit', 'params' => $location],
            ['permission' => 'view locations', 'route' => 'locations.index'],
        ], 'Location updated successfully.');
    }

    public function destroy(Location $location)
    {
        $this->authorizeLocationAccess($location);

        if (Location::query()->count() <= 1) {
            return redirect()
                ->route('locations.index')
                ->withErrors(['location' => 'At least one location must remain in the system.']);
        }

        if ($location->users()->exists() || $location->purchases()->exists() || $location->sells()->exists() || $location->expenses()->exists()) {
            return redirect()
                ->route('locations.index')
                ->withErrors(['location' => 'This location is already linked to users or transactions and cannot be deleted.']);
        }

        try {
            $location->delete();
        } catch (QueryException) {
            return redirect()
                ->route('locations.index')
                ->withErrors(['location' => 'This location is already linked to users or transactions and cannot be deleted.']);
        }

        return redirect()
            ->route('locations.index')
            ->with('status', 'Location deleted successfully.');
    }

    public function switch(Request $request)
    {
        $validated = $request->validate([
            'location_id' => ['required', 'string'],
        ]);

        $locationSelection = $validated['location_id'] === \App\Support\LocationManager::ALL_LOCATIONS
            ? $validated['location_id']
            : (int) $validated['location_id'];

        abort_unless($this->setActiveLocation($locationSelection), 403);

        return redirect()
            ->route('dashboard')
            ->with('status', 'Working location scope updated successfully.');
    }

    private function authorizeLocationAccess(Location $location): void
    {
        $user = auth()->user();

        if (! $user || $user->hasRole('super-admin')) {
            return;
        }

        abort_unless(
            $user->locations()->where('locations.id', $location->id)->exists(),
            403
        );
    }

    private function validatedData(Request $request, ?Location $location = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique('locations', 'name')->ignore($location)],
            'code' => ['required', 'string', 'max:50', Rule::unique('locations', 'code')->ignore($location)],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'address' => ['nullable', 'string', 'max:1000'],
            'is_active' => ['nullable', 'boolean'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);
    }
}
