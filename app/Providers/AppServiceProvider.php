<?php

namespace App\Providers;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Blade が日付を文字列出力するため、既定の書式を日付のみにする
        Carbon::setToStringFormat('Y-m-d');
        Model::preventLazyLoading(! $this->app->isProduction());
    }
}
