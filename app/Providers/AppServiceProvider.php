<?php

namespace App\Providers;

use App\Models\Category;
use App\Models\Setting;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     *
     * @return void
     */
    public function register()
    {
        //
    }

    /**
     * Bootstrap any application services.
     *
     * @return void
     */
    public function boot()
    {
        // The header and the footer read the site settings and the category
        // menu, and every page hands them over. The error pages are rendered by
        // the framework with no controller behind them, so they get the same
        // data here: a page that cannot find what was asked for should still
        // look like the site, with its logo and its menu.
        View::composer(['front.inc.header', 'front.inc.footer', 'errors.404'], function ($view) {
            $data = $view->getData();

            if (! array_key_exists('Category', $data)) {
                $view->with('Category', Category::select('id', 'name')->get());
            }

            if (! array_key_exists('set', $data)) {
                // An empty row rather than null: the header reads its columns
                // directly, and an error page must not fail to draw because the
                // site settings were never filled in.
                $view->with('set', Setting::first() ?: new Setting());
            }
        });
    }
}
