<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Logging\TransactionLogger;
use App\Services\CircuitBreakerService;
use App\Services\InMemoryTransactionRepository;
use App\Services\PaymentGatewayManager;
use App\Services\TransactionService;
use App\Services\Gateways\GatewayA;

final class IdempotencyTest
{
    public function test_duplicate_idempotency_key_returns_same_transaction(): void
    {
        $service = new TransactionService(
            new PaymentGatewayManager([new GatewayA([true])], new CircuitBreakerService()),
            new InMemoryTransactionRepository(),
            new TransactionLogger(),
        );

        $first = $service->create('tx-1', 100_000, 'idem-1');
        $second = $service->create('tx-2', 100_000, 'idem-1');

        assert($first->id === $second->id);
    }
}
