<?php

namespace App\Http\Controllers;

use App\Models\Brand;
use App\Models\Expense;
use App\Models\Purchase;
use App\Models\Sell;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class ReportController extends Controller
{
    public function purchaseSale(Request $request)
    {
        $activeLocation = $this->getActiveLocation();
        $selectedLocationIds = $this->getSelectedLocationIds();

        if ($selectedLocationIds->isEmpty()) {
            return $this->missingLocationResponse();
        }

        $filters = $this->validatedDateFilters($request);
        $showQuantity = $this->showQuantityFields();

        $purchases = $this->purchaseQuery($selectedLocationIds->all(), $filters)
            ->with(['vehicle.brand', 'modifyingCosts'])
            ->get();

        $sells = $this->sellQuery($selectedLocationIds->all(), $filters)
            ->with(['vehicle.brand'])
            ->get();

        $dailyPurchases = $purchases->groupBy(fn (Purchase $purchase) => optional($purchase->purchasing_date)->format('Y-m-d'));
        $dailySales = $sells->groupBy(fn (Sell $sell) => optional($sell->selling_date)->format('Y-m-d'));

        $dailyMovement = $dailyPurchases
            ->keys()
            ->merge($dailySales->keys())
            ->filter()
            ->unique()
            ->sortDesc()
            ->map(function (string $date) use ($dailyPurchases, $dailySales, $showQuantity) {
                $purchaseRows = $dailyPurchases->get($date, collect());
                $saleRows = $dailySales->get($date, collect());
                $purchaseTotal = (float) $purchaseRows->sum(fn (Purchase $purchase) => $purchase->grand_total);
                $saleTotal = (float) $saleRows->sum('selling_price_to_customer');

                $row = [
                    'date' => $this->formatDateString($date),
                    'purchase_records' => $purchaseRows->count(),
                    'purchase_total' => $this->money($purchaseTotal),
                    'sale_records' => $saleRows->count(),
                    'sale_total' => $this->money($saleTotal),
                ];

                if ($showQuantity) {
                    $row['purchased_units'] = (int) $purchaseRows->sum('quantity');
                    $row['sold_units'] = (int) $saleRows->sum('quantity');
                }

                return $row;
            })
            ->values()
            ->all();

        $recentPurchases = $purchases
            ->sortByDesc(fn (Purchase $purchase) => [(optional($purchase->purchasing_date)?->timestamp ?? 0), $purchase->id])
            ->take(10)
            ->map(function (Purchase $purchase) use ($showQuantity) {
                $row = [
                    'date' => $purchase->purchasing_date?->format('d M Y') ?: 'N/A',
                    'vehicle' => $this->stackedCell(
                        $purchase->vehicle?->display_name ?: 'Unknown vehicle',
                        $purchase->vehicle?->brand?->name ?: 'No brand'
                    ),
                    'party' => $this->stackedCell($purchase->name, $purchase->mobile_number ?: 'Mobile not added'),
                    'amount' => $this->money((float) $purchase->grand_total),
                ];

                if ($showQuantity) {
                    $row['quantity'] = $purchase->quantity;
                }

                return $row;
            })
            ->values()
            ->all();

        $recentSales = $sells
            ->sortByDesc(fn (Sell $sell) => [(optional($sell->selling_date)?->timestamp ?? 0), $sell->id])
            ->take(10)
            ->map(function (Sell $sell) use ($showQuantity) {
                $row = [
                    'date' => $sell->selling_date?->format('d M Y') ?: 'N/A',
                    'vehicle' => $this->stackedCell(
                        $sell->vehicle?->display_name ?: 'Unknown vehicle',
                        $sell->vehicle?->brand?->name ?: 'No brand'
                    ),
                    'party' => $this->stackedCell($sell->name, $sell->mobile_number ?: 'Mobile not added'),
                    'amount' => $this->money((float) $sell->selling_price_to_customer),
                ];

                if ($showQuantity) {
                    $row['quantity'] = $sell->quantity;
                }

                return $row;
            })
            ->values()
            ->all();

        $summaryCards = [
            $this->summaryCard('Purchase Records', (string) $purchases->count(), 'Number of purchase entries in the selected period.', 'primary', 'bi bi-bag-check'),
            $this->summaryCard('Purchase Total', $this->money((float) $purchases->sum(fn (Purchase $p) => $p->grand_total)), 'Total purchase value.', 'info', 'bi bi-wallet2'),
            $this->summaryCard('Sale Records', (string) $sells->count(), 'Number of sale entries in the selected period.', 'success', 'bi bi-cash-stack'),
            $this->summaryCard('Sale Total', $this->money((float) $sells->sum('selling_price_to_customer')), 'Total sales value.', 'warning', 'bi bi-cash-coin'),
        ];

        $dailyColumns = array_values(array_filter([
            ['key' => 'date', 'label' => 'Date'],
            ['key' => 'purchase_records', 'label' => 'Purchase Records'],
            $showQuantity ? ['key' => 'purchased_units', 'label' => 'Purchased Units'] : null,
            ['key' => 'purchase_total', 'label' => 'Purchase Total'],
            ['key' => 'sale_records', 'label' => 'Sale Records'],
            $showQuantity ? ['key' => 'sold_units', 'label' => 'Sold Units'] : null,
            ['key' => 'sale_total', 'label' => 'Sale Total'],
        ]));

        $recentPurchaseColumns = array_values(array_filter([
            ['key' => 'date', 'label' => 'Date'],
            ['key' => 'vehicle', 'label' => 'Vehicle / Product'],
            ['key' => 'party', 'label' => 'Supplier / Owner'],
            $showQuantity ? ['key' => 'quantity', 'label' => 'Qty'] : null,
            ['key' => 'amount', 'label' => 'Amount'],
        ]));

        $recentSaleColumns = array_values(array_filter([
            ['key' => 'date', 'label' => 'Date'],
            ['key' => 'vehicle', 'label' => 'Vehicle / Product'],
            ['key' => 'party', 'label' => 'Customer'],
            $showQuantity ? ['key' => 'quantity', 'label' => 'Qty'] : null,
            ['key' => 'amount', 'label' => 'Amount'],
        ]));

        return $this->renderReport(
            'Purchase & Sale Report',
            'reports.purchase-sale',
            'Combined purchasing and selling activity for the selected branch scope.',
            $summaryCards,
            [
                [
                    'title' => 'Daily Movement Summary',
                    'description' => 'Day-wise comparison between purchases and sales.',
                    'columns' => $dailyColumns,
                    'rows' => $dailyMovement,
                    'empty' => 'No purchase or sale records are available for the selected period.',
                ],
                [
                    'title' => 'Recent Purchases',
                    'columns' => $recentPurchaseColumns,
                    'rows' => $recentPurchases,
                    'empty' => 'No purchases are available for the selected period.',
                ],
                [
                    'title' => 'Recent Sales',
                    'columns' => $recentSaleColumns,
                    'rows' => $recentSales,
                    'empty' => 'No sales are available for the selected period.',
                ],
            ],
            $filters,
            $activeLocation
        );
    }

    public function monthlyPurchase(Request $request)
    {
        $activeLocation = $this->getActiveLocation();
        $selectedLocationIds = $this->getSelectedLocationIds();

        if ($selectedLocationIds->isEmpty()) {
            return $this->missingLocationResponse();
        }

        $filters = $this->validatedDateFilters($request);
        $showQuantity = $this->showQuantityFields();

        $purchases = $this->purchaseQuery($selectedLocationIds->all(), $filters)
            ->with(['vehicle.brand', 'location', 'modifyingCosts'])
            ->get()
            ->sortByDesc(fn (Purchase $purchase) => [(optional($purchase->purchasing_date)?->timestamp ?? 0), $purchase->id])
            ->values();

        $monthlyRows = $purchases
            ->groupBy(fn (Purchase $purchase) => optional($purchase->purchasing_date)->format('Y-m') ?: 'unknown')
            ->sortKeysDesc()
            ->map(function (Collection $monthPurchases, string $monthKey) use ($showQuantity) {
                $buyingTotal = (float) $monthPurchases->sum('buying_price_from_owner');
                $modifyingTotal = (float) $monthPurchases->sum(fn (Purchase $purchase) => $purchase->total_modifying_cost);
                $grandTotal = (float) $monthPurchases->sum(fn (Purchase $purchase) => $purchase->grand_total);

                $row = [
                    'month' => $monthKey !== 'unknown'
                        ? Carbon::createFromFormat('Y-m', $monthKey)->format('F Y')
                        : 'N/A',
                    'records' => $monthPurchases->count(),
                    'buying_total' => $this->money($buyingTotal),
                    'modifying_total' => $this->money($modifyingTotal),
                    'grand_total' => $this->money($grandTotal),
                ];

                if ($showQuantity) {
                    $row['quantity'] = (int) $monthPurchases->sum('quantity');
                }

                return $row;
            })
            ->values()
            ->all();

        $detailRows = $purchases
            ->map(function (Purchase $purchase) use ($showQuantity) {
                $row = [
                    'month' => optional($purchase->purchasing_date)->format('M Y') ?: 'N/A',
                    'date' => optional($purchase->purchasing_date)->format('d M Y') ?: 'N/A',
                    'vehicle' => $this->stackedCell(
                        $purchase->vehicle?->display_name ?: 'Unknown vehicle',
                        $purchase->vehicle?->brand?->name ?: 'No brand'
                    ),
                    'party' => $this->stackedCell($purchase->name, $purchase->mobile_number ?: 'Mobile not added'),
                    'buying_price' => $this->money((float) $purchase->buying_price_from_owner),
                    'modifying_cost' => $this->money((float) $purchase->total_modifying_cost),
                    'grand_total' => $this->money((float) $purchase->grand_total),
                    'status' => $this->badgeCell($purchase->payment_status_label, $purchase->payment_status_badge_class),
                ];

                if ($showQuantity) {
                    $row['quantity'] = $purchase->quantity;
                }

                return $row;
            })
            ->all();

        $summaryColumns = array_values(array_filter([
            ['key' => 'month', 'label' => 'Month'],
            ['key' => 'records', 'label' => 'Purchase Records'],
            $showQuantity ? ['key' => 'quantity', 'label' => 'Purchased Qty'] : null,
            ['key' => 'buying_total', 'label' => 'Buying Price'],
            ['key' => 'modifying_total', 'label' => 'Modifying Cost'],
            ['key' => 'grand_total', 'label' => 'Grand Total'],
        ]));

        $detailColumns = array_values(array_filter([
            ['key' => 'month', 'label' => 'Month'],
            ['key' => 'date', 'label' => 'Date'],
            ['key' => 'vehicle', 'label' => 'Vehicle / Bike'],
            ['key' => 'party', 'label' => 'Supplier / Owner'],
            $showQuantity ? ['key' => 'quantity', 'label' => 'Qty'] : null,
            ['key' => 'buying_price', 'label' => 'Buying Price'],
            ['key' => 'modifying_cost', 'label' => 'Modifying Cost'],
            ['key' => 'grand_total', 'label' => 'Grand Total'],
            ['key' => 'status', 'label' => 'Payment'],
        ]));

        return $this->renderReport(
            'Monthly Purchase Report',
            'reports.monthly-purchase',
            'Month-by-month purchase totals and detailed purchase records.',
            [
                $this->summaryCard('Active Months', (string) count($monthlyRows), 'Months with recorded purchases.', 'primary', 'bi bi-calendar3'),
                $this->summaryCard('Purchase Records', (string) $purchases->count(), 'Total purchases in the selected period.', 'info', 'bi bi-bag-check'),
                $this->summaryCard('Total Buying Price', $this->money((float) $purchases->sum('buying_price_from_owner')), 'Base purchase price before modifying costs.', 'warning', 'bi bi-cash'),
                $this->summaryCard('Grand Total Spend', $this->money((float) $purchases->sum(fn (Purchase $p) => $p->grand_total)), 'Total buying price plus modifying costs.', 'danger', 'bi bi-wallet2'),
            ],
            [
                [
                    'title' => 'Monthly Purchase Summary',
                    'columns' => $summaryColumns,
                    'rows' => $monthlyRows,
                    'empty' => 'No purchases are available for the selected period.',
                ],
                [
                    'title' => 'Purchase Records',
                    'columns' => $detailColumns,
                    'rows' => $detailRows,
                    'empty' => 'No purchase details are available for the selected period.',
                ],
            ],
            $filters,
            $activeLocation
        );
    }

    public function monthlySell(Request $request)
    {
        $activeLocation = $this->getActiveLocation();
        $selectedLocationIds = $this->getSelectedLocationIds();

        if ($selectedLocationIds->isEmpty()) {
            return $this->missingLocationResponse();
        }

        $filters = $this->validatedDateFilters($request);
        $showQuantity = $this->showQuantityFields();

        $sells = $this->sellQuery($selectedLocationIds->all(), $filters)
            ->with(['vehicle.brand', 'location'])
            ->get()
            ->sortByDesc(fn (Sell $sell) => [(optional($sell->selling_date)?->timestamp ?? 0), $sell->id])
            ->values();

        $monthlyRows = $sells
            ->groupBy(fn (Sell $sell) => optional($sell->selling_date)->format('Y-m') ?: 'unknown')
            ->sortKeysDesc()
            ->map(function (Collection $monthSells, string $monthKey) use ($showQuantity) {
                $totalSales = (float) $monthSells->sum('selling_price_to_customer');
                $paidCount = $monthSells->where('payment_status', 'paid')->count();
                $pendingCount = $monthSells->count() - $paidCount;

                $row = [
                    'month' => $monthKey !== 'unknown'
                        ? Carbon::createFromFormat('Y-m', $monthKey)->format('F Y')
                        : 'N/A',
                    'records' => $monthSells->count(),
                    'paid_count' => $paidCount,
                    'pending_count' => $pendingCount,
                    'total_sales' => $this->money($totalSales),
                ];

                if ($showQuantity) {
                    $row['quantity'] = (int) $monthSells->sum('quantity');
                }

                return $row;
            })
            ->values()
            ->all();

        $detailRows = $sells
            ->map(function (Sell $sell) use ($showQuantity) {
                $row = [
                    'month' => optional($sell->selling_date)->format('M Y') ?: 'N/A',
                    'date' => optional($sell->selling_date)->format('d M Y') ?: 'N/A',
                    'invoice' => $sell->invoice_number,
                    'vehicle' => $this->stackedCell(
                        $sell->vehicle?->display_name ?: 'Unknown vehicle',
                        $sell->vehicle?->brand?->name ?: 'No brand'
                    ),
                    'party' => $this->stackedCell($sell->name, $sell->mobile_number ?: 'Mobile not added'),
                    'amount' => $this->money((float) $sell->selling_price_to_customer),
                    'status' => $this->badgeCell($sell->payment_status_label, $sell->payment_status_badge_class),
                ];

                if ($showQuantity) {
                    $row['quantity'] = $sell->quantity;
                }

                return $row;
            })
            ->all();

        $summaryColumns = array_values(array_filter([
            ['key' => 'month', 'label' => 'Month'],
            ['key' => 'records', 'label' => 'Sale Records'],
            $showQuantity ? ['key' => 'quantity', 'label' => 'Sold Qty'] : null,
            ['key' => 'paid_count', 'label' => 'Paid'],
            ['key' => 'pending_count', 'label' => 'Partial / Unpaid'],
            ['key' => 'total_sales', 'label' => 'Total Sales'],
        ]));

        $detailColumns = array_values(array_filter([
            ['key' => 'month', 'label' => 'Month'],
            ['key' => 'date', 'label' => 'Date'],
            ['key' => 'invoice', 'label' => 'Invoice'],
            ['key' => 'vehicle', 'label' => 'Vehicle / Bike'],
            ['key' => 'party', 'label' => 'Customer'],
            $showQuantity ? ['key' => 'quantity', 'label' => 'Qty'] : null,
            ['key' => 'amount', 'label' => 'Amount'],
            ['key' => 'status', 'label' => 'Payment'],
        ]));

        return $this->renderReport(
            'Monthly Sell Report',
            'reports.monthly-sell',
            'Month-by-month sales totals and detailed sale records.',
            [
                $this->summaryCard('Active Months', (string) count($monthlyRows), 'Months with recorded sales.', 'primary', 'bi bi-calendar3'),
                $this->summaryCard('Sale Records', (string) $sells->count(), 'Total sales in the selected period.', 'success', 'bi bi-cash-stack'),
                $this->summaryCard('Paid Sales', (string) $sells->where('payment_status', 'paid')->count(), 'Fully paid sales in the selected period.', 'info', 'bi bi-check-circle'),
                $this->summaryCard('Total Sales Revenue', $this->money((float) $sells->sum('selling_price_to_customer')), 'Total selling value across the selected period.', 'warning', 'bi bi-cash-coin'),
            ],
            [
                [
                    'title' => 'Monthly Sell Summary',
                    'columns' => $summaryColumns,
                    'rows' => $monthlyRows,
                    'empty' => 'No sales are available for the selected period.',
                ],
                [
                    'title' => 'Sale Records',
                    'columns' => $detailColumns,
                    'rows' => $detailRows,
                    'empty' => 'No sale details are available for the selected period.',
                ],
            ],
            $filters,
            $activeLocation
        );
    }

    public function supplierCustomer(Request $request)
    {
        $activeLocation = $this->getActiveLocation();
        $selectedLocationIds = $this->getSelectedLocationIds();

        if ($selectedLocationIds->isEmpty()) {
            return $this->missingLocationResponse();
        }

        $filters = $this->validatedDateFilters($request);
        $showQuantity = $this->showQuantityFields();

        $purchases = $this->purchaseQuery($selectedLocationIds->all(), $filters)
            ->with(['vehicle', 'modifyingCosts'])
            ->get();

        $sells = $this->sellQuery($selectedLocationIds->all(), $filters)
            ->with('vehicle')
            ->get();

        $supplierRows = $purchases
            ->groupBy(fn (Purchase $purchase) => mb_strtolower(trim($purchase->name . '|' . $purchase->mobile_number)))
            ->map(function (Collection $rows) use ($showQuantity) {
                /** @var \App\Models\Purchase $first */
                $first = $rows->first();

                $row = [
                    'name' => $this->stackedCell($first->name, $first->mobile_number ?: 'Mobile not added'),
                    'transactions' => $rows->count(),
                    'amount' => $this->money((float) $rows->sum(fn (Purchase $purchase) => $purchase->grand_total)),
                    'latest' => optional($rows->sortByDesc('purchasing_date')->first()->purchasing_date)->format('d M Y') ?: 'N/A',
                ];

                if ($showQuantity) {
                    $row['quantity'] = (int) $rows->sum('quantity');
                }

                return $row;
            })
            ->sortByDesc('transactions')
            ->values()
            ->all();

        $customerRows = $sells
            ->groupBy(fn (Sell $sell) => mb_strtolower(trim($sell->name . '|' . $sell->mobile_number)))
            ->map(function (Collection $rows) use ($showQuantity) {
                /** @var \App\Models\Sell $first */
                $first = $rows->first();

                $row = [
                    'name' => $this->stackedCell($first->name, $first->mobile_number ?: 'Mobile not added'),
                    'transactions' => $rows->count(),
                    'amount' => $this->money((float) $rows->sum('selling_price_to_customer')),
                    'latest' => optional($rows->sortByDesc('selling_date')->first()->selling_date)->format('d M Y') ?: 'N/A',
                ];

                if ($showQuantity) {
                    $row['quantity'] = (int) $rows->sum('quantity');
                }

                return $row;
            })
            ->sortByDesc('transactions')
            ->values()
            ->all();

        $supplierColumns = array_values(array_filter([
            ['key' => 'name', 'label' => 'Supplier / Owner'],
            ['key' => 'transactions', 'label' => 'Transactions'],
            $showQuantity ? ['key' => 'quantity', 'label' => 'Qty'] : null,
            ['key' => 'amount', 'label' => 'Purchase Total'],
            ['key' => 'latest', 'label' => 'Latest Purchase'],
        ]));

        $customerColumns = array_values(array_filter([
            ['key' => 'name', 'label' => 'Customer'],
            ['key' => 'transactions', 'label' => 'Transactions'],
            $showQuantity ? ['key' => 'quantity', 'label' => 'Qty'] : null,
            ['key' => 'amount', 'label' => 'Sale Total'],
            ['key' => 'latest', 'label' => 'Latest Sale'],
        ]));

        return $this->renderReport(
            'Supplier & Customer Report',
            'reports.supplier-customer',
            'Relationship summary for purchase suppliers/owners and sale customers.',
            [
                $this->summaryCard('Suppliers / Owners', (string) count($supplierRows), 'Unique supplier or owner records in the selected period.', 'primary', 'bi bi-person-vcard'),
                $this->summaryCard('Customers', (string) count($customerRows), 'Unique customer records in the selected period.', 'success', 'bi bi-people'),
                $this->summaryCard('Purchase Value', $this->money((float) $purchases->sum(fn (Purchase $purchase) => $purchase->grand_total)), 'Total value sourced from suppliers/owners.', 'warning', 'bi bi-currency-exchange'),
                $this->summaryCard('Sales Value', $this->money((float) $sells->sum('selling_price_to_customer')), 'Total value sold to customers.', 'info', 'bi bi-cash-coin'),
            ],
            [
                [
                    'title' => 'Supplier / Owner Summary',
                    'columns' => $supplierColumns,
                    'rows' => $supplierRows,
                    'empty' => 'No suppliers or owners were found for the selected period.',
                ],
                [
                    'title' => 'Customer Summary',
                    'columns' => $customerColumns,
                    'rows' => $customerRows,
                    'empty' => 'No customers were found for the selected period.',
                ],
            ],
            $filters,
            $activeLocation
        );
    }

    public function trendingProducts(Request $request)
    {
        $activeLocation = $this->getActiveLocation();
        $selectedLocationIds = $this->getSelectedLocationIds();

        if ($selectedLocationIds->isEmpty()) {
            return $this->missingLocationResponse();
        }

        $filters = $this->validatedDateFilters($request);
        $showQuantity = $this->showQuantityFields();

        $sells = $this->sellQuery($selectedLocationIds->all(), $filters)
            ->with(['vehicle.brand'])
            ->get();

        $rows = $sells
            ->groupBy('vehicle_id')
            ->map(function (Collection $vehicleSells) use ($showQuantity) {
                /** @var \App\Models\Sell $first */
                $first = $vehicleSells->first();
                $quantity = (int) $vehicleSells->sum('quantity');
                $revenue = (float) $vehicleSells->sum('selling_price_to_customer');

                $row = [
                    'vehicle' => $this->stackedCell(
                        $first->vehicle?->display_name ?: 'Unknown vehicle',
                        $first->vehicle?->brand?->name ?: 'No brand'
                    ),
                    'sale_records' => $vehicleSells->count(),
                    'revenue' => $this->money($revenue),
                    'revenue_raw' => $revenue,
                    'last_sold' => optional($vehicleSells->sortByDesc('selling_date')->first()->selling_date)->format('d M Y') ?: 'N/A',
                ];

                if ($showQuantity) {
                    $row['sold_quantity'] = $quantity;
                    $row['average_unit_price'] = $this->money($quantity > 0 ? $revenue / $quantity : 0);
                }

                return $row;
            })
            ->sortByDesc($showQuantity ? 'sold_quantity' : 'revenue_raw')
            ->values();

        $topProductName = data_get($rows->first(), 'vehicle.plain', 'N/A');

        $columns = array_values(array_filter([
            ['key' => 'vehicle', 'label' => 'Vehicle / Product'],
            ['key' => 'sale_records', 'label' => 'Sale Records'],
            $showQuantity ? ['key' => 'sold_quantity', 'label' => 'Sold Qty'] : null,
            ['key' => 'revenue', 'label' => 'Revenue'],
            $showQuantity ? ['key' => 'average_unit_price', 'label' => 'Avg Sale / Unit'] : null,
            ['key' => 'last_sold', 'label' => 'Last Sold'],
        ]));

        return $this->renderReport(
            'Trending Products',
            'reports.trending-products',
            'Top-selling vehicles/products for the selected period.',
            [
                $this->summaryCard('Products Sold', (string) $rows->count(), 'Unique products sold in the selected period.', 'primary', 'bi bi-stars'),
                $this->summaryCard('Sale Records', (string) $sells->count(), 'Total sale transactions in the selected period.', 'success', 'bi bi-graph-up'),
                $this->summaryCard('Sales Revenue', $this->money((float) $sells->sum('selling_price_to_customer')), 'Total revenue from sold items.', 'warning', 'bi bi-cash-stack'),
                $this->summaryCard('Top Product', $topProductName, 'Best performing item in the selected period.', 'info', 'bi bi-trophy'),
            ],
            [
                [
                    'title' => 'Trending Product Ranking',
                    'columns' => $columns,
                    'rows' => $rows->all(),
                    'empty' => 'No sales data is available to rank products for the selected period.',
                ],
            ],
            $filters,
            $activeLocation
        );
    }

    public function items()
    {
        $activeLocation = $this->getActiveLocation();
        $selectedLocationIds = $this->getSelectedLocationIds();

        if ($selectedLocationIds->isEmpty()) {
            return $this->missingLocationResponse();
        }

        $showQuantity = $this->showQuantityFields();
        $locationIds = $selectedLocationIds->all();

        $vehicles = Vehicle::query()
            ->with([
                'brand',
                'purchases' => fn ($query) => $query
                    ->whereIn('location_id', $locationIds)
                    ->latest('purchasing_date')
                    ->latest('id'),
                'sells' => fn ($query) => $query
                    ->whereIn('location_id', $locationIds)
                    ->latest('selling_date')
                    ->latest('id'),
            ])
            ->orderBy('name')
            ->get()
            ->map(function (Vehicle $vehicle) use ($showQuantity) {
                $row = [
                    'vehicle' => $this->stackedCell(
                        $vehicle->display_name,
                        $vehicle->brand?->name ?: 'No brand'
                    ),
                    'registration' => $vehicle->registration_number ?: 'Not added',
                    'purchase_records' => $vehicle->purchases->count(),
                    'sale_records' => $vehicle->sells->count(),
                    'latest_purchase' => optional($vehicle->purchases->first()?->purchasing_date)->format('d M Y') ?: 'N/A',
                    'latest_sale' => optional($vehicle->sells->first()?->selling_date)->format('d M Y') ?: 'N/A',
                ];

                if ($showQuantity) {
                    $row['purchased'] = (int) $vehicle->purchases->sum('quantity');
                    $row['sold'] = (int) $vehicle->sells->sum('quantity');
                }

                return $row;
            });

        $withPurchasesCount = $vehicles->filter(fn (array $row) => $row['purchase_records'] > 0)->count();
        $withSalesCount = $vehicles->filter(fn (array $row) => $row['sale_records'] > 0)->count();
        $noTransactionsCount = $vehicles->filter(fn (array $row) => $row['purchase_records'] === 0 && $row['sale_records'] === 0)->count();

        $columns = array_values(array_filter([
            ['key' => 'vehicle', 'label' => 'Vehicle / Product'],
            ['key' => 'registration', 'label' => 'Registration'],
            ['key' => 'purchase_records', 'label' => 'Purchases'],
            $showQuantity ? ['key' => 'purchased', 'label' => 'Purchased Qty'] : null,
            ['key' => 'sale_records', 'label' => 'Sales'],
            $showQuantity ? ['key' => 'sold', 'label' => 'Sold Qty'] : null,
            ['key' => 'latest_purchase', 'label' => 'Latest Purchase'],
            ['key' => 'latest_sale', 'label' => 'Latest Sale'],
        ]));

        return $this->renderReport(
            'Items Report',
            'reports.items',
            'Catalog-wide vehicle/product transaction summary for the selected branch scope.',
            [
                $this->summaryCard('Catalog Items', (string) $vehicles->count(), 'Total products in the catalog.', 'primary', 'bi bi-boxes'),
                $this->summaryCard('Purchased Items', (string) $withPurchasesCount, 'Items with at least one purchase record.', 'info', 'bi bi-bag-check'),
                $this->summaryCard('Sold Items', (string) $withSalesCount, 'Items with at least one sale record.', 'success', 'bi bi-cash-stack'),
                $this->summaryCard('No Activity', (string) $noTransactionsCount, 'Catalog items with no purchases or sales yet.', 'secondary', 'bi bi-clock-history'),
            ],
            [
                [
                    'title' => 'Item Listing',
                    'columns' => $columns,
                    'rows' => $vehicles->all(),
                    'empty' => 'No items are available in the catalog.',
                ],
            ],
            [],
            $activeLocation,
            null,
            false
        );
    }

    public function productPurchase(Request $request)
    {
        $activeLocation = $this->getActiveLocation();
        $selectedLocationIds = $this->getSelectedLocationIds();

        if ($selectedLocationIds->isEmpty()) {
            return $this->missingLocationResponse();
        }

        $filters = $this->validatedDateFilters($request);
        $showQuantity = $this->showQuantityFields();

        $purchases = $this->purchaseQuery($selectedLocationIds->all(), $filters)
            ->with(['vehicle.brand', 'modifyingCosts'])
            ->get();

        $rows = $purchases
            ->groupBy('vehicle_id')
            ->map(function (Collection $vehiclePurchases) use ($showQuantity) {
                /** @var \App\Models\Purchase $first */
                $first = $vehiclePurchases->first();
                $totalQuantity = (int) $vehiclePurchases->sum('quantity');
                $totalSpend = (float) $vehiclePurchases->sum(fn (Purchase $purchase) => $purchase->grand_total);

                $row = [
                    'vehicle' => $this->stackedCell(
                        $first->vehicle?->display_name ?: 'Unknown vehicle',
                        $first->vehicle?->brand?->name ?: 'No brand'
                    ),
                    'records' => $vehiclePurchases->count(),
                    'purchase_total' => $this->money($totalSpend),
                    'total_spend_raw' => $totalSpend,
                    'latest_purchase' => optional($vehiclePurchases->sortByDesc('purchasing_date')->first()->purchasing_date)->format('d M Y') ?: 'N/A',
                ];

                if ($showQuantity) {
                    $row['quantity'] = $totalQuantity;
                    $row['average_cost'] = $this->money($totalQuantity > 0 ? $totalSpend / $totalQuantity : 0);
                }

                return $row;
            })
            ->sortByDesc($showQuantity ? 'quantity' : 'total_spend_raw')
            ->values()
            ->all();

        $columns = array_values(array_filter([
            ['key' => 'vehicle', 'label' => 'Vehicle / Product'],
            ['key' => 'records', 'label' => 'Records'],
            $showQuantity ? ['key' => 'quantity', 'label' => 'Purchased Qty'] : null,
            ['key' => 'purchase_total', 'label' => 'Purchase Total'],
            $showQuantity ? ['key' => 'average_cost', 'label' => 'Avg Cost / Unit'] : null,
            ['key' => 'latest_purchase', 'label' => 'Latest Purchase'],
        ]));

        return $this->renderReport(
            'Product Purchase Report',
            'reports.product-purchase',
            'Purchase activity grouped by vehicle/product.',
            [
                $this->summaryCard('Purchase Records', (string) $purchases->count(), 'Number of purchase records in the selected period.', 'primary', 'bi bi-bag-check'),
                $this->summaryCard('Products Purchased', (string) count($rows), 'Unique products purchased in the selected period.', 'info', 'bi bi-boxes'),
                $this->summaryCard('Total Spend', $this->money((float) $purchases->sum(fn (Purchase $purchase) => $purchase->grand_total)), 'Total purchase cost including modifying costs.', 'danger', 'bi bi-wallet2'),
            ],
            [
                [
                    'title' => 'Purchase by Product',
                    'columns' => $columns,
                    'rows' => $rows,
                    'empty' => 'No product purchase activity is available for the selected period.',
                ],
            ],
            $filters,
            $activeLocation
        );
    }

    public function productSell(Request $request)
    {
        $activeLocation = $this->getActiveLocation();
        $selectedLocationIds = $this->getSelectedLocationIds();

        if ($selectedLocationIds->isEmpty()) {
            return $this->missingLocationResponse();
        }

        $filters = $this->validatedDateFilters($request);
        $showQuantity = $this->showQuantityFields();

        $sells = $this->sellQuery($selectedLocationIds->all(), $filters)
            ->with(['vehicle.brand'])
            ->get();

        $rows = $sells
            ->groupBy('vehicle_id')
            ->map(function (Collection $vehicleSells) use ($showQuantity) {
                /** @var \App\Models\Sell $first */
                $first = $vehicleSells->first();
                $totalQuantity = (int) $vehicleSells->sum('quantity');
                $totalRevenue = (float) $vehicleSells->sum('selling_price_to_customer');

                $row = [
                    'vehicle' => $this->stackedCell(
                        $first->vehicle?->display_name ?: 'Unknown vehicle',
                        $first->vehicle?->brand?->name ?: 'No brand'
                    ),
                    'records' => $vehicleSells->count(),
                    'sale_total' => $this->money($totalRevenue),
                    'total_revenue_raw' => $totalRevenue,
                    'latest_sale' => optional($vehicleSells->sortByDesc('selling_date')->first()->selling_date)->format('d M Y') ?: 'N/A',
                ];

                if ($showQuantity) {
                    $row['quantity'] = $totalQuantity;
                    $row['average_price'] = $this->money($totalQuantity > 0 ? $totalRevenue / $totalQuantity : 0);
                }

                return $row;
            })
            ->sortByDesc($showQuantity ? 'quantity' : 'total_revenue_raw')
            ->values()
            ->all();

        $columns = array_values(array_filter([
            ['key' => 'vehicle', 'label' => 'Vehicle / Product'],
            ['key' => 'records', 'label' => 'Records'],
            $showQuantity ? ['key' => 'quantity', 'label' => 'Sold Qty'] : null,
            ['key' => 'sale_total', 'label' => 'Sale Total'],
            $showQuantity ? ['key' => 'average_price', 'label' => 'Avg Sale / Unit'] : null,
            ['key' => 'latest_sale', 'label' => 'Latest Sale'],
        ]));

        return $this->renderReport(
            'Product Sell Report',
            'reports.product-sell',
            'Sales activity grouped by vehicle/product.',
            [
                $this->summaryCard('Sale Records', (string) $sells->count(), 'Number of sale records in the selected period.', 'success', 'bi bi-cash-stack'),
                $this->summaryCard('Products Sold', (string) count($rows), 'Unique products sold in the selected period.', 'primary', 'bi bi-boxes'),
                $this->summaryCard('Total Revenue', $this->money((float) $sells->sum('selling_price_to_customer')), 'Total value sold to customers.', 'info', 'bi bi-cash-coin'),
            ],
            [
                [
                    'title' => 'Sales by Product',
                    'columns' => $columns,
                    'rows' => $rows,
                    'empty' => 'No product sale activity is available for the selected period.',
                ],
            ],
            $filters,
            $activeLocation
        );
    }

    public function purchasePayment(Request $request)
    {
        $activeLocation = $this->getActiveLocation();
        $selectedLocationIds = $this->getSelectedLocationIds();

        if ($selectedLocationIds->isEmpty()) {
            return $this->missingLocationResponse();
        }

        $filters = $this->validatedDateFilters($request);
        $showQuantity = $this->showQuantityFields();

        $purchases = $this->purchaseQuery($selectedLocationIds->all(), $filters)
            ->with(['vehicle.brand', 'modifyingCosts'])
            ->get();

        $statusSummary = $this->paymentSummaryCards(
            $purchases,
            fn (Purchase $purchase) => (float) $purchase->grand_total,
            fn (Purchase $purchase) => $purchase->payment_status ?? 'unpaid',
            'purchase'
        );

        $rows = $purchases
            ->sortByDesc(fn (Purchase $purchase) => [(optional($purchase->purchasing_date)?->timestamp ?? 0), $purchase->id])
            ->map(function (Purchase $purchase) use ($showQuantity) {
                $row = [
                    'date' => $purchase->purchasing_date?->format('d M Y') ?: 'N/A',
                    'party' => $this->stackedCell($purchase->name, $purchase->mobile_number ?: 'Mobile not added'),
                    'vehicle' => $this->stackedCell(
                        $purchase->vehicle?->display_name ?: 'Unknown vehicle',
                        $purchase->vehicle?->brand?->name ?: 'No brand'
                    ),
                    'amount' => $this->money((float) $purchase->grand_total),
                    'status' => $this->badgeCell($purchase->payment_status_label, $purchase->payment_status_badge_class),
                    'method' => $purchase->payment_method_label,
                    'information' => $purchase->payment_information ?: 'Not provided',
                ];

                if ($showQuantity) {
                    $row['quantity'] = $purchase->quantity;
                }

                return $row;
            })
            ->values()
            ->all();

        $columns = array_values(array_filter([
            ['key' => 'date', 'label' => 'Date'],
            ['key' => 'party', 'label' => 'Supplier / Owner'],
            ['key' => 'vehicle', 'label' => 'Vehicle / Product'],
            $showQuantity ? ['key' => 'quantity', 'label' => 'Qty'] : null,
            ['key' => 'amount', 'label' => 'Amount'],
            ['key' => 'status', 'label' => 'Status'],
            ['key' => 'method', 'label' => 'Method'],
            ['key' => 'information', 'label' => 'Payment Information'],
        ]));

        return $this->renderReport(
            'Purchase Payment Report',
            'reports.purchase-payment',
            'Payment status overview for purchase records.',
            $statusSummary,
            [
                [
                    'title' => 'Purchase Payment Details',
                    'columns' => $columns,
                    'rows' => $rows,
                    'empty' => 'No purchase payment records are available for the selected period.',
                ],
            ],
            $filters,
            $activeLocation
        );
    }

    public function sellPayment(Request $request)
    {
        $activeLocation = $this->getActiveLocation();
        $selectedLocationIds = $this->getSelectedLocationIds();

        if ($selectedLocationIds->isEmpty()) {
            return $this->missingLocationResponse();
        }

        $filters = $this->validatedDateFilters($request);
        $showQuantity = $this->showQuantityFields();

        $sells = $this->sellQuery($selectedLocationIds->all(), $filters)
            ->with(['vehicle.brand', 'location'])
            ->get();

        $statusSummary = $this->paymentSummaryCards(
            $sells,
            fn (Sell $sell) => (float) $sell->selling_price_to_customer,
            fn (Sell $sell) => $sell->payment_status ?? 'unpaid',
            'sale'
        );

        $rows = $sells
            ->sortByDesc(fn (Sell $sell) => [(optional($sell->selling_date)?->timestamp ?? 0), $sell->id])
            ->map(function (Sell $sell) use ($showQuantity) {
                $row = [
                    'date' => $sell->selling_date?->format('d M Y') ?: 'N/A',
                    'invoice' => $sell->invoice_number,
                    'party' => $this->stackedCell($sell->name, $sell->mobile_number ?: 'Mobile not added'),
                    'vehicle' => $this->stackedCell(
                        $sell->vehicle?->display_name ?: 'Unknown vehicle',
                        $sell->vehicle?->brand?->name ?: 'No brand'
                    ),
                    'amount' => $this->money((float) $sell->selling_price_to_customer),
                    'status' => $this->badgeCell($sell->payment_status_label, $sell->payment_status_badge_class),
                    'method' => $sell->payment_method_label,
                    'information' => $sell->payment_information ?: 'Not provided',
                ];

                if ($showQuantity) {
                    $row['quantity'] = $sell->quantity;
                }

                return $row;
            })
            ->values()
            ->all();

        $columns = array_values(array_filter([
            ['key' => 'date', 'label' => 'Date'],
            ['key' => 'invoice', 'label' => 'Invoice'],
            ['key' => 'party', 'label' => 'Customer'],
            ['key' => 'vehicle', 'label' => 'Vehicle / Product'],
            $showQuantity ? ['key' => 'quantity', 'label' => 'Qty'] : null,
            ['key' => 'amount', 'label' => 'Amount'],
            ['key' => 'status', 'label' => 'Status'],
            ['key' => 'method', 'label' => 'Method'],
            ['key' => 'information', 'label' => 'Payment Information'],
        ]));

        return $this->renderReport(
            'Sell Payment Report',
            'reports.sell-payment',
            'Payment status overview for sale records.',
            $statusSummary,
            [
                [
                    'title' => 'Sale Payment Details',
                    'columns' => $columns,
                    'rows' => $rows,
                    'empty' => 'No sale payment records are available for the selected period.',
                ],
            ],
            $filters,
            $activeLocation
        );
    }

    public function expense(Request $request)
    {
        $activeLocation = $this->getActiveLocation();
        $selectedLocationIds = $this->getSelectedLocationIds();

        if ($selectedLocationIds->isEmpty()) {
            return $this->missingLocationResponse();
        }

        $filters = $this->validatedDateFilters($request);

        $expensesQuery = Expense::query()
            ->whereIn('location_id', $selectedLocationIds->all())
            ->with(['location', 'user']);

        $this->applyDateRange($expensesQuery, 'expense_date', $filters['date_from'] ?? null, $filters['date_to'] ?? null);

        $expenses = $expensesQuery
            ->latest('expense_date')
            ->latest('id')
            ->get();

        $activeDays = $expenses
            ->map(fn (Expense $expense) => optional($expense->expense_date)->toDateString())
            ->filter()
            ->unique()
            ->count();

        $contributors = $expenses
            ->pluck('user_id')
            ->filter()
            ->unique()
            ->count();

        $latestDate = optional($expenses->first()?->expense_date)->format('d M Y') ?: 'N/A';

        $expenseRows = $expenses
            ->map(function (Expense $expense) {
                $preview = \Illuminate\Support\Str::limit(
                    preg_replace('/\s+/', ' ', trim((string) $expense->content)) ?: '',
                    140
                );

                return [
                    'date' => $expense->expense_date?->format('d M Y') ?: 'N/A',
                    'title' => $this->stackedCell(
                        $expense->title,
                        $expense->location?->display_name ?: 'Unknown branch'
                    ),
                    'notes' => $preview ?: 'No content',
                    'recorded_by' => $expense->user?->name ?: 'System',
                ];
            })
            ->values()
            ->all();

        return $this->renderReport(
            'Expense Report',
            'reports.expense',
            'Notepad-style branch expense entries for the selected date range.',
            [
                $this->summaryCard('Expense Notes', (string) $expenses->count(), 'Total notepad expense entries in the selected period.', 'primary', 'bi bi-journal-text'),
                $this->summaryCard('Active Days', (string) $activeDays, 'Unique dates with expense notes.', 'info', 'bi bi-calendar3'),
                $this->summaryCard('Contributors', (string) $contributors, 'Staff members who recorded expense notes.', 'success', 'bi bi-people'),
                $this->summaryCard('Latest Entry', $latestDate, 'Most recent expense note date.', 'warning', 'bi bi-clock-history'),
            ],
            [
                [
                    'title' => 'Expense Notes',
                    'columns' => [
                        ['key' => 'date', 'label' => 'Date'],
                        ['key' => 'title', 'label' => 'Title / Branch'],
                        ['key' => 'notes', 'label' => 'Notepad Content'],
                        ['key' => 'recorded_by', 'label' => 'Recorded By'],
                    ],
                    'rows' => $expenseRows,
                    'empty' => 'No expense notes are available for the selected period.',
                ],
            ],
            $filters,
            $activeLocation,
            'This report displays notepad expense entries recorded in the Expenses module.'
        );
    }

    public function activityLog(Request $request)
    {
        $activeLocation = $this->getActiveLocation();
        $selectedLocationIds = $this->getSelectedLocationIds();

        if ($selectedLocationIds->isEmpty()) {
            return $this->missingLocationResponse();
        }

        $filters = $this->validatedDateFilters($request);
        $showQuantity = $this->showQuantityFields();
        $selectedLocations = $this->getAccessibleLocations()
            ->filter(fn ($location) => $selectedLocationIds->contains($location->id));

        $activities = collect()
            ->merge(
                $this->purchaseQuery($selectedLocationIds->all(), $filters, 'updated_at')
                    ->with('vehicle')
                    ->get()
                    ->map(function (Purchase $purchase) use ($showQuantity) {
                        $details = 'Supplier/Owner: ' . $purchase->name
                            . ($showQuantity ? ' | Qty: ' . $purchase->quantity : '')
                            . ' | Purchase date: ' . ($purchase->purchasing_date?->format('d M Y') ?: 'N/A');

                        return $this->activityRow(
                            $purchase->updated_at,
                            'Purchases',
                            $this->modelAction($purchase),
                            $purchase->vehicle?->display_name ?: 'Unknown vehicle',
                            $details
                        );
                    })
            )
            ->merge(
                $this->sellQuery($selectedLocationIds->all(), $filters, 'updated_at')
                    ->with('vehicle', 'location')
                    ->get()
                    ->map(fn (Sell $sell) => $this->activityRow(
                        $sell->updated_at,
                        'Sales',
                        $this->modelAction($sell),
                        $sell->invoice_number,
                        'Customer: ' . $sell->name . ' | Vehicle: ' . ($sell->vehicle?->display_name ?: 'Unknown vehicle') . ' | Sale date: ' . ($sell->selling_date?->format('d M Y') ?: 'N/A')
                    ))
            )
            ->merge(
                Expense::query()
                    ->whereIn('location_id', $selectedLocationIds->all())
                    ->with('user')
                    ->when(true, function (Builder $query) use ($filters) {
                        $this->applyDateRange($query, 'updated_at', $filters['date_from'] ?? null, $filters['date_to'] ?? null);
                    })
                    ->get()
                    ->map(fn (Expense $expense) => $this->activityRow(
                        $expense->updated_at,
                        'Expenses',
                        $this->modelAction($expense),
                        $expense->title,
                        'Date: ' . ($expense->expense_date?->format('d M Y') ?: 'N/A') . ' | By: ' . ($expense->user?->name ?: 'System')
                    ))
            )
            ->merge(
                Brand::query()
                    ->when(true, function (Builder $query) use ($filters) {
                        $this->applyDateRange($query, 'updated_at', $filters['date_from'] ?? null, $filters['date_to'] ?? null);
                    })
                    ->get()
                    ->map(fn (Brand $brand) => $this->activityRow(
                        $brand->updated_at,
                        'Brands',
                        $this->modelAction($brand),
                        $brand->name,
                        'Brand master data updated.'
                    ))
            )
            ->merge(
                User::query()
                    ->with('roles')
                    ->where(function (Builder $query) use ($selectedLocationIds) {
                        $query
                            ->whereHas('locations', fn (Builder $locationQuery) => $locationQuery->whereIn('locations.id', $selectedLocationIds->all()))
                            ->orWhereIn('default_location_id', $selectedLocationIds->all())
                            ->orWhereHas('roles', fn (Builder $roleQuery) => $roleQuery->where('name', 'super-admin'));
                    })
                    ->when(true, function (Builder $query) use ($filters) {
                        $this->applyDateRange($query, 'updated_at', $filters['date_from'] ?? null, $filters['date_to'] ?? null);
                    })
                    ->get()
                    ->map(fn (User $user) => $this->activityRow(
                        $user->updated_at,
                        'Users',
                        $this->modelAction($user),
                        $user->name,
                        'Email: ' . $user->email . ' | Roles: ' . ($user->roles->pluck('name')->implode(', ') ?: 'No role')
                    ))
            )
            ->merge(
                $selectedLocations
                    ->filter(function ($location) use ($filters) {
                        $dateFrom = $filters['date_from'] ?? null;
                        $dateTo = $filters['date_to'] ?? null;

                        if (! $dateFrom && ! $dateTo) {
                            return true;
                        }

                        if (! $location->updated_at) {
                            return false;
                        }

                        if ($dateFrom && $location->updated_at->lt(Carbon::parse($dateFrom)->startOfDay())) {
                            return false;
                        }

                        if ($dateTo && $location->updated_at->gt(Carbon::parse($dateTo)->endOfDay())) {
                            return false;
                        }

                        return true;
                    })
                    ->map(fn ($location) => $this->activityRow(
                        $location->updated_at,
                        'Locations',
                        $this->modelAction($location),
                        $location->display_name,
                        ($location->is_active ? 'Active' : 'Inactive') . ' branch record updated.'
                    ))
            )
            ->sortByDesc('sort_timestamp')
            ->take(60)
            ->values();

        return $this->renderReport(
            'Activity Log',
            'reports.activity-log',
            'Derived recent activity timeline based on create and update timestamps across core modules.',
            [
                $this->summaryCard('Activity Entries', (string) $activities->count(), 'Recent activity entries currently shown.', 'primary', 'bi bi-clock-history'),
                $this->summaryCard('Purchase Events', (string) $activities->where('module', 'Purchases')->count(), 'Purchase create/update activity.', 'info', 'bi bi-bag-check'),
                $this->summaryCard('Sale Events', (string) $activities->where('module', 'Sales')->count(), 'Sale create/update activity.', 'success', 'bi bi-cash-stack'),
                $this->summaryCard('Catalog & Admin Events', (string) $activities->whereNotIn('module', ['Purchases', 'Sales'])->count(), 'Expense, user, brand, and location updates.', 'warning', 'bi bi-diagram-3'),
            ],
            [
                [
                    'title' => 'Recent Activity',
                    'columns' => [
                        ['key' => 'date_time', 'label' => 'Date / Time'],
                        ['key' => 'module', 'label' => 'Module'],
                        ['key' => 'action', 'label' => 'Action'],
                        ['key' => 'reference', 'label' => 'Reference'],
                        ['key' => 'details', 'label' => 'Details'],
                    ],
                    'rows' => $activities->map(fn (array $activity) => [
                        'date_time' => $activity['date_time'],
                        'module' => $activity['module'],
                        'action' => $activity['action'],
                        'reference' => $activity['reference'],
                        'details' => $activity['details'],
                    ])->all(),
                    'empty' => 'No activity entries are available for the selected period.',
                ],
            ],
            $filters,
            $activeLocation,
            'This is a derived report. It summarizes record timestamps and does not replace a dedicated audit trail.'
        );
    }

    private function validatedDateFilters(Request $request): array
    {
        return $request->validate([
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
        ]);
    }

    private function purchaseQuery(int|array $locationIds, array $filters, string $dateColumn = 'purchasing_date'): Builder
    {
        $query = Purchase::query()->whereIn('location_id', collect($locationIds)->map(fn ($id) => (int) $id)->filter()->all());
        $this->applyDateRange($query, $dateColumn, $filters['date_from'] ?? null, $filters['date_to'] ?? null);

        return $query;
    }

    private function sellQuery(int|array $locationIds, array $filters, string $dateColumn = 'selling_date'): Builder
    {
        $query = Sell::query()->whereIn('location_id', collect($locationIds)->map(fn ($id) => (int) $id)->filter()->all());
        $this->applyDateRange($query, $dateColumn, $filters['date_from'] ?? null, $filters['date_to'] ?? null);

        return $query;
    }

    private function applyDateRange(Builder $query, string $column, ?string $dateFrom, ?string $dateTo): void
    {
        if ($dateFrom) {
            $query->whereDate($column, '>=', $dateFrom);
        }

        if ($dateTo) {
            $query->whereDate($column, '<=', $dateTo);
        }
    }

    private function renderReport(
        string $title,
        string $routeName,
        string $description,
        array $summaryCards,
        array $sections,
        array $filters,
        $activeLocation,
        ?string $note = null,
        bool $showsDateFilters = true
    ) {
        return view('reports.show', [
            'businessSetting' => $this->getBusinessSetting(),
            'activeLocation' => $activeLocation,
            'reportTitle' => $title,
            'reportRouteName' => $routeName,
            'reportDescription' => $description,
            'reportNote' => $note,
            'summaryCards' => $summaryCards,
            'sections' => $sections,
            'dateFrom' => $filters['date_from'] ?? null,
            'dateTo' => $filters['date_to'] ?? null,
            'showsDateFilters' => $showsDateFilters,
        ]);
    }

    private function paymentSummaryCards(Collection $records, callable $amountResolver, callable $statusResolver, string $context): array
    {
        $paidCount = $records->filter(fn ($record) => $statusResolver($record) === 'paid')->count();
        $partialCount = $records->filter(fn ($record) => $statusResolver($record) === 'partial')->count();
        $unpaidCount = $records->filter(fn ($record) => $statusResolver($record) === 'unpaid' || blank($statusResolver($record)))->count();
        $totalAmount = (float) $records->sum(fn ($record) => $amountResolver($record));

        return [
            $this->summaryCard(ucfirst($context) . ' Records', (string) $records->count(), 'Total records in the selected period.', 'primary', 'bi bi-journal-text'),
            $this->summaryCard('Paid', (string) $paidCount, 'Records marked as fully paid.', 'success', 'bi bi-check-circle'),
            $this->summaryCard('Partial', (string) $partialCount, 'Records marked as partially paid.', 'warning', 'bi bi-hourglass-split'),
            $this->summaryCard('Unpaid', (string) $unpaidCount, 'Records marked as unpaid or not set.', 'danger', 'bi bi-x-circle'),
            $this->summaryCard('Total Amount', $this->money($totalAmount), 'Total amount across the selected records.', 'info', 'bi bi-cash-coin'),
        ];
    }

    private function modelAction($model): array
    {
        $isCreated = $model->created_at && $model->updated_at && $model->created_at->equalTo($model->updated_at);

        return $this->badgeCell($isCreated ? 'Created' : 'Updated', $isCreated ? 'text-bg-success' : 'text-bg-warning');
    }

    private function activityRow($timestamp, string $module, array $action, string $reference, string $details): array
    {
        return [
            'sort_timestamp' => optional($timestamp)->timestamp ?? 0,
            'date_time' => optional($timestamp)->format('d M Y h:i A') ?: 'N/A',
            'module' => $module,
            'action' => $action,
            'reference' => $reference,
            'details' => $details,
        ];
    }

    private function summaryCard(string $label, string $value, string $hint, string $color, string $icon): array
    {
        return compact('label', 'value', 'hint', 'color', 'icon');
    }

    private function money(float $amount): string
    {
        return ($this->getBusinessSetting()->currency_code ?: 'BDT') . ' ' . number_format($amount, 2);
    }

    private function badgeCell(string $value, string $class = 'text-bg-secondary'): array
    {
        return [
            'type' => 'badge',
            'value' => $value,
            'class' => $class,
        ];
    }

    private function stackedCell(string $primary, ?string $secondary = null): array
    {
        $html = '<div class="fw-semibold">' . e($primary) . '</div>';

        if ($secondary) {
            $html .= '<div class="small text-muted">' . e($secondary) . '</div>';
        }

        return [
            'type' => 'html',
            'value' => $html,
            'plain' => $primary,
        ];
    }

    private function formatDateString(string $date): string
    {
        return Carbon::parse($date)->format('d M Y');
    }
}
