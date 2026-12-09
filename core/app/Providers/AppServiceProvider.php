<?php

namespace App\Providers;

use App\Models\Category;
use App\Support\SqlQueryProfiler;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function boot()
    {
        if (config('performance.sql_profile_enabled')) {
            $profiler = new SqlQueryProfiler();
            $this->app->instance(SqlQueryProfiler::class, $profiler);
            DB::listen(function ($event) use ($profiler) {
                $profiler->record($event);
            });
            $this->app->terminating([$profiler, 'writeReport']);
        }

        Paginator::useBootstrap();

        $setting = Cache::remember('site_settings', 3600, function () {
            return DB::table('settings')->find(1);
        });

        $extraSettings = Cache::remember('extra_settings', 3600, function () {
            return DB::table('extra_settings')->find(1);
        });

        $menus = Cache::remember('global_menus', 3600, function () {
            return DB::table('menus')->find(1);
        });

        $defaultLanguage = Cache::remember('default_language', 3600, function () {
            return DB::table('languages')->where('is_default', 1)->first();
        });

        $websiteLanguages = Cache::remember('website_languages', 3600, function () {
            return DB::table('languages')->whereType('Website')->get();
        });

        $currencies = Cache::remember('site_currencies', 3600, function () {
            return DB::table('currencies')->get();
        });

        $headerCategories = Cache::remember('header_categories', 3600, function () {
            return DB::table('categories')->whereStatus(1)->get();
        });

        $menuCategories = Cache::remember('menu_categories', 3600, function () {
            return Category::with(['subcategory.childcategory'])
                ->whereStatus(1)
                ->whereNotNull('photo')
                ->where('photo', '!=', '')
                ->orderBy('serial', 'asc')
                ->take(8)
                ->get();
        });

        $headerPages = Cache::remember('header_pages', 3600, function () {
            return DB::table('pages')->where(function ($query) {
                $query->wherePos(0)->orWhere('pos', 2);
            })->get();
        });

        $footerPages = Cache::remember('footer_pages', 3600, function () {
            return DB::table('pages')->where(function ($query) {
                $query->wherePos(2)->orWhere('pos', 1);
            })->get();
        });

        $freeShipping = Cache::remember('free_shipping_service', 3600, function () {
            return DB::table('shipping_services')
                ->whereStatus(1)
                ->whereIsCondition(1)
                ->first();
        });

        $checkoutCountries = Cache::remember('checkout_countries', 3600, function () {
            return DB::table('countries')
                ->whereIn('name', ['United States', 'Canada'])
                ->orderByRaw("FIELD(name, 'United States', 'Canada')")
                ->get();
        });

        $checkoutStates = Cache::remember('checkout_states', 3600, function () {
            return DB::table('states')->whereStatus(1)->get();
        });

        $checkoutShippingServices = Cache::remember('checkout_shipping_services', 3600, function () {
            return DB::table('shipping_services')->whereStatus(1)->get();
        });

        $checkoutPaymentGateways = Cache::remember('checkout_payment_gateways', 3600, function () {
            return DB::table('payment_settings')->whereStatus(1)->get();
        });

        View::share([
            'setting' => $setting,
            'extra_settings' => $extraSettings,
            'menus' => $menus,
            'default_language' => $defaultLanguage,
            'website_languages' => $websiteLanguages,
            'site_currencies' => $currencies,
            'header_categories' => $headerCategories,
            'menu_categories' => $menuCategories,
            'header_pages' => $headerPages,
            'footer_pages' => $footerPages,
            'free_shipping' => $freeShipping,
            'checkout_countries' => $checkoutCountries,
            'checkout_states' => $checkoutStates,
            'checkout_shipping_services' => $checkoutShippingServices,
            'checkout_payment_gateways' => $checkoutPaymentGateways,
        ]);

        if (!session()->has('popup')) {
            View::share('visit', 1);
        }

        session()->put('popup', 1);
    }

    public function register()
    {
    }
}
