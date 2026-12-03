<?php

namespace App\Http\Controllers;

use App\Models\Brand;
use App\Models\Purchase;
use App\Models\PurchaseModifyingCost;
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
                    'net_flow' => $this->money($saleTotal - $purchaseTotal),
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
            ['key' => 'net_flow', 'label' => 'Net Flow'],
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

        $expenses = PurchaseModifyingCost::query()
            ->with(['purchase.vehicle.brand'])
            ->whereHas('purchase', function (Builder $query) use ($selectedLocationIds, $filters) {
                $query->whereIn('location_id', $selectedLocationIds->all());
                $this->applyDateRange($query, 'purchasing_date', $filters['date_from'] ?? null, $filters['date_to'] ?? null);
            })
            ->get()
            ->filter(fn (PurchaseModifyingCost $expense) => $expense->purchase !== null)
            ->values();

        $reasonSummary = $expenses
            ->groupBy(fn (PurchaseModifyingCost $expense) => $expense->reason ?: 'Unspecified')
            ->map(function (Collection $rows, string $reason) {
                $totalAmount = (float) $rows->sum('cost');

                return [
                    'reason' => $reason,
                    'entries' => $rows->count(),
                    'amount' => $this->money($totalAmount),
                    'amount_raw' => $totalAmount,
                ];
            })
            ->sortByDesc('amount_raw')
            ->values()
            ->all();

        $expenseDetails = $expenses
            ->sortByDesc(fn (PurchaseModifyingCost $expense) => [(optional($expense->purchase?->purchasing_date)?->timestamp ?? 0), $expense->id])
            ->map(fn (PurchaseModifyingCost $expense) => [
                'date' => optional($expense->purchase?->purchasing_date)->format('d M Y') ?: 'N/A',
                'reason' => $expense->reason ?: 'Unspecified',
                'vehicle' => $this->stackedCell(
                    $expense->purchase?->vehicle?->display_name ?: 'Unknown vehicle',
                    $expense->purchase?->vehicle?->brand?->name ?: 'No brand'
                ),
                'supplier' => $expense->purchase?->name ?: 'Unknown supplier',
                'amount' => $this->money((float) $expense->cost),
            ])
            ->values()
            ->all();

        return $this->renderReport(
            'Expense Report',
            'reports.expense',
            'Expense report based on purchase modifying costs.',
            [
                $this->summaryCard('Expense Entries', (string) $expenses->count(), 'Number of modifying cost entries in the selected period.', 'primary', 'bi bi-receipt-cutoff'),
                $this->summaryCard('Total Expenses', $this->money((float) $expenses->sum('cost')), 'Total modifying cost amount.', 'danger', 'bi bi-cash'),
                $this->summaryCard('Expense Reasons', (string) count($reasonSummary), 'Unique expense reasons in the selected period.', 'warning', 'bi bi-tags'),
                $this->summaryCard('Average Entry', $this->money($expenses->count() > 0 ? (float) $expenses->avg('cost') : 0), 'Average cost per expense entry.', 'info', 'bi bi-calculator'),
            ],
            [
                [
                    'title' => 'Expense by Reason',
                    'columns' => [
                        ['key' => 'reason', 'label' => 'Reason'],
                        ['key' => 'entries', 'label' => 'Entries'],
                        ['key' => 'amount', 'label' => 'Amount'],
                    ],
                    'rows' => $reasonSummary,
                    'empty' => 'No expense reasons are available for the selected period.',
                ],
                [
                    'title' => 'Expense Details',
                    'columns' => [
                        ['key' => 'date', 'label' => 'Date'],
                        ['key' => 'reason', 'label' => 'Reason'],
                        ['key' => 'vehicle', 'label' => 'Vehicle / Product'],
                        ['key' => 'supplier', 'label' => 'Supplier / Owner'],
                        ['key' => 'amount', 'label' => 'Amount'],
                    ],
                    'rows' => $expenseDetails,
                    'empty' => 'No expense details are available for the selected period.',
                ],
            ],
            $filters,
            $activeLocation,
            'This report currently uses modifying costs from purchase records as branch expenses.'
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
                Vehicle::query()
                    ->with(['brand'])
                    ->when(true, function (Builder $query) use ($filters) {
                        $this->applyDateRange($query, 'updated_at', $filters['date_from'] ?? null, $filters['date_to'] ?? null);
                    })
                    ->get()
                    ->map(fn (Vehicle $vehicle) => $this->activityRow(
                        $vehicle->updated_at,
                        'Vehicles',
                        $this->modelAction($vehicle),
                        $vehicle->display_name,
                        $vehicle->brand?->name ?: 'No brand'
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
                $this->summaryCard('Catalog & Admin Events', (string) $activities->whereNotIn('module', ['Purchases', 'Sales'])->count(), 'Vehicle, user, brand, and location updates.', 'warning', 'bi bi-diagram-3'),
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
