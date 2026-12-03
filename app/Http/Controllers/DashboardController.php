<?php

namespace App\Http\Controllers;

use App\Models\Brand;
use App\Models\Purchase;
use App\Models\Sell;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class DashboardController extends Controller
{
    private const DAILY_WINDOW_DAYS = 14;
    private const WEEKLY_WINDOW_WEEKS = 8;
    private const TRENDING_WINDOW_DAYS = 30;

    public function index()
    {
        $activeLocation = $this->getActiveLocation();
        $selectedLocationIds = $this->getSelectedLocationIds();

        if ($selectedLocationIds->isEmpty()) {
            return $this->missingLocationResponse();
        }

        $businessSetting = $this->getBusinessSetting();

        $trackedFields = [
            $businessSetting->business_name,
            $businessSetting->email,
            $businessSetting->phone,
            $businessSetting->address,
            $businessSetting->website,
            $businessSetting->currency_code,
            $businessSetting->timezone,
            $businessSetting->invoice_footer,
            $businessSetting->logo_path,
        ];

        $completedFields = collect($trackedFields)
            ->filter(fn ($value) => filled($value))
            ->count();

        $profileCompletion = (int) round(($completedFields / count($trackedFields)) * 100);
        $dailySalesChart = $this->buildDailySalesChart($selectedLocationIds->all());
        $weeklySalesChart = $this->buildWeeklySalesChart($selectedLocationIds->all());
        $trendingItemsChart = $this->buildTrendingItemsChart($selectedLocationIds->all());

        return view('dashboard', [
            'businessSetting' => $businessSetting,
            'activeLocation' => $activeLocation,
            'locationScopeLabel' => $this->getLocationScopeLabel(),
            'staffCount' => User::query()
                ->where(function ($query) use ($selectedLocationIds) {
                    $query
                        ->whereHas('locations', fn ($locationQuery) => $locationQuery->whereIn('locations.id', $selectedLocationIds->all()))
                        ->orWhereHas('roles', fn ($roleQuery) => $roleQuery->where('name', 'super-admin'));
                })
                ->count(),
            'profileCompletion' => $profileCompletion,
            'brandCount' => Brand::count(),
            'vehicleCount' => Vehicle::count(),
            'purchaseCount' => Purchase::query()->whereIn('location_id', $selectedLocationIds->all())->count(),
            'saleCount' => Sell::query()->whereIn('location_id', $selectedLocationIds->all())->count(),
            'dailySalesChart' => $dailySalesChart,
            'weeklySalesChart' => $weeklySalesChart,
            'trendingItemsChart' => $trendingItemsChart,
            'todaySales' => $dailySalesChart['today_total'],
            'currentWeekSales' => $weeklySalesChart['current_week_total'],
            'topTrendingItem' => $trendingItemsChart['top_item'] ?? 'No sales yet',
        ]);
    }

    private function buildDailySalesChart(array $locationIds): array
    {
        $endDate = now()->startOfDay();
        $startDate = $endDate->copy()->subDays(self::DAILY_WINDOW_DAYS - 1);

        $sells = Sell::query()
            ->whereIn('location_id', $locationIds)
            ->whereDate('selling_date', '>=', $startDate->toDateString())
            ->whereDate('selling_date', '<=', $endDate->toDateString())
            ->get();

        $salesByDate = $sells
            ->groupBy(fn (Sell $sell) => optional($sell->selling_date)->toDateString())
            ->map(fn (Collection $daySells) => round((float) $daySells->sum('selling_price_to_customer'), 2));

        $dates = collect(range(0, self::DAILY_WINDOW_DAYS - 1))
            ->map(fn (int $offset) => $startDate->copy()->addDays($offset));

        $labels = $dates->map(fn (Carbon $date) => $date->format('d M'))->all();
        $values = $dates
            ->map(fn (Carbon $date) => (float) ($salesByDate->get($date->toDateString(), 0)))
            ->all();

        return [
            'labels' => $labels,
            'values' => $values,
            'today_total' => (float) end($values),
            'net_total' => (float) array_sum($values),
            'best_day_total' => empty($values) ? 0.0 : (float) max($values),
            'active_days' => count(array_filter($values, fn (float $value) => $value > 0)),
        ];
    }

    private function buildWeeklySalesChart(array $locationIds): array
    {
        $currentWeekStart = now()->startOfWeek(Carbon::MONDAY);
        $firstWeekStart = $currentWeekStart->copy()->subWeeks(self::WEEKLY_WINDOW_WEEKS - 1);

        $sells = Sell::query()
            ->whereIn('location_id', $locationIds)
            ->whereDate('selling_date', '>=', $firstWeekStart->toDateString())
            ->whereDate('selling_date', '<=', $currentWeekStart->copy()->endOfWeek(Carbon::SUNDAY)->toDateString())
            ->get();

        $salesByWeek = $sells
            ->groupBy(fn (Sell $sell) => optional($sell->selling_date)?->copy()->startOfWeek(Carbon::MONDAY)->toDateString())
            ->map(fn (Collection $weekSells) => round((float) $weekSells->sum('selling_price_to_customer'), 2));

        $weeks = collect(range(0, self::WEEKLY_WINDOW_WEEKS - 1))
            ->map(fn (int $offset) => $firstWeekStart->copy()->addWeeks($offset));

        $labels = $weeks->map(fn (Carbon $weekStart) => $weekStart->format('d M'))->all();
        $values = $weeks
            ->map(fn (Carbon $weekStart) => (float) ($salesByWeek->get($weekStart->toDateString(), 0)))
            ->all();

        return [
            'labels' => $labels,
            'values' => $values,
            'current_week_total' => (float) end($values),
            'net_total' => (float) array_sum($values),
            'strongest_week_total' => empty($values) ? 0.0 : (float) max($values),
            'active_weeks' => count(array_filter($values, fn (float $value) => $value > 0)),
        ];
    }

    private function buildTrendingItemsChart(array $locationIds): array
    {
        $endDate = now()->startOfDay();
        $startDate = $endDate->copy()->subDays(self::TRENDING_WINDOW_DAYS - 1);

        $rows = Sell::query()
            ->whereIn('location_id', $locationIds)
            ->whereDate('selling_date', '>=', $startDate->toDateString())
            ->whereDate('selling_date', '<=', $endDate->toDateString())
            ->with(['vehicle.brand'])
            ->get()
            ->groupBy('vehicle_id')
            ->map(function (Collection $vehicleSells) {
                /** @var \App\Models\Sell $first */
                $first = $vehicleSells->first();

                return [
                    'label' => $first->vehicle?->display_name ?: 'Unknown vehicle',
                    'subtitle' => $first->vehicle?->brand?->name ?: 'No brand',
                    'sold_quantity' => (int) $vehicleSells->sum('quantity'),
                    'sale_records' => $vehicleSells->count(),
                    'revenue' => (float) $vehicleSells->sum('selling_price_to_customer'),
                ];
            })
            ->sortByDesc('revenue')
            ->take(6)
            ->values();

        return [
            'labels' => $rows->pluck('label')->all(),
            'values' => $rows->pluck('sold_quantity')->all(),
            'items' => $rows->all(),
            'top_item' => $rows->first()['label'] ?? 'No sales yet',
            'total_units' => (int) $rows->sum('sold_quantity'),
            'total_records' => (int) $rows->sum('sale_records'),
        ];
    }
}
