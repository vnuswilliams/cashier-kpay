@component('mail::message')

# {{ __('cashier-kpay::mails.subscription_expired.greeting') }}

@component('mail::panel')
{{ __('cashier-kpay::mails.subscription_expired.message', ['plan' => $plan->name]) }}
@endcomponent

@component('mail::table')
| {{ __('cashier-kpay::mails.subscription_expired.plan') }} | {{ __('cashier-kpay::mails.subscription_expired.status') }} | {{ __('cashier-kpay::mails.subscription_expired.expired_at') }} |
|:---:|:---:|:---:|
| {{ $plan->name }} | {{ __('cashier-kpay::mails.subscription_expired.status_expired') }} | {{ $subscription->ends_at ? $subscription->ends_at->format('d/m/Y') : '-' }} |
@endcomponent

{{ __('cashier-kpay::mails.subscription_expired.renew_message') }}

@endcomponent
