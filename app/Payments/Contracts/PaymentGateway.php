<?php

namespace App\Payments\Contracts;

use App\Models\PaymentTransaction;
use App\Payments\PaymentCallbackResult;
use App\Payments\PaymentInitiation;
use Illuminate\Http\Request;

interface PaymentGateway
{
    public function key(): string;

    public function isAvailable(): bool;

    public function initiate(PaymentTransaction $transaction): PaymentInitiation;

    public function verifyCallback(Request $request): PaymentCallbackResult;
}
