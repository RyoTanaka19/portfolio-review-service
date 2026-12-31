<?php

namespace App\Providers;

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Vite;
use Illuminate\Support\Facades\URL;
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
        Vite::prefetch(concurrency: 3);

        // URLの番号は、データベースで扱える大きさの数字だけにする（それ以外は「ページが見つかりません」）
        foreach (['portfolio', 'user', 'review', 'reviewId'] as $name) {
            Route::pattern($name, '[0-9]{1,18}');
        }
    }
}
