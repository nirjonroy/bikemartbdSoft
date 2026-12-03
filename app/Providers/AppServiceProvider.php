<?php

namespace App\Providers;

use App\Models\BusinessSetting;
use App\Support\LocationManager;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register()
    {
        //
    }

    public function boot()
    {
        Paginator::useBootstrapFive();

        $businessSetting = null;

        if (Schema::hasTable('business_settings')) {
            $businessSetting = BusinessSetting::query()->first();

            if ($businessSetting && filled($businessSetting->timezone) && in_array($businessSetting->timezone, timezone_identifiers_list(), true)) {
                config(['app.timezone' => $businessSetting->timezone]);
                date_default_timezone_set($businessSetting->timezone);
            }
        }

        View::composer('*', function ($view) {
            $sharedBusinessSetting = new BusinessSetting([
                'business_name' => config('app.name', 'BikeMart POS'),
                'email' => 'admin@bikemartbd.com',
                'currency_code' => 'BDT',
                'timezone' => config('app.timezone', 'UTC'),
                'show_quantity_fields' => true,
            ]);

            if (Schema::hasTable('business_settings')) {
                $sharedBusinessSetting = BusinessSetting::query()->first() ?? $sharedBusinessSetting;
            }

            if (filled($sharedBusinessSetting->timezone) && in_array($sharedBusinessSetting->timezone, timezone_identifiers_list(), true)) {
                config(['app.timezone' => $sharedBusinessSetting->timezone]);
                date_default_timezone_set($sharedBusinessSetting->timezone);
            }

            $view->with('businessSetting', $sharedBusinessSetting);

            if (! Auth::check()) {
                $view->with('activeLocation', null);
                $view->with('accessibleLocations', collect());
                $view->with('allLocationsMode', false);
                $view->with('locationScopeLabel', 'No location selected');

                return;
            }

            $locationManager = app(LocationManager::class);

            $view->with('activeLocation', $locationManager->activeLocation());
            $view->with('accessibleLocations', $locationManager->accessibleLocations());
            $view->with('allLocationsMode', $locationManager->isAllLocationsMode());
            $view->with('locationScopeLabel', $locationManager->selectionLabel());
        });
    }
}
