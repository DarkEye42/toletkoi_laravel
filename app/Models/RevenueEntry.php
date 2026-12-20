<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class RevenueEntry extends Model
{
    use HasFactory;

    public const CREDIT = 'credit';

    public const SUBSCRIPTION = 'subscription';

    public const PROMOTION = 'promotion';

    public const VERIFICATION = 'verification';

    public const BOUNTY = 'bounty';

    protected $fillable = [
        'payment_transaction_id',
        'user_id',
        'source',
        'gross_amount',
        'gateway_fee',
        'refund_amount',
        'net_amount',
        'currency',
        'recognized_at',
        'metadata',
    ];

    protected $casts = [
        'gross_amount' => 'decimal:2',
        'gateway_fee' => 'decimal:2',
        'refund_amount' => 'decimal:2',
        'net_amount' => 'decimal:2',
        'recognized_at' => 'datetime',
        'metadata' => 'array',
    ];

    public function paymentTransaction()
    {
        return $this->belongsTo(PaymentTransaction::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
