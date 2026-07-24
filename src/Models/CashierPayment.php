<?php

namespace VnusWilliams\CashierKPay\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use VnusWilliams\CashierKPay\Enums\PaymentStatus;

/**
 * Tracks payments made through KPay for subscriptions.
 *
 * @property int $id
 * @property string $kpay_id
 * @property string $reference
 * @property string $status
 * @property float $amount
 * @property float|null $net_amount
 * @property float|null $fee_amount
 * @property string $currency
 * @property string $external_id
 * @property string|null $provider
 * @property string|null $phone_number
 * @property string|null $mode
 * @property string|null $gateway_url
 * @property bool $is_test
 * @property array|null $metadata
 * @property string|null $failure_reason
 * @property \Carbon\Carbon|null $completed_at
 * @property int|null $subscription_id
 * @property \Carbon\Carbon $created_at
 * @property \Carbon\Carbon $updated_at
 *
 * @property-read Subscription|null $subscription
 */
class CashierPayment extends Model
{
    protected $guarded = [];

    protected $casts = [
        'amount' => 'float',
        'net_amount' => 'float',
        'fee_amount' => 'float',
        'is_test' => 'bool',
        'metadata' => 'array',
        'completed_at' => 'datetime',
    ];

    /**
     * Get the status enum.
     */
    public function getStatusAttribute(): PaymentStatus
    {
        return PaymentStatus::from($this->attributes['status']);
    }

    /**
     * Get the subscription for this payment.
     */
    public function subscription(): BelongsTo
    {
        return $this->belongsTo(config('cashier-kpay.models.subscription', Subscription::class));
    }

    /**
     * Scope: completed payments.
     */
    public function scopeCompleted($query)
    {
        return $query->where('status', PaymentStatus::Completed);
    }

    /**
     * Scope: pending payments.
     */
    public function scopePending($query)
    {
        return $query->where('status', PaymentStatus::Pending);
    }

    /**
     * Scope: find by external ID.
     */
    public function scopeExternal($query, string $externalId)
    {
        return $query->where('external_id', $externalId);
    }
}
