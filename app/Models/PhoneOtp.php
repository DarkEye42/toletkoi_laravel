<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PhoneOtp extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'phone',
        'code',
        'expires_at',
        'used_at',
        'last_sent_at',
    ];

    public $timestamps = false;
}
