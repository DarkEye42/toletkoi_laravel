<?php

namespace App\Payments\Gateways;

use App\Exceptions\InvalidPaymentCallbackException;
use App\Models\PaymentTransaction;
use App\Payments\Contracts\PaymentGateway;
use App\Payments\PaymentCallbackResult;
use App\Payments\PaymentInitiation;
use Illuminate\Http\Request;

class SslCommerzGateway implements PaymentGateway
{
    public function key(): string
    {
        return 'sslcommerz';
    }

    public function isAvailable(): bool
    {
        $config = config('payments.gateways.sslcommerz', []);

        if (! ($config['enabled'] ?? false)
            || blank($config['store_id'] ?? null)
            || blank($config['store_password'] ?? null)) {
            return false;
        }

        if (app()->environment('production')) {
            return (bool) ($config['verified'] ?? false)
                && ! (bool) ($config['sandbox'] ?? true);
        }

        return true;
    }

    public function initiate(PaymentTransaction $transaction): PaymentInitiation
    {
        if (! $this->isAvailable()) {
            throw new InvalidPaymentCallbackException('SSLCommerz is not configured.');
        }

        $user = $transaction->user;
        $callback = route('payments.callback.post', ['gateway' => $this->key()]);

        return new PaymentInitiation(
            PaymentInitiation::FORM,
            $this->endpoint(),
            null,
            [
                'store_id' => config('payments.gateways.sslcommerz.store_id'),
                'store_passwd' => config('payments.gateways.sslcommerz.store_password'),
                'total_amount' => (float) $transaction->amount,
                'currency' => $transaction->currency,
                'tran_id' => $transaction->order_id,
                'success_url' => $callback,
                'fail_url' => $callback,
                'cancel_url' => $callback,
                'ipn_url' => $callback,
                'cus_name' => $user?->name ?? 'ToletKoi User',
                'cus_email' => $user?->email ?? 'noreply@toletkoi.com',
                'cus_phone' => $user?->phone ?? '01700000000',
                'cus_add1' => 'Dhaka',
                'cus_city' => 'Dhaka',
                'cus_country' => 'Bangladesh',
                'product_name' => $transaction->description ?? 'ToletKoi purchase',
                'product_category' => 'Digital',
                'product_profile' => 'non-physical-goods',
                'shipping_method' => 'NO',
                'num_of_item' => 1,
            ],
        );
    }

    public function verifyCallback(Request $request): PaymentCallbackResult
    {
        $orderId = (string) $request->input('tran_id', '');
        if ($orderId === '') {
            throw new InvalidPaymentCallbackException('Missing SSLCommerz transaction id.');
        }

        $this->verifySignature($request);

        $status = strtoupper((string) $request->input('status', ''));
        $mapped = match ($status) {
            'VALID', 'VALIDATED', 'AUTHENTICATED', 'SUCCESS' => PaymentTransaction::SUCCESS,
            'FAILED' => PaymentTransaction::FAILED,
            'CANCELLED' => PaymentTransaction::CANCELLED,
            default => throw new InvalidPaymentCallbackException('Unsupported SSLCommerz status.'),
        };

        return new PaymentCallbackResult(
            $orderId,
            $mapped,
            $request->input('val_id') ?: $request->input('bank_tran_id'),
            $request->all(),
            $request->input('error'),
        );
    }

    protected function verifySignature(Request $request): void
    {
        $verifySign = (string) $request->input('verify_sign', '');
        $valId = (string) $request->input('val_id', '');

        if ($verifySign === '' || $valId === '') {
            throw new InvalidPaymentCallbackException('Missing SSLCommerz signature.');
        }

        $expected = md5(implode('|', [
            (string) $request->input('verify_key', ''),
            $valId,
            (string) config('payments.gateways.sslcommerz.store_id'),
            (string) config('payments.gateways.sslcommerz.store_password'),
        ]));

        if (! hash_equals($expected, $verifySign)) {
            throw new InvalidPaymentCallbackException('Invalid SSLCommerz signature.');
        }
    }

    protected function endpoint(): string
    {
        return config('payments.gateways.sslcommerz.sandbox', true)
            ? 'https://sandbox.sslcommerz.com/gwprocess/v4/api.php'
            : 'https://securepay.sslcommerz.com/gwprocess/v4/api.php';
    }
}
