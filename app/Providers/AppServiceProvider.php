<?php

namespace App\Providers;

use App\Services\BookService;
use App\Services\FineService;
use App\Services\NotificationService;
use App\Services\SubscriptionService;
use App\Services\TransactionService;
use App\Services\UserService;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(BookService::class);
        $this->app->singleton(UserService::class);
        $this->app->singleton(SubscriptionService::class);
        $this->app->singleton(FineService::class);
        $this->app->singleton(NotificationService::class);
        $this->app->singleton(TransactionService::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
