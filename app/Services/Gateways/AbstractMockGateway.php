<?php

declare(strict_types=1);

namespace App\Services\Gateways;

use App\Contracts\PaymentGatewayInterface;
use App\DTOs\GatewayResponse;

abstract class AbstractMockGateway implements PaymentGatewayInterface
{
    /** @var list<bool> */
    protected array $forcedOutcomes;

    public function __construct(array $forcedOutcomes = [])
    {
        $this->forcedOutcomes = array_values($forcedOutcomes);
    }

    protected function shouldSucceed(): bool
    {
        if ($this->forcedOutcomes === []) {
            return true;
        }

        return (bool) array_shift($this->forcedOutcomes);
    }

    public function pay(string $transactionId, int $amountIrt): GatewayResponse
    {
        $ok = $this->shouldSucceed();

        return $ok
            ? GatewayResponse::success($this->name().'_pay_'.$transactionId)
            : GatewayResponse::failure($this->name().'_pay_'.$transactionId, 'mock payment failure');
    }

    public function verifyCallback(array $payload): bool
    {
        return isset($payload['transaction_id'], $payload['signature'])
            && $payload['signature'] === hash('sha256', (string) $payload['transaction_id']);
    }

    public function refund(string $transactionId, int $amountIrt): GatewayResponse
    {
        $ok = $this->shouldSucceed();

        return $ok
            ? GatewayResponse::success($this->name().'_refund_'.$transactionId)
            : GatewayResponse::failure($this->name().'_refund_'.$transactionId, 'mock refund failure');
    }
}
