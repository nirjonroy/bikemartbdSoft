@extends('layouts.admin')

@section('title', 'Dashboard | ' . config('app.name', 'BikeMart POS'))
@section('page_title', 'Dashboard')

@section('breadcrumbs')
    <li class="breadcrumb-item active">Dashboard</li>
@endsection

@php
    $currencyCode = $businessSetting->currency_code ?: 'BDT';
    $money = fn (float $amount) => $currencyCode . ' ' . number_format($amount, 2);
    $showQuantity = $businessSetting->show_quantity_fields ?? true;
    $dailyMaxAbs = max(array_map(fn ($value) => abs((float) $value), $dailySalesChart['values'])) ?: 1;
    $weeklyMaxAbs = max(array_map(fn ($value) => abs((float) $value), $weeklySalesChart['values'])) ?: 1;
    $trendingMetricValues = $showQuantity
        ? ($trendingItemsChart['values'] ?: [0])
        : array_map(fn ($item) => (float) ($item['revenue'] ?? 0), $trendingItemsChart['items']);
    $trendingMax = max($trendingMetricValues ?: [0]) ?: 1;
@endphp

@push('styles')
    <style>
        .analytics-hero {
            border: 0;
            overflow: hidden;
            background:
                radial-gradient(circle at top right, rgba(13, 110, 253, 0.18), transparent 32%),
                linear-gradient(135deg, #f8fbff 0%, #ffffff 45%, #f7fff9 100%);
        }

        .analytics-hero::before {
            content: "";
            position: absolute;
            inset: auto -10% -35% auto;
            width: 280px;
            height: 280px;
            border-radius: 50%;
            background: rgba(25, 135, 84, 0.08);
        }

        .analytics-eyebrow {
            display: inline-flex;
            align-items: center;
            gap: 0.4rem;
            padding: 0.35rem 0.7rem;
            border-radius: 999px;
            background: rgba(13, 110, 253, 0.09);
            color: #0d6efd;
            font-size: 0.75rem;
            font-weight: 700;
            letter-spacing: 0.08em;
            text-transform: uppercase;
        }

        .analytics-title {
            font-size: clamp(1.7rem, 2vw, 2.35rem);
            font-weight: 700;
            margin: 1rem 0 0.45rem;
        }

        .analytics-summary-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
            gap: 0.85rem;
        }

        .analytics-chip {
            padding: 0.9rem 1rem;
            border-radius: 1rem;
            background: rgba(255, 255, 255, 0.82);
            border: 1px solid rgba(13, 110, 253, 0.08);
            box-shadow: 0 10px 24px rgba(15, 23, 42, 0.04);
        }

        .analytics-chip span {
            display: block;
            color: #6c757d;
            font-size: 0.78rem;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            margin-bottom: 0.35rem;
        }

        .analytics-chip strong {
            font-size: 1.05rem;
            font-weight: 700;
        }

        .chart-card .card-header {
            align-items: flex-start;
            gap: 1rem;
        }

        .chart-title-wrap .chart-kicker {
            color: #6c757d;
            font-size: 0.78rem;
            text-transform: uppercase;
            letter-spacing: 0.06em;
            margin-bottom: 0.2rem;
        }

        .chart-subtitle {
            color: #6c757d;
            font-size: 0.92rem;
            margin: 0;
        }

        .balance-chart {
            display: flex;
            gap: 0.65rem;
            align-items: flex-end;
            min-height: 220px;
            padding-top: 0.5rem;
            overflow-x: auto;
        }

        .balance-column {
            min-width: 52px;
            flex: 1 0 0;
        }

        .balance-value {
            text-align: center;
            font-size: 0.72rem;
            font-weight: 700;
            margin-bottom: 0.4rem;
            white-space: nowrap;
        }

        .balance-track {
            height: 150px;
            border-radius: 0.85rem;
            background: #f8fafc;
            border: 1px solid rgba(15, 23, 42, 0.06);
            display: flex;
            align-items: flex-end;
            justify-content: center;
            padding: 0.5rem 0.25rem;
        }

        .balance-bar {
            width: 60%;
            min-width: 14px;
            max-width: 28px;
            border-radius: 0.45rem;
            background: linear-gradient(180deg, #0d6efd 0%, #60a5fa 100%);
        }

        .balance-bar.is-success {
            background: linear-gradient(180deg, #198754 0%, #34d399 100%);
        }

        .balance-label {
            text-align: center;
            color: #6c757d;
            font-size: 0.72rem;
            margin-top: 0.45rem;
            white-space: nowrap;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 0.75rem;
        }

        .stats-tile {
            padding: 0.75rem 0.85rem;
            border-radius: 0.85rem;
            background: #f8fafc;
            border: 1px solid rgba(15, 23, 42, 0.05);
        }

        .stats-tile span {
            display: block;
            font-size: 0.72rem;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: #6c757d;
            margin-bottom: 0.25rem;
        }

        .stats-tile strong {
            font-size: 0.95rem;
        }

        .signal-stack {
            display: flex;
            flex-direction: column;
            gap: 0.95rem;
        }

        .signal-row {
            padding: 0.85rem 1rem;
            border-radius: 0.9rem;
            background: #f8fafc;
            border: 1px solid rgba(15, 23, 42, 0.05);
        }

        .signal-meter {
            height: 8px;
            border-radius: 999px;
            background: #e2e8f0;
            overflow: hidden;
        }

        .signal-fill {
            display: block;
            height: 100%;
            border-radius: 999px;
        }

        .signal-fill.is-primary {
            background: linear-gradient(90deg, #0d6efd, #38bdf8);
        }

        .utility-card {
            background: linear-gradient(180deg, #ffffff 0%, #f8fbff 100%);
        }

        .action-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
            gap: 0.85rem;
        }

        .action-grid .btn {
            padding-block: 0.8rem;
        }

        .dashboard-note {
            color: #6c757d;
            font-size: 0.82rem;
        }
    </style>
@endpush

@section('content')
    <div class="row">
        <div class="col-lg-3 col-6">
            <div class="small-box text-bg-primary">
                <div class="inner">
                    <h3>{{ $staffCount }}</h3>
                    <p>Staff Accounts</p>
                </div>
                <i class="small-box-icon bi bi-people-fill"></i>
            </div>
        </div>

        <div class="col-lg-3 col-6">
            <div class="small-box text-bg-success">
                <div class="inner">
                    <h3>{{ $brandCount }}</h3>
                    <p>Brands</p>
                </div>
                <i class="small-box-icon bi bi-bookmark-star"></i>
            </div>
        </div>

        <div class="col-lg-3 col-6">
            <div class="small-box text-bg-info">
                <div class="inner">
                    <h3>{{ $purchaseCount }}</h3>
                    <p>Purchase Records</p>
                </div>
                <i class="small-box-icon bi bi-bag-check"></i>
            </div>
        </div>

        <div class="col-lg-3 col-6">
            <div class="small-box text-bg-warning">
                <div class="inner">
                    <h3>{{ $saleCount }}</h3>
                    <p>Sales Records</p>
                </div>
                <i class="small-box-icon bi bi-cash-stack"></i>
            </div>
        </div>
    </div>

    <div class="card analytics-hero shadow-sm position-relative mb-4">
        <div class="card-body position-relative">
            <div class="row g-4 align-items-center">
                <div class="col-xl-5">
                    <span class="analytics-eyebrow">
                        <i class="bi bi-activity"></i>
                        Performance cockpit
                    </span>
                    <h2 class="analytics-title">{{ $businessSetting->display_name }}</h2>
                    <p class="text-muted mb-0">
                        Daily and weekly sales activity for <strong>{{ $locationScopeLabel }}</strong>.
                    </p>
                </div>
                <div class="col-xl-7">
                    <div class="analytics-summary-grid">
                        <div class="analytics-chip">
                            <span>Today Sales</span>
                            <strong class="text-success">{{ $money($todaySales) }}</strong>
                        </div>
                        <div class="analytics-chip">
                            <span>This Week Sales</span>
                            <strong class="text-primary">{{ $money($currentWeekSales) }}</strong>
                        </div>
                        <div class="analytics-chip">
                            <span>Purchase Records</span>
                            <strong>{{ $purchaseCount }}</strong>
                        </div>
                        <div class="analytics-chip">
                            <span>Top Trending Item</span>
                            <strong>{{ $topTrendingItem }}</strong>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-3 mb-3">
        <div class="col-xl-8">
            <div class="card card-outline card-primary chart-card h-100">
                <div class="card-header d-flex justify-content-between">
                    <div class="chart-title-wrap">
                        <div class="chart-kicker">Last {{ count($dailySalesChart['labels']) }} Days</div>
                        <h3 class="card-title">Daily Sales</h3>
                        <p class="chart-subtitle">Daily sales revenue trend across the selected branch scope.</p>
                    </div>
                    @can('view purchase sale report')
                        <a href="{{ route('reports.purchase-sale') }}" class="btn btn-sm btn-outline-primary">Full Report</a>
                    @endcan
                </div>
                <div class="card-body">
                    <div class="balance-chart">
                        @foreach ($dailySalesChart['labels'] as $index => $label)
                            @php
                                $value = (float) $dailySalesChart['values'][$index];
                                $barHeight = max((int) round((abs($value) / $dailyMaxAbs) * 124), $value == 0.0 ? 0 : 8);
                            @endphp
                            <div class="balance-column">
                                <div class="balance-value text-primary">
                                    {{ $value == 0.0 ? '0' : number_format($value, 0) }}
                                </div>
                                <div class="balance-track">
                                    @if ($value > 0.0)
                                        <div class="balance-bar" style="height: {{ $barHeight }}px;"></div>
                                    @endif
                                </div>
                                <div class="balance-label">{{ $label }}</div>
                            </div>
                        @endforeach
                    </div>
                </div>
                <div class="card-footer">
                    <div class="stats-grid">
                        <div class="stats-tile">
                            <span>14-Day Sales</span>
                            <strong class="text-primary">{{ $money($dailySalesChart['net_total']) }}</strong>
                        </div>
                        <div class="stats-tile">
                            <span>Best Day</span>
                            <strong class="text-success">{{ $money($dailySalesChart['best_day_total']) }}</strong>
                        </div>
                        <div class="stats-tile">
                            <span>Active Sale Days</span>
                            <strong>{{ $dailySalesChart['active_days'] }} / {{ count($dailySalesChart['labels']) }}</strong>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-4">
            <div class="card card-outline card-success chart-card h-100">
                <div class="card-header d-flex justify-content-between">
                    <div class="chart-title-wrap">
                        <div class="chart-kicker">Last {{ count($weeklySalesChart['labels']) }} Weeks</div>
                        <h3 class="card-title">Weekly Sales</h3>
                        <p class="chart-subtitle">Weekly sales volume for quick momentum comparison.</p>
                    </div>
                </div>
                <div class="card-body">
                    <div class="balance-chart">
                        @foreach ($weeklySalesChart['labels'] as $index => $label)
                            @php
                                $value = (float) $weeklySalesChart['values'][$index];
                                $barHeight = max((int) round((abs($value) / $weeklyMaxAbs) * 124), $value == 0.0 ? 0 : 8);
                            @endphp
                            <div class="balance-column">
                                <div class="balance-value text-success">
                                    {{ $value == 0.0 ? '0' : number_format($value, 0) }}
                                </div>
                                <div class="balance-track">
                                    @if ($value > 0.0)
                                        <div class="balance-bar is-success" style="height: {{ $barHeight }}px;"></div>
                                    @endif
                                </div>
                                <div class="balance-label">{{ $label }}</div>
                            </div>
                        @endforeach
                    </div>
                </div>
                <div class="card-footer">
                    <div class="stats-grid">
                        <div class="stats-tile">
                            <span>This Week</span>
                            <strong class="text-success">{{ $money($weeklySalesChart['current_week_total']) }}</strong>
                        </div>
                        <div class="stats-tile">
                            <span>8-Week Total</span>
                            <strong class="text-primary">{{ $money($weeklySalesChart['net_total']) }}</strong>
                        </div>
                        <div class="stats-tile">
                            <span>Strongest Week</span>
                            <strong class="text-success">{{ $money($weeklySalesChart['strongest_week_total']) }}</strong>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-3 mb-3">
        <div class="col-12">
            <div class="card card-outline card-info chart-card h-100">
                <div class="card-header d-flex justify-content-between">
                    <div class="chart-title-wrap">
                        <div class="chart-kicker">Last 30 Days</div>
                        <h3 class="card-title">Trending Items</h3>
                        <p class="chart-subtitle">Top-performing vehicles/products in the selected branch scope.</p>
                    </div>
                    @can('view trending products report')
                        <a href="{{ route('reports.trending-products') }}" class="btn btn-sm btn-outline-info">View Ranking</a>
                    @endcan
                </div>
                <div class="card-body">
                    <div class="signal-stack">
                        @forelse ($trendingItemsChart['items'] as $item)
                            @php
                                $metric = $showQuantity ? (float) $item['sold_quantity'] : (float) $item['revenue'];
                                $width = max((int) round(($metric / $trendingMax) * 100), $metric > 0 ? 10 : 0);
                            @endphp
                            <div class="signal-row">
                                <div class="d-flex justify-content-between flex-wrap gap-2 mb-2">
                                    <div>
                                        <div class="fw-semibold">{{ $item['label'] }}</div>
                                        <div class="small text-muted">{{ $item['subtitle'] }}</div>
                                    </div>
                                    <div class="text-end">
                                        <div class="fw-semibold">
                                            @if ($showQuantity)
                                                {{ $item['sold_quantity'] }} sold
                                            @else
                                                {{ $item['sale_records'] }} sale(s)
                                            @endif
                                        </div>
                                        <div class="small text-muted">{{ $money($item['revenue']) }}</div>
                                    </div>
                                </div>
                                <div class="signal-meter">
                                    <span class="signal-fill is-primary" style="width: {{ $width }}%"></span>
                                </div>
                            </div>
                        @empty
                            <div class="text-muted">No sale data is available yet to determine trending items.</div>
                        @endforelse
                    </div>
                </div>
                <div class="card-footer">
                    <div class="stats-grid">
                        <div class="stats-tile">
                            <span>Top Item</span>
                            <strong>{{ $trendingItemsChart['top_item'] }}</strong>
                        </div>
                        <div class="stats-tile">
                            <span>{{ $showQuantity ? 'Sold Units in Chart' : 'Sale Records in Chart' }}</span>
                            <strong>{{ $showQuantity ? $trendingItemsChart['total_units'] : $trendingItemsChart['total_records'] }}</strong>
                        </div>
                        <div class="stats-tile">
                            <span>Scope</span>
                            <strong>{{ $locationScopeLabel }}</strong>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-3">
        <div class="col-xl-7">
            <div class="card card-outline card-success utility-card h-100">
                <div class="card-header">
                    <h3 class="card-title">Quick Actions</h3>
                </div>
                <div class="card-body">
                    <div class="action-grid">
                        @can('create purchases')
                            <a href="{{ route('purchases.create') }}" class="btn btn-outline-primary">
                                <i class="bi bi-bag-check me-1"></i>
                                Record Purchase
                            </a>
                        @endcan
                        @can('create sales')
                            <a href="{{ route('sells.create') }}" class="btn btn-outline-success">
                                <i class="bi bi-cash-stack me-1"></i>
                                Record Sale
                            </a>
                        @endcan
                        @can('create expenses')
                            <a href="{{ route('expenses.create') }}" class="btn btn-outline-warning">
                                <i class="bi bi-journal-text me-1"></i>
                                New Expense Note
                            </a>
                        @endcan
                        @can('view brands')
                            <a href="{{ route('brands.index') }}" class="btn btn-outline-secondary">
                                <i class="bi bi-bookmark-star me-1"></i>
                                Manage Brands
                            </a>
                        @endcan
                        @can('view purchase sale report')
                            <a href="{{ route('reports.purchase-sale') }}" class="btn btn-outline-info">
                                <i class="bi bi-bar-chart-line me-1"></i>
                                Purchase &amp; Sale Report
                            </a>
                        @endcan
                        @can('view monthly sell report')
                            <a href="{{ route('reports.monthly-sell') }}" class="btn btn-outline-primary">
                                <i class="bi bi-calendar-check me-1"></i>
                                Monthly Sell Report
                            </a>
                        @endcan
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-5">
            <div class="card card-outline card-primary h-100">
                <div class="card-header">
                    <h3 class="card-title">Business Pulse</h3>
                </div>
                <div class="card-body">
                    <div class="stats-grid">
                        <div class="stats-tile">
                            <span>Branch Scope</span>
                            <strong>{{ $locationScopeLabel }}</strong>
                        </div>
                        <div class="stats-tile">
                            <span>Purchases</span>
                            <strong>{{ $purchaseCount }}</strong>
                        </div>
                        <div class="stats-tile">
                            <span>Sales</span>
                            <strong>{{ $saleCount }}</strong>
                        </div>
                        <div class="stats-tile">
                            <span>Profile Completion</span>
                            <strong>{{ $profileCompletion }}%</strong>
                        </div>
                        <div class="stats-tile">
                            <span>Email</span>
                            <strong>{{ $businessSetting->email ?: 'Not set' }}</strong>
                        </div>
                        <div class="stats-tile">
                            <span>Phone</span>
                            <strong>{{ $businessSetting->phone ?: 'Not set' }}</strong>
                        </div>
                        <div class="stats-tile">
                            <span>Website</span>
                            <strong>{{ $businessSetting->website ?: 'Not set' }}</strong>
                        </div>
                        <div class="stats-tile">
                            <span>Currency / Timezone</span>
                            <strong>{{ $currencyCode }} / {{ $businessSetting->timezone ?: config('app.timezone') }}</strong>
                        </div>
                    </div>
                </div>
                <div class="card-footer d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <span class="dashboard-note">{{ $businessSetting->invoice_footer ?: 'Add invoice footer text from Business Information when needed.' }}</span>
                    @can('view business settings')
                        <a href="{{ route('business-settings.edit') }}" class="btn btn-primary btn-sm">
                            <i class="bi bi-pencil-square me-1"></i>
                            Update Business Information
                        </a>
                    @endcan
                </div>
            </div>
        </div>
    </div>
@endsection
