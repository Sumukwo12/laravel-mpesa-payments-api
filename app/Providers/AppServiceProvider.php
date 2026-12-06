<?php

namespace App\Providers;

use App\Services\Mpesa\DarajaClient;
use App\Services\Mpesa\FakeDarajaClient;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(DarajaClient::class, fn () => config('mpesa.simulate')
            ? new FakeDarajaClient
            : new DarajaClient(config('mpesa')));
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
