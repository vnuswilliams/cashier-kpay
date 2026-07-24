<?php

namespace VnusWilliams\CashierKPay\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use VnusWilliams\CashierKPay\Enums\PaymentMode;
use VnusWilliams\CashierKPay\Enums\PaymentStatus;
use VnusWilliams\CashierKPay\Events\PaymentCompleted;
use VnusWilliams\CashierKPay\Events\PaymentFailed;
use VnusWilliams\CashierKPay\Exceptions\PaymentInitializationException;
use VnusWilliams\CashierKPay\Models\CashierPayment;
use VnusWilliams\CashierKPay\Models\Subscription;

/**
 * Service responsible for handling KPay payment initialization and status tracking.
 */
class PaymentService
{
    public function __construct(
        private SubscriptionService $subscriptionService,
    ) {}

    /**
     * Initialize a payment for a subscription intent.
     *
     * @param  float  $amount
     * @param  array  $metadata  Subscription metadata to store and send to KPay
     * @param  string|null  $phoneNumber
     * @param  string|null  $provider
     * @param  PaymentMode|null  $mode
     *
     * @return array{id: string, reference: string, gateway_url?: string, status: string}
     */
    public function initPayment(
        float $amount,
        array $metadata,
        ?string $phoneNumber = null,
        ?string $provider = null,
        ?PaymentMode $mode = null,
    ): array {
        $mode = $mode ?? PaymentMode::from(config('cashier-kpay.payment_mode', 'ussd'));

        $externalId = 'sub_' . ($metadata['subscriber_type'] ?? '') . '_' . ($metadata['subscriber_id'] ?? '') . '_' . Str::random(8);

        $payload = [
            'amount' => $amount,
            'externalId' => $externalId,
            'metadata' => $metadata,
        ];

        if ($mode === PaymentMode::USSD) {
            if (! $phoneNumber || ! $provider) {
                throw PaymentInitializationException::make('Phone number and provider are required for USSD mode.');
            }

            $payload['provider'] = $provider;
            $payload['phoneNumber'] = $phoneNumber;
        } else {
            $payload['returnUrl'] = config('cashier-kpay.kpay.return_url', url('/cashier/kpay/return'));
            $payload['cancelUrl'] = config('cashier-kpay.kpay.cancel_url', url('/cashier/kpay/cancel'));
        }

        $response = $this->makeRequest('POST', '/api/v1/payments/init', $payload);

        CashierPayment::create([
            'kpay_id' => $response['id'],
            'reference' => $response['reference'],
            'status' => $response['status'] ?? PaymentStatus::Pending->value,
            'amount' => $amount,
            'net_amount' => $response['netAmount'] ?? null,
            'fee_amount' => $response['feeAmount'] ?? null,
            'currency' => $response['currency'] ?? 'XAF',
            'external_id' => $externalId,
            'provider' => $provider,
            'phone_number' => $phoneNumber,
            'mode' => $mode->value,
            'gateway_url' => $response['gatewayUrl'] ?? null,
            'is_test' => $response['isTest'] ?? false,
            'metadata' => $metadata,
            'subscription_id' => null,
        ]);

        return $response;
    }

    /**
     * Get the status of a payment from KPay.
     */
    public function getPaymentStatus(string $kpayId): array
    {
        return $this->makeRequest('GET', "/api/v1/payments/{$kpayId}");
    }

    /**
     * Handle a completed payment from webhook.
     *
     * Creates the subscription from payment metadata, activates it,
     * and handles switch logic if applicable.
     */
    public function handleCompletedPayment(string $kpayId, array $webhookData): void
    {
        $payment = CashierPayment::where('kpay_id', $kpayId)->first();

        if (! $payment) {
            return;
        }

        $payment->update([
            'status' => PaymentStatus::Completed->value,
            'completed_at' => $webhookData['completedAt'] ?? now(),
            'net_amount' => $webhookData['netAmount'] ?? $payment->net_amount,
            'fee_amount' => $webhookData['feeAmount'] ?? $payment->fee_amount,
        ]);

        $metadata = $payment->metadata;

        if ($metadata && ! $payment->subscription_id) {
            $subscription = $this->subscriptionService->activateSubscriptionFromPayment($payment, $metadata);

            $payment->update([
                'subscription_id' => $subscription->id,
            ]);
        }

        PaymentCompleted::dispatch($payment);
    }

