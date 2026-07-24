<?php

namespace VnusWilliams\CashierKPay\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use VnusWilliams\CashierKPay\Enums\SubscriptionStatus;
use VnusWilliams\CashierKPay\Mail\SubscriptionExpiringMail;
use VnusWilliams\CashierKPay\Mail\SubscriptionExpiredMail;
use VnusWilliams\CashierKPay\Models\Subscription;
use VnusWilliams\CashierKPay\Services\SubscriptionService;
use Illuminate\Support\Facades\Mail;

/**
 * Job that checks subscriptions approaching expiration
 * and sends reminder/expiration emails.
 */
class CheckExpiringSubscriptions implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public function __construct()
    {
        $this->queue = config('cashier-kpay.queue.queue', 'cashier-kpay');
        $this->connection = config('cashier-kpay.queue.connection');
    }

    /**
     * Execute the job.
     */
    public function handle(SubscriptionService $subscriptionService): void
    {
        $this->handleExpiringSubscriptions();
        $this->handleExpiredSubscriptions();
        $this->handleAutoRenewal();
    }

    /**
     * Send reminder emails for subscriptions about to expire.
     */
    private function handleExpiringSubscriptions(): void
    {
        if (! config('cashier-kpay.features.reminder_emails', true)) {
            return;
        }

        $reminderDays = config('cashier-kpay.reminder_days', [7, 3, 1]);

        $subscriptions = Subscription::where('status', SubscriptionStatus::Active)
            ->whereNotNull('ends_at')
            ->where('ends_at', '>', now())
            ->get();

        foreach ($subscriptions as $subscription) {
            $daysRemaining = (int) now()->diffInDays($subscription->ends_at, false);

            foreach ($reminderDays as $days) {
                if ($daysRemaining <= $days && $daysRemaining > 0) {
                    $this->sendReminderEmail($subscription, $daysRemaining);
                    break;
                }
            }
        }
    }

    /**
     * Send expiration emails and handle expired subscriptions.
     */
    private function handleExpiredSubscriptions(): void
    {
        if (! config('cashier-kpay.features.expiration_emails', true)) {
            return;
        }

        $expiredSubscriptions = Subscription::where('status', SubscriptionStatus::Active)
            ->whereNotNull('ends_at')
            ->where('ends_at', '<=', now())
            ->get();

        foreach ($expiredSubscriptions as $subscription) {
            $subscriptionService = app(SubscriptionService::class);
            $subscriptionService->transitionToGraceIfNeeded($subscription);

            if ($subscription->status === SubscriptionStatus::Expired || $subscription->status === SubscriptionStatus::OnGracePeriod) {
                Mail::to($subscription->subscriber)->send(
                    new SubscriptionExpiredMail($subscription)
                );
            }
        }
    }

    /**
     * Handle auto-renewal for expired subscriptions.
     */
    private function handleAutoRenewal(): void
    {
        if (! config('cashier-kpay.features.auto_renew_ussd', false)) {
            return;
        }

        $expiredSubscriptions = Subscription::where('status', SubscriptionStatus::Expired)
            ->whereNotNull('phone_number')
            ->whereNotNull('provider')
            ->get();

        foreach ($expiredSubscriptions as $subscription) {
            $paymentService = app(\VnusWilliams\CashierKPay\Services\PaymentService::class);
            $paymentService->autoRenewPayment($subscription);
        }
    }

    /**
     * Send a reminder email.
     */
    private function sendReminderEmail(Subscription $subscription, int $daysRemaining): void
    {
        $lastSent = cache()->get("cashier_reminder_{$subscription->id}_{$daysRemaining}");

        if ($lastSent) {
            return;
        }

        Mail::to($subscription->subscriber)->send(
            new SubscriptionExpiringMail($subscription, $daysRemaining)
        );

        cache()->put("cashier_reminder_{$subscription->id}_{$daysRemaining}", true, now()->addHours(24));
    }
}
