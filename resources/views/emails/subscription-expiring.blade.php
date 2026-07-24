@component('mail::message')

# {{ __('cashier-kpay::mails.subscription_expiring.greeting') }}

@component('mail::panel')
{{ __('cashier-kpay::mails.subscription_expiring.message', ['plan' => $plan->name, 'days' => $daysRemaining]) }}
@endcomponent

@component('mail::table')
| {{ __('cashier-kpay::mails.subscription_expiring.plan') }} | {{ __('cashier-kpay::mails.subscription_expiring.days_remaining') }} | {{ __('cashier-kpay::mails.subscription_expiring.expires_at') }} |
|:---:|:---:|:---:|
| {{ $plan->name }} | {{ $daysRemaining }} {{ __('cashier-kpay::mails.subscription_expiring.days') }} | {{ $subscription->ends_at ? $subscription->ends_at->format('d/m/Y') : '-' }} |
@endcomponent

{{ __('cashier-kpay::mails.subscription_expiring.renew_message') }}

@endcomponent
