<?php

namespace App\Providers;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\View;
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
        // ナビゲーションの未読通知バッジ用に、ログインユーザーの未読通知を先に読み込む
        View::composer('layouts.navigation', fn () => Auth::user()?->loadMissing('unreadNotifications'));
        Model::preventLazyLoading(! $this->app->isProduction());
    }
}
