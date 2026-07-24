<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Models
    |--------------------------------------------------------------------------
    |
    | Customize the Eloquent models used by CashierKPay.
    |
    */

    'models' => [
        'plan' => VnusWilliams\CashierKPay\Models\Plan::class,
        'plan_feature' => VnusWilliams\CashierKPay\Models\PlanFeature::class,
        'subscription' => VnusWilliams\CashierKPay\Models\Subscription::class,
        'subscription_usage' => VnusWilliams\CashierKPay\Models\SubscriptionUsage::class,
    ],

    /*
    |--------------------------------------------------------------------------
    | Database Tables
    |--------------------------------------------------------------------------
    |
    | Customize the database table names used by CashierKPay.
    |
    */

    'tables' => [
        'plans' => 'plans',
        'plan_features' => 'plan_features',
        'subscriptions' => 'subscriptions',
        'subscription_usages' => 'subscription_usages',
    ],

    /*
    |--------------------------------------------------------------------------
    | Subscriber Key Type
    |--------------------------------------------------------------------------
    |
    | The type of the subscriber key: 'id', 'uuid', or 'ulid'.
    |
    */

    'subscriber_key_type' => env('CASHIER_SUBSCRIBER_KEY_TYPE', 'id'),

    /*
    |--------------------------------------------------------------------------
    | Price Configuration
    |--------------------------------------------------------------------------
    |
    | Precision and scale for price decimal columns.
    |
    */

    'price' => [
        'precision' => 12,
        'scale' => 2,
    ],

    /*
    |--------------------------------------------------------------------------
    | Grace Period
    |--------------------------------------------------------------------------
    |
    | Default grace period in days if the plan has none.
    |
    */

    'grace_days' => 0,

    /*
    |--------------------------------------------------------------------------
    | KPay Configuration
    |--------------------------------------------------------------------------
    |
    | Configuration for KPay payment integration.
    |
    */

    'kpay' => [
        'api_key' => env('KPAY_API_KEY'),
        'secret_key' => env('KPAY_SECRET_KEY'),
        'base_url' => env('KPAY_BASE_URL', 'https://admin.kpay.site'),
        'timeout' => env('KPAY_TIMEOUT', 30),
        'webhook_secret' => env('KPAY_WEBHOOK_SECRET'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Payment Mode
    |--------------------------------------------------------------------------
    |
    | Default payment mode: 'ussd' or 'gateway'.
    |
    */

    'payment_mode' => env('CASHIER_PAYMENT_MODE', 'ussd'),

    /*
    |--------------------------------------------------------------------------
    | Features
    |--------------------------------------------------------------------------
    |
    | Enable or disable package features.
    |
    */

    'features' => [
        'reminder_emails' => env('CASHIER_REMINDER_EMAILS', true),
        'expiration_emails' => env('CASHIER_EXPIRATION_EMAILS', true),
        'payment_confirmation_emails' => env('CASHIER_PAYMENT_CONFIRMATION_EMAILS', true),
        'auto_renew_ussd' => env('CASHIER_AUTO_RENEW_USSD', false),
        'prorated_switch' => env('CASHIER_PRORATED_SWITCH', true),
    ],

    /*
    |--------------------------------------------------------------------------
    | Reminder Thresholds
    |--------------------------------------------------------------------------
    |
    | Days before expiration to send reminder emails.
    |
    */

    'reminder_days' => [7, 3, 1],

    /*
    |--------------------------------------------------------------------------
    | Middleware
    |--------------------------------------------------------------------------
    |
    | The middleware alias for the subscription check.
    |
    */

    'middleware' => [
        'alias' => 'cashier.subscribed',
    ],

    /*
    |--------------------------------------------------------------------------
    | Queue
    |--------------------------------------------------------------------------
    |
    | Queue configuration for jobs.
    |
    */

    'queue' => [
        'connection' => env('CASHIER_QUEUE_CONNECTION'),
        'queue' => env('CASHIER_QUEUE_NAME', 'cashier-kpay'),
    ],

];
