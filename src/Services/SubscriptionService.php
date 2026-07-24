<?php

namespace VnusWilliams\CashierKPay\Services;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use VnusWilliams\CashierKPay\Enums\PaymentMode;
use VnusWilliams\CashierKPay\Enums\SubscriptionStatus;
use VnusWilliams\CashierKPay\Events\SubscriptionActivated;
use VnusWilliams\CashierKPay\Events\SubscriptionCreated;
use VnusWilliams\CashierKPay\Events\SubscriptionSwitched;
use VnusWilliams\CashierKPay\Exceptions\InvalidPlanException;
use VnusWilliams\CashierKPay\Exceptions\SubscriptionNotFoundException;
use VnusWilliams\CashierKPay\Models\CashierPayment;
use VnusWilliams\CashierKPay\Models\Plan;
use VnusWilliams\CashierKPay\Models\Subscription;

/**
 * Service responsible for managing subscription lifecycle.
 */
class SubscriptionService
{
    public function __construct(
        private PaymentService $paymentService,
    ) {}

    /**
     * Subscribe a subscriber to a plan by initiating a payment.
     *
     * No subscription record is created until the payment is confirmed via webhook.
     *
     * @param  Model  $subscriber
     * @param  Plan|string  $plan
     * @param  float|null  $price
     * @param  string|null  $phoneNumber
     * @param  string|null  $provider
     * @param  PaymentMode|null  $mode
     *
     * @return RedirectResponse|array  RedirectResponse for Gateway mode, array for USSD
     */
    public function subscribeTo(
        Model $subscriber,
        Plan|string $plan,
        ?float $price = null,
        ?string $phoneNumber = null,
        ?string $provider = null,
        ?PaymentMode $mode = null,
    ): RedirectResponse|array {
        $plan = $this->resolvePlan($plan);

        $existing = $this->getActiveSubscriptionOrNull($subscriber);

        if ($existing && $existing->hasAccess()) {
            return $this->switchTo(
                $subscriber,
                $plan,
                price: $price,
                phoneNumber: $phoneNumber,
                provider: $provider,
                mode: $mode,
            );
        }

        $metadata = $this->buildSubscriptionMetadata(
            subscriber: $subscriber,
            plan: $plan,
            price: $price,
            phoneNumber: $phoneNumber,
            provider: $provider,
            type: 'new_subscription',
        );

        $amount = $metadata['price'];

        $paymentResponse = $this->paymentService->initPayment(
            amount: $amount,
            metadata: $metadata,
            phoneNumber: $phoneNumber,
            provider: $provider,
            mode: $mode,
        );

        $effectiveMode = $mode ?? PaymentMode::from(config('cashier-kpay.payment_mode', 'ussd'));

        if ($effectiveMode === PaymentMode::Gateway && isset($paymentResponse['gatewayUrl'])) {
            return redirect($paymentResponse['gatewayUrl']);
        }

        return $paymentResponse;
    }

    /**
     * Subscribe via USSD mode explicitly.
     *
     * @return array Payment response data
     */
    public function subscribeViaUssd(
        Model $subscriber,
        Plan|string $plan,
        string $phoneNumber,
        string $provider,
        ?float $price = null,
    ): array {
        return $this->subscribeTo(
            $subscriber,
            $plan,
            price: $price,
            phoneNumber: $phoneNumber,
            provider: $provider,
            mode: PaymentMode::USSD,
        );
    }

    /**
     * Switch the subscriber to a new plan by initiating a payment.
     *
     * The old subscription stays active until the new payment is confirmed.
     *
     * @param  Model  $subscriber
     * @param  Plan|string  $plan
     * @param  float|null  $price
     * @param  string|null  $phoneNumber
     * @param  string|null  $provider
     * @param  PaymentMode|null  $mode
     *
     * @return RedirectResponse|array
     */
    public function switchTo(
        Model $subscriber,
        Plan|string $plan,
        ?float $price = null,
        ?string $phoneNumber = null,
        ?string $provider = null,
        ?PaymentMode $mode = null,
    ): RedirectResponse|array {
        $plan = $this->resolvePlan($plan);

        $oldSubscription = $this->getActiveSubscription($subscriber);

        $proratedPrice = $price ?? $this->calculateProratedPrice($oldSubscription, $plan);

        $metadata = $this->buildSubscriptionMetadata(
            subscriber: $subscriber,
            plan: $plan,
            price: $proratedPrice,
            phoneNumber: $phoneNumber,
            provider: $provider,
            type: 'switch',
            oldSubscriptionId: $oldSubscription->id,
        );

        $paymentResponse = $this->paymentService->initPayment(
            amount: $proratedPrice,
            metadata: $metadata,
            phoneNumber: $phoneNumber,
            provider: $provider,
            mode: $mode,
        );

        $effectiveMode = $mode ?? PaymentMode::from(config('cashier-kpay.payment_mode', 'ussd'));

        if ($effectiveMode === PaymentMode::Gateway && isset($paymentResponse['gatewayUrl'])) {
            return redirect($paymentResponse['gatewayUrl']);
        }

        return $paymentResponse;
    }

