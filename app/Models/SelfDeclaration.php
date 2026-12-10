<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class SelfDeclaration extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'document_path',
        'status',
        'rejection_reason',
        'reviewed_by',
    ];

    protected $casts = [
        'status' => 'string',
    ];

    protected static function booted(): void
    {
        static::creating(function ($model) {
            $model->status = $model->status ?? 'pending';
        });
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function scopeReviewed($query)
    {
        return $query->where('status', '!=', 'pending');
    }

    public function approve(string $reason, int $reviewerId): void
    {
        DB::transaction(function () use ($reviewerId) {
            $this->update([
                'status' => 'approved',
                'rejection_reason' => null,
                'reviewed_by' => $reviewerId,
                'reviewed_at' => now(),
            ]);
        });
    }

    public function reject(string $reason, int $reviewerId): void
    {
        DB::transaction(function () use ($reason, $reviewerId) {
            $this->update([
                'status' => 'rejected',
                'rejection_reason' => $reason,
                'reviewed_by' => $reviewerId,
                'reviewed_at' => now(),
            ]);
        });
    }
}
