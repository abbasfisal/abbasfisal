<?php

declare(strict_types=1);

namespace App\Services;

use App\Contracts\TransactionRepositoryInterface;
use App\DTOs\TransactionData;

final class InMemoryTransactionRepository implements TransactionRepositoryInterface
{
    /** @var array<string, TransactionData> */
    private array $items = [];

    public function save(TransactionData $transaction): void
    {
        $this->items[$transaction->id] = $transaction;
    }

    public function find(string $id): ?TransactionData
    {
        return $this->items[$id] ?? null;
    }

    public function findByIdempotencyKey(string $idempotencyKey): ?TransactionData
    {
        foreach ($this->items as $item) {
            if ($item->idempotencyKey === $idempotencyKey) {
                return $item;
            }
        }

        return null;
    }

    public function all(): array
    {
        return array_values($this->items);
    }

    public function withLock(string $id, callable $callback): mixed
    {
        $tx = $this->find($id);

        return $callback($tx);
    }
}
