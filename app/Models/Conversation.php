<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Conversation extends Model
{
    use HasFactory;

    protected $fillable = [
        'listing_id',
        'participant_one_id',
        'participant_two_id',
        'last_message_at',
    ];

    protected $casts = [
        'last_message_at' => 'datetime',
    ];

    public function listing()
    {
        return $this->belongsTo(Listing::class);
    }

    public function userOne()
    {
        return $this->belongsTo(User::class, 'participant_one_id');
    }

    public function userTwo()
    {
        return $this->belongsTo(User::class, 'participant_two_id');
    }

    public function messages()
    {
        return $this->hasMany(Message::class);
    }

    public function latestMessage()
    {
        return $this->hasOne(Message::class)->latestOfMany();
    }

    public function scopeForUser(Builder $query, User $user): Builder
    {
        return $query->where(function (Builder $query) use ($user) {
            $query->where('participant_one_id', $user->id)
                ->orWhere('participant_two_id', $user->id);
        });
    }

    public function includesUser(User $user): bool
    {
        return in_array($user->id, [$this->participant_one_id, $this->participant_two_id], true);
    }

    public function otherParticipant(User $user): ?User
    {
        if ($this->participant_one_id === $user->id) {
            return $this->userTwo;
        }

        if ($this->participant_two_id === $user->id) {
            return $this->userOne;
        }

        return null;
    }
}
