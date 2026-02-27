<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Services\CircuitBreakerService;
use DateInterval;
use DateTimeImmutable;
use Tests\Support\FakeClock;

final class CircuitBreakerTest
{
    public function test_disable_after_three_failures_and_recover_after_five_minutes(): void
    {
        $clock = new FakeClock(new DateTimeImmutable('2026-01-01 10:00:00'));
        $cb = new CircuitBreakerService($clock);

        $cb->recordFailure('gateway_a');
        $cb->recordFailure('gateway_a');
        $cb->recordFailure('gateway_a');

        assert($cb->canUse('gateway_a') === false);

        $clock->add(new DateInterval('PT6M'));

        assert($cb->canUse('gateway_a') === true);
    }
}
