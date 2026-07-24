<?php

return [

    'payment_confirmed' => [
        'subject' => 'Payment Confirmed - :plan',
        'greeting' => 'Payment Confirmed!',
        'message' => 'Your payment for the :plan plan has been confirmed successfully.',
        'plan' => 'Plan',
        'amount' => 'Amount',
        'status' => 'Status',
        'status_active' => 'Active',
        'expires_at' => 'Expires At',
        'thanks' => 'Thank you for your payment!',
    ],

    'subscription_expiring' => [
        'subject' => 'Your :plan subscription expires in :days days',
        'greeting' => 'Subscription Expiring Soon',
        'message' => 'Your :plan subscription will expire in :days days.',
        'plan' => 'Plan',
        'days' => 'days',
        'days_remaining' => 'Days Remaining',
        'expires_at' => 'Expires At',
        'renew_message' => 'Please renew your subscription to continue enjoying our services.',
    ],

    'subscription_expired' => [
        'subject' => 'Your :plan subscription has expired',
        'greeting' => 'Subscription Expired',
        'message' => 'Your :plan subscription has expired.',
        'plan' => 'Plan',
        'status' => 'Status',
        'status_expired' => 'Expired',
        'expired_at' => 'Expired At',
        'renew_message' => 'Please renew your subscription to continue enjoying our services.',
    ],

    'footer' => 'This email was sent by CashierKPay.',

];
