<?php

declare(strict_types=1);

namespace App\DTOs;

use App\Enums\TransactionStatus;
use DateTimeImmutable;

final class TransactionData
{
    public function __construct(
        public string $id,
        public int $amountIrt,
        public TransactionStatus $status,
        public ?string $gateway = null,
        public ?string $idempotencyKey = null,
        public int $refundedAmountIrt = 0,
        public ?DateTimeImmutable $successfulAt = null,
    ) {}
}
