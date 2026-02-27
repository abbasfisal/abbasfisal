<?php

declare(strict_types=1);

require __DIR__.'/../autoload.php';

use App\DTOs\TransactionData;
use App\Enums\TransactionStatus;
use App\Exceptions\PaymentException;
use App\Logging\TransactionLogger;
use App\Services\CircuitBreakerService;
use App\Services\InMemoryTransactionRepository;
use App\Services\PaymentGatewayManager;
use App\Services\RefundService;
use App\Services\TransactionService;
use App\Services\Gateways\GatewayA;
use App\Services\Gateways\GatewayB;
use App\Services\Gateways\GatewayC;
use Tests\Support\FakeClock;

function ok(bool $condition, string $message): void {
    if (! $condition) {
        throw new RuntimeException($message);
    }
}

$clock = new FakeClock(new DateTimeImmutable('2026-01-01 10:00:00'));
$circuit = new CircuitBreakerService($clock);
$repo = new InMemoryTransactionRepository();
$logger = new TransactionLogger();
$manager = new PaymentGatewayManager([
    new GatewayA([false, false, false, true]),
    new GatewayB([true, true]),
    new GatewayC([true]),
], $circuit);

// Circuit breaker + failover
for ($i = 1; $i <= 3; $i++) {
    try {
        $manager->charge('cb-'.$i, 100_000);
    } catch (PaymentException $e) {
    }
}
ok(! $circuit->canUse('gateway_a'), 'Gateway A should be disabled after 3 failures');
[$gw] = $manager->charge('cb-4', 100_000);
ok($gw === 'gateway_b', 'Failover should route to Gateway B when A disabled');
$clock->add(new DateInterval('PT6M'));
ok($circuit->canUse('gateway_a'), 'Gateway A should recover after 5 minutes');

// Idempotency
$txService = new TransactionService($manager, $repo, $logger);
$tx1 = $txService->create('tx-1', 600_000, 'idem-1');
$tx2 = $txService->create('tx-2', 600_000, 'idem-1');
ok($tx1->id === $tx2->id, 'Idempotency should return the first transaction');

// Refund + concurrent safety simulation via withLock
$successTx = new TransactionData('tx-r1', 600_000, TransactionStatus::Success, 'gateway_b', 'idem-r1', 0, new DateTimeImmutable('now'));
$repo->save($successTx);
$refundService = new RefundService($manager, $repo, $logger);
$refundService->refund('tx-r1', 300_000);
$refundService->refund('tx-r1', 300_000);
ok($repo->find('tx-r1')?->status === TransactionStatus::Refunded, 'Full refund should mark status refunded');

$failed = false;
try {
    $refundService->refund('tx-r1', 1);
} catch (PaymentException) {
    $failed = true;
}
ok($failed, 'Refund beyond original amount must fail');

echo "All checks passed\n";
