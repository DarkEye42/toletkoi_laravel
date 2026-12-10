<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class RentalAgreement extends Model
{
    use HasFactory;

    protected $fillable = [
        'listing_id',
        'tenant_id',
        'landlord_id',
        'status',
        'monthly_rent',
        'security_deposit',
        'start_date',
        'end_date',
        'terms',
        'document_path',
    ];

    protected $casts = [
        'monthly_rent' => 'decimal:2',
        'security_deposit' => 'decimal:2',
        'start_date' => 'date',
        'end_date' => 'date',
    ];

    // Relationships
    public function listing()
    {
        return $this->belongsTo(Listing::class);
    }

    public function tenant()
    {
        return $this->belongsTo(User::class, 'tenant_id');
    }

    public function landlord()
    {
        return $this->belongsTo(User::class, 'landlord_id');
    }

    public function rentPayments()
    {
        return $this->hasMany(RentPayment::class, 'rental_agreement_id');
    }

    // Scopes
    public function scopeActive($query)
    {
        return $query->where('status', 'active')
            ->where(function ($query) {
                $query->whereNull('end_date')
                    ->orWhere('end_date', '>=', now()->toDateString());
            });
    }

    public function scopeExpired($query)
    {
        return $query->where('end_date', '<', now()->toDateString());
    }

    // Helpers
    public function isActive()
    {
        return $this->status === 'active'
            && ($this->end_date === null || $this->end_date->isFuture() || $this->end_date->isToday());
    }

    public function monthsRemaining()
    {
        if (! $this->end_date) {
            return null;
        }

        return max(0, (int) now()->diffInMonths($this->end_date, false));
    }
}
