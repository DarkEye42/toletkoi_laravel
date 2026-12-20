<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PaymentTransaction extends Model
{
    use HasFactory;

    public const CREATED = 'CREATED';

    public const PENDING = 'PENDING';

    public const PROCESSING = 'PROCESSING';

    public const SUCCESS = 'SUCCESS';

    public const FAILED = 'FAILED';

    public const CANCELLED = 'CANCELLED';

    public const REFUNDED = 'REFUNDED';

    public const PARTIALLY_REFUNDED = 'PARTIALLY_REFUNDED';

    public const TYPE_CREDIT = 'credit_purchase';

    public const TYPE_SUBSCRIPTION = 'subscription';

    public const TYPE_PROMOTION = 'promotion';

    public const TYPE_VERIFICATION = 'verification';

    public const TYPE_BOUNTY = 'bounty';

    protected $fillable = [
        'order_id',
        'user_id',
        'type',
        'gateway',
        'amount',
        'currency',
        'status',
        'gateway_transaction_id',
        'gateway_response',
        'ip_address',
        'description',
        'payable_type',
        'payable_id',
        'payment_method',
        'gateway_fee',
        'net_amount',
        'refunded_amount',
        'paid_at',
        'metadata',
        'failure_reason',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'gateway_response' => 'array',
        'gateway_fee' => 'decimal:2',
        'net_amount' => 'decimal:2',
        'refunded_amount' => 'decimal:2',
        'paid_at' => 'datetime',
        'metadata' => 'array',
    ];

    // Relationships
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function payable()
    {
        return $this->morphTo();
    }

    public function revenueEntry()
    {
        return $this->hasOne(RevenueEntry::class);
    }

    public function promotion()
    {
        return $this->hasOne(ListingPromotion::class);
    }

    // Scopes
    public function scopeCompleted($query)
    {
        return $query->whereIn('status', [self::SUCCESS, 'completed']);
    }

    public function scopePending($query)
    {
        return $query->whereIn('status', [self::PENDING, 'pending']);
    }

    public function scopeFailed($query)
    {
        return $query->whereIn('status', [self::FAILED, 'failed']);
    }

    // Helpers
    public function isCompleted()
    {
        return in_array($this->status, [self::SUCCESS, 'completed'], true);
    }

    public function isPending()
    {
        return in_array($this->status, [self::PENDING, 'pending'], true);
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            self::SUCCESS, 'completed' => 'Success',
            self::CREATED, self::PENDING, 'pending' => 'Pending',
            self::PROCESSING => 'Processing',
            self::FAILED, 'failed' => 'Failed',
            self::CANCELLED => 'Cancelled',
            self::REFUNDED => 'Refunded',
            self::PARTIALLY_REFUNDED => 'Partially Refunded',
            default => ucfirst(strtolower((string) $this->status)),
        };
    }

    public function statusBadgeClass(): string
    {
        return match ($this->status) {
            self::SUCCESS, 'completed' => 'badge-success',
            self::CREATED, self::PENDING, self::PROCESSING, 'pending' => 'badge-warning',
            self::FAILED, self::CANCELLED, 'failed' => 'badge-danger',
            self::REFUNDED, self::PARTIALLY_REFUNDED => 'badge-info',
            default => 'badge-secondary',
        };
    }

    public function generateOrderId()
    {
        return 'TLK-'.strtoupper(uniqid());
    }
}
