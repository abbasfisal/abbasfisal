<?php

declare(strict_types=1);

namespace App\Services;

use App\Contracts\PaymentGatewayInterface;
use App\DTOs\GatewayResponse;
use App\Exceptions\PaymentException;

final class PaymentGatewayManager
{
    /** @param list<PaymentGatewayInterface> $gateways */
    public function __construct(
        private readonly array $gateways,
        private readonly CircuitBreakerService $circuitBreaker,
    ) {}

    public function charge(string $transactionId, int $amountIrt): array
    {
        if ($amountIrt < 50_000) {
            throw new PaymentException('Transactions under 50K IRT are not allowed.');
        }

        $eligible = array_values(array_filter(
            $this->gateways,
            fn (PaymentGatewayInterface $g): bool => $g->supports($amountIrt),
        ));

        if ($eligible === []) {
            throw new PaymentException('No gateway supports this amount.');
        }

        $last = null;

        foreach ($eligible as $gateway) {
            if (! $this->circuitBreaker->canUse($gateway->name())) {
                continue;
            }

            $response = $gateway->pay($transactionId, $amountIrt);
            if ($response->ok) {
                $this->circuitBreaker->recordSuccess($gateway->name());

                return [$gateway->name(), $response];
            }

            $this->circuitBreaker->recordFailure($gateway->name());
            $last = $response;
        }

        if ($last instanceof GatewayResponse) {
            throw new PaymentException($last->message);
        }

        throw new PaymentException('All eligible gateways unavailable.');
    }

    public function gatewayByName(string $name): ?PaymentGatewayInterface
    {
        foreach ($this->gateways as $gateway) {
            if ($gateway->name() === $name) {
                return $gateway;
            }
        }

        return null;
    }
}
