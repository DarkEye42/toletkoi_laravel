<?php

namespace App\Payments;

use App\Payments\Contracts\PaymentGateway;
use App\Payments\Gateways\FakeGateway;
use App\Payments\Gateways\ManualGateway;
use App\Payments\Gateways\SslCommerzGateway;
use InvalidArgumentException;

class GatewayManager
{
    public function driver(string $key): PaymentGateway
    {
        return match ($key) {
            'manual' => app(ManualGateway::class),
            'fake' => app(FakeGateway::class),
            'sslcommerz' => app(SslCommerzGateway::class),
            default => throw new InvalidArgumentException("Unknown payment gateway [{$key}]."),
        };
    }

    public function available(): array
    {
        $available = [];

        foreach (array_keys(config('payments.gateways', [])) as $key) {
            $gateway = $this->driver($key);

            if ($gateway->isAvailable()) {
                $available[$key] = config("payments.gateways.{$key}.label", $key);
            }
        }

        return $available;
    }

    public function defaultKey(): ?string
    {
        $available = $this->available();
        $default = config('payments.default', 'manual');

        if (array_key_exists($default, $available)) {
            return $default;
        }

        return array_key_first($available);
    }
}