    /**
     * Calculate the prorated price for a plan switch.
     */
    public function calculateProratedPrice(Subscription $oldSubscription, Plan $newPlan): float
    {
        if (! config('cashier-kpay.features.prorated_switch', true)) {
            return $newPlan->price;
        }

        $oldPlan = $oldSubscription->plan;

        if ($oldPlan->isPermanent() || $oldSubscription->ends_at === null) {
            return $newPlan->price;
        }

        $now = now();
        $totalDays = $oldSubscription->starts_at->diffInDays($oldSubscription->ends_at) ?: 1;
        $remainingDays = max(1, $now->diffInDays($oldSubscription->ends_at));

        if ($totalDays <= 0) {
            return $newPlan->price;
        }

        $oldPlanDailyRate = $oldPlan->price / $totalDays;
        $creditFromOldPlan = $oldPlanDailyRate * $remainingDays;

        $proratedPrice = max(0, $newPlan->price - $creditFromOldPlan);

        return round($proratedPrice, config('cashier-kpay.price.scale', 2));
    }

    /**
     * Activate a subscription from a completed payment.
     *
     * This is called by PaymentService when a payment is confirmed.
     * It creates the subscription, handles switch logic, and activates it.
     */
    public function activateSubscriptionFromPayment(CashierPayment $payment, array $metadata): Subscription
    {
        $type = $metadata['type'] ?? 'new_subscription';

        if ($type === 'switch' && isset($metadata['old_subscription_id'])) {
            $oldSubscription = Subscription::find($metadata['old_subscription_id']);
            if ($oldSubscription && ! $oldSubscription->isSuppressed()) {
                if ($oldSubscription->isCanceled()) {
                    $oldSubscription->suppress();
                } else {
                    $oldSubscription->cancel();
                    $oldSubscription->suppress();
                }
            }
        }

        $subscription = $this->createSubscriptionFromMetadata($metadata);

        $subscription->update([
            'kpay_payment_id' => $payment->kpay_id,
            'status' => SubscriptionStatus::Active,
        ]);

        SubscriptionActivated::dispatch($subscription);

        if ($type === 'switch' && isset($metadata['old_subscription_id']) && $oldSubscription ?? null) {
            SubscriptionSwitched::dispatch($oldSubscription, $subscription);
        }

        return $subscription;
    }

    /**
     * Create a subscription record from metadata.
     */
    public function createSubscriptionFromMetadata(array $metadata): Subscription
    {
        $subscriberType = $metadata['subscriber_type'];
        $subscriberId = $metadata['subscriber_id'];

        $trialEndsAt = isset($metadata['trial_ends_at']) ? $this->parseCarbon($metadata['trial_ends_at']) : null;
        $startsAt = $this->parseCarbon($metadata['starts_at']);
        $endsAt = isset($metadata['ends_at']) ? $this->parseCarbon($metadata['ends_at']) : null;
        $graceEndsAt = isset($metadata['grace_ends_at']) ? $this->parseCarbon($metadata['grace_ends_at']) : null;

        $subscription = Subscription::create([
            'subscriber_type' => $subscriberType,
            'subscriber_id' => $subscriberId,
            'plan_id' => $metadata['plan_id'],
            'price' => $metadata['price'],
            'original_price' => $metadata['original_price'] ?? $metadata['price'],
            'status' => SubscriptionStatus::Active,
            'phone_number' => $metadata['phone_number'] ?? null,
            'provider' => $metadata['provider'] ?? null,
            'trial_ends_at' => $trialEndsAt,
            'starts_at' => $startsAt,
            'ends_at' => $endsAt,
            'grace_ends_at' => $graceEndsAt,
        ]);

        SubscriptionCreated::dispatch($subscription);

        return $subscription;
    }

    /**
     * Renew the subscriber's subscription.
     */
    public function renew(Model $subscriber): Subscription
    {
        $subscription = $this->getActiveSubscription($subscriber);
        $subscription->renew();

        return $subscription;
    }

