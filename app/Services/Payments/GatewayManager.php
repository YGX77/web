<?php

namespace App\Services\Payments;

use InvalidArgumentException;

/** Resolves enabled payment gateways. Register new drivers in $drivers. */
class GatewayManager
{
    private array $drivers = [
        'sandbox' => SandboxGateway::class,
        'stripe' => StripeGateway::class,
    ];

    /** @return array<string, PaymentGateway> */
    public function enabled(): array
    {
        $result = [];
        foreach (config('lms.gateways', []) as $name) {
            if (isset($this->drivers[$name]) && feature('gateway_'.$name)) {
                $result[$name] = app($this->drivers[$name]);
            }
        }

        return $result;
    }

    public function get(string $name): PaymentGateway
    {
        $enabled = $this->enabled();
        if (! isset($enabled[$name])) {
            throw new InvalidArgumentException("Payment gateway [{$name}] is not enabled.");
        }

        return $enabled[$name];
    }
}
