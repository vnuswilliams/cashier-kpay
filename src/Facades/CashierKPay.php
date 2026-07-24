<?php

namespace VnusWilliams\CashierKPay\Facades;

use Illuminate\Support\Facades\Facade;
use VnusWilliams\CashierKPay\CashierKPayManager;

/**
 * @see \VnusWilliams\CashierKPay\CashierKPayManager
 *
 * @method static \VnusWilliams\CashierKPay\Models\Subscription subscribeTo(\Illuminate\Database\Eloquent\Model $subscriber, \VnusWilliams\CashierKPay\Models\Plan|string $plan, ?\Carbon\CarbonInterface $expiration = null, bool $immediately = false, ?float $price = null, ?string $phoneNumber = null, ?string $provider = null)
 * @method static \VnusWilliams\CashierKPay\Models\Subscription switchTo(\Illuminate\Database\Eloquent\Model $subscriber, \VnusWilliams\CashierKPay\Models\Plan|string $plan, bool $immediately = false, ?float $price = null, ?string $phoneNumber = null, ?string $provider = null)
 * @method static \VnusWilliams\CashierKPay\Models\Subscription renew(\Illuminate\Database\Eloquent\Model $subscriber)
 * @method static \VnusWilliams\CashierKPay\Models\Subscription cancel(\Illuminate\Database\Eloquent\Model $subscriber)
 * @method static \VnusWilliams\CashierKPay\Models\Subscription suppress(\Illuminate\Database\Eloquent\Model $subscriber)
 * @method static bool hasActiveSubscription(\Illuminate\Database\Eloquent\Model $subscriber)
 * @method static ?\VnusWilliams\CashierKPay\Models\Plan currentPlan(\Illuminate\Database\Eloquent\Model $subscriber)
 * @method static ?\Carbon\CarbonInterface expiresAt(\Illuminate\Database\Eloquent\Model $subscriber)
 * @method static bool canConsume(\Illuminate\Database\Eloquent\Model $subscriber, string $slug, int $amount = 1)
 * @method static \VnusWilliams\CashierKPay\Models\SubscriptionUsage consume(\Illuminate\Database\Eloquent\Model $subscriber, string $slug, int $amount = 1)
 * @method static \VnusWilliams\CashierKPay\Models\SubscriptionUsage release(\Illuminate\Database\Eloquent\Model $subscriber, string $slug, int $amount = 1)
 * @method static int balance(\Illuminate\Database\Eloquent\Model $subscriber, string $slug)
 * @method static int totalCharges(\Illuminate\Database\Eloquent\Model $subscriber, string $slug)
 * @method static int usedCharges(\Illuminate\Database\Eloquent\Model $subscriber, string $slug)
 * @method static array initPayment(\VnusWilliams\CashierKPay\Models\Subscription $subscription, float $amount, ?string $phoneNumber = null, ?string $provider = null, ?\VnusWilliams\CashierKPay\Enums\PaymentMode $mode = null)
 * @method static \VnusWilliams\CashierKPay\Services\SubscriptionService subscriptions()
 * @method static \VnusWilliams\CashierKPay\Services\FeatureService features()
 * @method static \VnusWilliams\CashierKPay\Services\PaymentService payments()
 */
class CashierKPay extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return CashierKPayManager::class;
    }
}
