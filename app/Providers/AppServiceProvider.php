<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\View;
use App\Models\Setting;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        View::composer('layouts.admin', function ($view): void {
            $centre = Setting::query()->where('key', 'centre_information')->first()?->value ?? [];
            $view->with('centreName', $centre['name'] ?? config('app.name'));
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