    /**
     * Cancel the subscriber's subscription.
     */
    public function cancel(Model $subscriber): Subscription
    {
        $subscription = $this->getActiveSubscription($subscriber);
        $subscription->cancel();

        return $subscription;
    }

    /**
     * Suppress the subscriber's subscription (immediate expiration).
     */
    public function suppress(Model $subscriber): Subscription
    {
        $subscription = $this->getActiveSubscription($subscriber);
        $subscription->suppress();

        return $subscription;
    }

    /**
     * Check if the subscriber has an active subscription.
     */
    public function hasActiveSubscription(Model $subscriber): bool
    {
        $subscription = $subscriber->subscription();

        return $subscription !== null && $subscription->hasAccess();
    }

    /**
     * Get the current plan for the subscriber.
     */
    public function currentPlan(Model $subscriber): ?Plan
    {
        $subscription = $subscriber->subscription();

        if ($subscription && $subscription->hasAccess()) {
            return $subscription->plan;
        }

        return null;
    }

    /**
     * Get the subscription expiration date.
     */
    public function expiresAt(Model $subscriber): ?\Carbon\CarbonInterface
    {
        $subscription = $subscriber->subscription();

        return $subscription?->ends_at;
    }

    /**
     * Transition subscription to grace period if needed (for artisan command).
     */
    public function transitionToGraceIfNeeded(Subscription $subscription): void
    {
        if ($subscription->status !== SubscriptionStatus::Active) {
            return;
        }

        if ($subscription->ends_at === null || $subscription->ends_at->isFuture()) {
            return;
        }

        if ($subscription->plan->hasGrace()) {
            $subscription->update([
                'status' => SubscriptionStatus::OnGracePeriod,
                'grace_ends_at' => now()->addDays($subscription->plan->grace_days),
            ]);

            \VnusWilliams\CashierKPay\Events\SubscriptionEnteredGracePeriod::dispatch($subscription);
        } else {
            $subscription->suppress();
        }
    }

    /**
     * Resolve a plan from a slug or Plan instance.
     */
    public function resolvePlan(Plan|string $plan): Plan
    {
        if ($plan instanceof Plan) {
            return $plan;
        }

        $model = config('cashier-kpay.models.plan', Plan::class);

        return $model::where('slug', $plan)
            ->where('is_active', true)
            ->first() ?? throw InvalidPlanException::missing($plan);
    }

    /**
     * Build subscription metadata for payment.
     *
     * @return array<string, mixed>
     */
    private function buildSubscriptionMetadata(
        Model $subscriber,
        Plan $plan,
        ?float $price,
        ?string $phoneNumber,
        ?string $provider,
        string $type = 'new_subscription',
        ?int $oldSubscriptionId = null,
    ): array {
        $resolvedPrice = $price ?? $plan->price;
        $trialEndsAt = $plan->hasTrial() ? now()->addDays($plan->trial_days) : null;
        $startsAt = now();
        $endsAt = $plan->expiresAt($startsAt);
        $graceEndsAt = ($plan->hasGrace() && $endsAt)
            ? (clone $endsAt)->addDays($plan->grace_days)
            : null;

        return [
            'type' => $type,
            'subscriber_type' => get_class($subscriber),
            'subscriber_id' => (string) $subscriber->getKey(),
            'plan_id' => $plan->id,
            'price' => $resolvedPrice,
            'original_price' => $resolvedPrice,
            'phone_number' => $phoneNumber,
            'provider' => $provider,
            'starts_at' => $startsAt->toIso8601String(),
            'ends_at' => $endsAt?->toIso8601String(),
            'trial_ends_at' => $trialEndsAt?->toIso8601String(),
            'grace_ends_at' => $graceEndsAt?->toIso8601String(),
            'old_subscription_id' => $oldSubscriptionId,
        ];
    }

    /**
     * Get the active subscription for a subscriber (nullable).
     */
    private function getActiveSubscriptionOrNull(Model $subscriber): ?Subscription
    {
        return $subscriber->subscription();
    }

    /**
     * Get the active subscription for a subscriber.
     *
     * @throws SubscriptionNotFoundException
     */
    private function getActiveSubscription(Model $subscriber): Subscription
    {
        $subscription = $subscriber->subscription();

        if (! $subscription) {
            throw SubscriptionNotFoundException::make($subscriber);
        }

        return $subscription;
    }

    /**
     * Parse a date string into a Carbon instance.
     */
    private function parseCarbon(string $date): \Carbon\Carbon
    {
        return \Carbon\Carbon::parse($date);
    }
}
