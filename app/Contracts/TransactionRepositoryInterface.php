<?php

declare(strict_types=1);

namespace App\Contracts;

use App\DTOs\TransactionData;

interface TransactionRepositoryInterface
{
    public function save(TransactionData $transaction): void;

    public function find(string $id): ?TransactionData;

    public function findByIdempotencyKey(string $idempotencyKey): ?TransactionData;

    public function all(): array;

    public function withLock(string $id, callable $callback): mixed;
}