    /**
     * Handle a failed payment from webhook.
     */
    public function handleFailedPayment(string $kpayId, array $webhookData): void
    {
        $payment = CashierPayment::where('kpay_id', $kpayId)->first();

        if (! $payment) {
            return;
        }

        $payment->update([
            'status' => PaymentStatus::Failed->value,
            'failure_reason' => $webhookData['failureReason'] ?? 'Unknown',
        ]);

        PaymentFailed::dispatch($payment);
    }

    /**
     * Handle a cancelled payment from webhook.
     */
    public function handleCancelledPayment(string $kpayId, array $webhookData): void
    {
        $payment = CashierPayment::where('kpay_id', $kpayId)->first();

        if (! $payment) {
            return;
        }

        $payment->update([
            'status' => PaymentStatus::Cancelled->value,
            'failure_reason' => $webhookData['failureReason'] ?? 'Cancelled by user',
        ]);

        PaymentFailed::dispatch($payment);
    }

    /**
     * Initiate an auto-renewal payment via USSD.
     */
    public function autoRenewPayment(Subscription $subscription): ?array
    {
        if (! config('cashier-kpay.features.auto_renew_ussd', false)) {
            return null;
        }

        $phoneNumber = $subscription->phone_number;
        $provider = $subscription->provider;

        if (! $phoneNumber || ! $provider) {
            return null;
        }

        $metadata = [
            'type' => 'renewal',
            'subscriber_type' => $subscription->subscriber_type,
            'subscriber_id' => $subscription->subscriber_id,
            'plan_id' => $subscription->plan_id,
            'price' => $subscription->price,
            'original_price' => $subscription->original_price,
            'phone_number' => $phoneNumber,
            'provider' => $provider,
            'starts_at' => now()->toIso8601String(),
            'ends_at' => $subscription->plan->expiresAt(now())->toIso8601String(),
            'trial_ends_at' => null,
            'grace_ends_at' => $subscription->plan->hasGrace()
                ? $subscription->plan->expiresAt(now())->addDays($subscription->plan->grace_days)->toIso8601String()
                : null,
            'old_subscription_id' => null,
        ];

        return $this->initPayment(
            amount: $subscription->price,
            metadata: $metadata,
            phoneNumber: $phoneNumber,
            provider: $provider,
            mode: PaymentMode::USSD,
        );
    }

    /**
     * Make an HTTP request to the KPay API.
     */
    private function makeRequest(string $method, string $endpoint, array $data = []): array
    {
        $baseUrl = config('cashier-kpay.kpay.base_url', 'https://admin.kpay.site');
        $apiKey = config('cashier-kpay.kpay.api_key');
        $secretKey = config('cashier-kpay.kpay.secret_key');
        $timeout = config('cashier-kpay.kpay.timeout', 30);

        $headers = [
            'X-API-Key' => $apiKey,
            'X-Secret-Key' => $secretKey,
            'Content-Type' => 'application/json',
        ];

        $url = $baseUrl . $endpoint;

        $response = match ($method) {
            'GET' => Http::timeout($timeout)
                ->withHeaders($headers)
                ->get($url),
            'POST' => Http::timeout($timeout)
                ->withHeaders($headers)
                ->post($url, $data),
            default => throw new \InvalidArgumentException("Unsupported HTTP method: {$method}"),
        };

        if (! $response->successful()) {
            $error = $response->json('message', 'Unknown error');
            throw PaymentInitializationException::make($error);
        }

        return $response->json();
    }
}
