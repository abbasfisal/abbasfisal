<?php

declare(strict_types=1);

namespace App\Logging;

final class TransactionLogger
{
    /** @var list<array<string,mixed>> */
    private array $entries = [];

    public function log(string $event, array $context): void
    {
        $this->entries[] = [
            'event' => $event,
            'context' => $context,
            'timestamp' => date(DATE_ATOM),
        ];
    }

    public function all(): array
    {
        return $this->entries;
    }
}
