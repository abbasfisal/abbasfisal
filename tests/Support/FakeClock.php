<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Support\Clock;
use DateInterval;
use DateTimeImmutable;

final class FakeClock extends Clock
{
    public function __construct(private DateTimeImmutable $now)
    {
    }

    public function now(): DateTimeImmutable
    {
        return $this->now;
    }

    public function add(DateInterval $interval): void
    {
        $this->now = $this->now->add($interval);
    }
}
