<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\DTOs\TransactionData;
use App\Enums\TransactionStatus;
use App\Exceptions\PaymentException;
use App\Logging\TransactionLogger;
use App\Services\CircuitBreakerService;
use App\Services\InMemoryTransactionRepository;
use App\Services\PaymentGatewayManager;
use App\Services\RefundService;
use App\Services\Gateways\GatewayB;
use DateTimeImmutable;

final class RefundTest
{
    public function test_partial_and_full_refund_limits(): void
    {
        $repo = new InMemoryTransactionRepository();
        $repo->save(new TransactionData('tx-r1', 1_000_000, TransactionStatus::Success, 'gateway_b', 'idem-r1', 0, new DateTimeImmutable('now')));

        $service = new RefundService(
            new PaymentGatewayManager([new GatewayB([true, true])], new CircuitBreakerService()),
            $repo,
            new TransactionLogger(),
        );

        $service->refund('tx-r1', 400_000);
        $service->refund('tx-r1', 600_000);

        $failed = false;
        try {
            $service->refund('tx-r1', 1);
        } catch (PaymentException) {
            $failed = true;
        }

        assert($failed === true);
    }
}
