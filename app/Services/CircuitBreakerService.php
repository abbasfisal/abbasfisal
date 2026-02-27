<?php

declare(strict_types=1);

namespace App\Services;

use App\Support\Clock;
use DateInterval;
use DateTimeImmutable;

final class CircuitBreakerService
{
    /** @var array<string, int> */
    private array $consecutiveFailures = [];

    /** @var array<string, DateTimeImmutable> */
    private array $openUntil = [];

    /** @var array<string, DateTimeImmutable> */
    private array $openedAt = [];

    public function __construct(private readonly Clock $clock = new Clock())
    {
    }

    public function canUse(string $gateway): bool
    {
        $now = $this->clock->now();
        if (! isset($this->openUntil[$gateway])) {
            return true;
        }

        if ($now >= $this->openUntil[$gateway]) {
            unset($this->openUntil[$gateway], $this->openedAt[$gateway]);
            $this->consecutiveFailures[$gateway] = 0;

            return true;
        }

        return false;
    }

    public function recordSuccess(string $gateway): void
    {
        $this->consecutiveFailures[$gateway] = 0;
    }

    public function recordFailure(string $gateway): void
    {
        $count = ($this->consecutiveFailures[$gateway] ?? 0) + 1;
        $this->consecutiveFailures[$gateway] = $count;

        if ($count >= 3 && ! isset($this->openUntil[$gateway])) {
            $openedAt = $this->clock->now();
            $this->openedAt[$gateway] = $openedAt;
            $this->openUntil[$gateway] = $openedAt->add(new DateInterval('PT5M'));
        }
    }

    public function disabledForTooLong(string $gateway): bool
    {
        if (! isset($this->openedAt[$gateway])) {
            return false;
        }

        return $this->clock->now() >= $this->openedAt[$gateway]->add(new DateInterval('PT15M'));
    }
}
