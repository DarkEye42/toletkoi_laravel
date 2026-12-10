<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class RentPayment extends Model
{
    use HasFactory;

    protected $fillable = [
        'rental_agreement_id',
        'tenant_id',
        'landlord_id',
        'amount',
        'status',
        'due_date',
        'paid_at',
        'payment_method',
        'transaction_id',
        'notes',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'due_date' => 'date',
        'paid_at' => 'datetime',
    ];

    // Relationships
    public function agreement()
    {
        return $this->belongsTo(RentalAgreement::class, 'rental_agreement_id');
    }

    public function tenant()
    {
        return $this->belongsTo(User::class, 'tenant_id');
    }

    public function landlord()
    {
        return $this->belongsTo(User::class, 'landlord_id');
    }

    // Scopes
    public function scopePending($query)
    {
        return $query->where('status', 'pending');
    }

    public function scopePaid($query)
    {
        return $query->where('status', 'paid');
    }

    public function scopeOverdue($query)
    {
        return $query->where(function ($query) {
            $query->where('status', 'late')
                ->orWhere(function ($query) {
                    $query->where('status', 'pending')
                        ->where('due_date', '<', now()->toDateString());
                });
        });
    }

    // Helpers
    public function isOverdue()
    {
        return $this->status === 'pending' && $this->due_date->isPast();
    }

    public function daysUntilDue()
    {
        if ($this->status !== 'pending') {
            return null;
        }

        return max(0, (int) now()->diffInDays($this->due_date, false));
    }
}
