<?php

namespace App\Http\Controllers;

use App\Models\Expense;
use Illuminate\Http\Request;

class ExpenseController extends Controller
{
    public function index(Request $request)
    {
        $selectedLocationIds = $this->getSelectedLocationIds();

        if ($selectedLocationIds->isEmpty()) {
            return $this->missingLocationResponse();
        }

        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
        ]);

        $search = trim((string) ($filters['search'] ?? ''));
        $dateFrom = $filters['date_from'] ?? null;
        $dateTo = $filters['date_to'] ?? null;

        $expenses = Expense::query()
            ->whereIn('location_id', $selectedLocationIds->all())
            ->with(['location', 'user'])
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($expenseQuery) use ($search) {
                    $expenseQuery
                        ->where('title', 'like', "%{$search}%")
                        ->orWhere('content', 'like', "%{$search}%")
                        ->orWhereHas('user', fn ($userQuery) => $userQuery->where('name', 'like', "%{$search}%"));
                });
            })
            ->when($dateFrom, fn ($query) => $query->whereDate('expense_date', '>=', $dateFrom))
            ->when($dateTo, fn ($query) => $query->whereDate('expense_date', '<=', $dateTo))
            ->latest('expense_date')
            ->latest('id')
            ->paginate(12)
            ->withQueryString();

        return view('expenses.index', [
            'businessSetting' => $this->getBusinessSetting(),
            'expenses' => $expenses,
            'search' => $search,
            'dateFrom' => $dateFrom,
            'dateTo' => $dateTo,
            'hasFilters' => $search !== '' || filled($dateFrom) || filled($dateTo),
        ]);
    }

    public function create()
    {
        if (! $this->getActiveLocation()) {
            return $this->missingLocationResponse();
        }

        return view('expenses.create', [
            'businessSetting' => $this->getBusinessSetting(),
            'expense' => new Expense([
                'expense_date' => now()->toDateString(),
            ]),
        ]);
    }

    public function store(Request $request)
    {
        $activeLocation = $this->getActiveLocation();

        if (! $activeLocation) {
            return $this->missingLocationResponse();
        }

        $validated = $this->validatedData($request);
        $validated['location_id'] = $activeLocation->id;
        $validated['user_id'] = auth()->id();

        $expense = Expense::create($validated);

        return $this->redirectAfterSave([
            ['permission' => 'view expenses', 'route' => 'expenses.show', 'params' => $expense],
            ['permission' => 'edit expenses', 'route' => 'expenses.edit', 'params' => $expense],
            ['permission' => 'create expenses', 'route' => 'expenses.create'],
        ], 'Expense note created successfully.');
    }

    public function show(Expense $expense)
    {
        $this->abortIfRecordNotInActiveLocation($expense->location_id);

        $expense->load(['location', 'user']);

        return view('expenses.show', [
            'businessSetting' => $this->getBusinessSetting(),
            'expense' => $expense,
        ]);
    }

    public function edit(Expense $expense)
    {
        if (! $this->getActiveLocation()) {
            return $this->missingLocationResponse();
        }

        $this->abortIfRecordNotInActiveLocation($expense->location_id);

        $expense->load(['location', 'user']);

        return view('expenses.edit', [
            'businessSetting' => $this->getBusinessSetting(),
            'expense' => $expense,
        ]);
    }

    public function update(Request $request, Expense $expense)
    {
        $activeLocation = $this->getActiveLocation();

        if (! $activeLocation) {
            return $this->missingLocationResponse();
        }

        $this->abortIfRecordNotInActiveLocation($expense->location_id);

        $validated = $this->validatedData($request);
        $validated['location_id'] = $activeLocation->id;

        $expense->update($validated);

        return $this->redirectAfterSave([
            ['permission' => 'view expenses', 'route' => 'expenses.show', 'params' => $expense],
            ['permission' => 'edit expenses', 'route' => 'expenses.edit', 'params' => $expense],
        ], 'Expense note updated successfully.');
    }

    public function destroy(Expense $expense)
    {
        $this->abortIfRecordNotInActiveLocation($expense->location_id);

        $expense->delete();

        return redirect()
            ->route('expenses.index')
            ->with('status', 'Expense note deleted successfully.');
    }

    private function validatedData(Request $request): array
    {
        return $request->validate([
            'expense_date' => ['required', 'date'],
            'title' => ['required', 'string', 'max:255'],
            'content' => ['required', 'string', 'max:20000'],
        ]);
    }
}
