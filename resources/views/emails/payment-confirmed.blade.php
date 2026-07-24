@component('mail::message')

# {{ __('cashier-kpay::mails.payment_confirmed.greeting') }}

{{ __('cashier-kpay::mails.payment_confirmed.message', ['plan' => $plan->name]) }}

@component('mail::panel')
**{{ __('cashier-kpay::mails.payment_confirmed.plan') }}:** {{ $plan->name }}
**{{ __('cashier-kpay::mails.payment_confirmed.amount') }}:** {{ number_format($subscription->price, 2) }}
**{{ __('cashier-kpay::mails.payment_confirmed.status') }}:** {{ __('cashier-kpay::mails.payment_confirmed.status_active') }}
@if($subscription->ends_at)
**{{ __('cashier-kpay::mails.payment_confirmed.expires_at') }}:** {{ $subscription->ends_at->format('d/m/Y') }}
@endif
@endcomponent

{{ __('cashier-kpay::mails.payment_confirmed.thanks') }}

@endcomponent
