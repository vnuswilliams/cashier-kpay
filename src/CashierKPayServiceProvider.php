<?php

namespace VnusWilliams\CashierKPay;

use Illuminate\Support\ServiceProvider;
use VnusWilliams\CashierKPay\Console\Commands\CheckExpiring;
use VnusWilliams\CashierKPay\Http\Middleware\CheckCashierSubscription;
use VnusWilliams\CashierKPay\Services\FeatureService;
use VnusWilliams\CashierKPay\Services\PaymentService;
use VnusWilliams\CashierKPay\Services\SubscriptionService;

class CashierKPayServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__ . '/../config/cashier-kpay.php', 'cashier-kpay');

        $this->app->singleton(SubscriptionService::class);
        $this->app->singleton(FeatureService::class);
        $this->app->singleton(PaymentService::class);

        $this->app->singleton(CashierKPayManager::class, function ($app) {
            return new CashierKPayManager(
                $app->make(SubscriptionService::class),
                $app->make(FeatureService::class),
                $app->make(PaymentService::class),
            );
        });
    }

    public function boot(): void
    {
        $this->publishes([
            __DIR__ . '/../config/cashier-kpay.php' => config_path('cashier-kpay.php'),
        ], 'cashier-kpay-config');

        $this->publishes([
            __DIR__ . '/../database/migrations' => database_path('migrations'),
        ], 'cashier-kpay-migrations');

        $this->publishes([
            __DIR__ . '/../resources/views' => resource_path('views/vendor/cashier-kpay'),
        ], 'cashier-kpay-views');

        $this->publishes([
            __DIR__ . '/../resources/lang' => lang_path('vendor/cashier-kpay'),
        ], 'cashier-kpay-lang');

        $this->loadMigrationsFrom(__DIR__ . '/../database/migrations');

        $this->loadViewsFrom(__DIR__ . '/../resources/views', 'cashier-kpay');

        $this->loadTranslationsFrom(__DIR__ . '/../resources/lang', 'cashier-kpay');

        $this->registerMiddleware();

        $this->registerCommands();
    }

    private function registerMiddleware(): void
    {
        $alias = config('cashier-kpay.middleware.alias', 'cashier.subscribed');

        $router = $this->app->make(\Illuminate\Routing\Router::class);
        $router->aliasMiddleware($alias, CheckCashierSubscription::class);
    }

    private function registerCommands(): void
    {
        if ($this->app->runningInConsole()) {
            $this->commands([
                CheckExpiring::class,
            ]);
        }
    }
}
