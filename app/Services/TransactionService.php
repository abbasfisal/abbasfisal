<?php

declare(strict_types=1);

namespace App\Services;

use App\Contracts\TransactionRepositoryInterface;
use App\DTOs\TransactionData;
use App\Enums\TransactionStatus;
use App\Exceptions\PaymentException;
use App\Logging\TransactionLogger;

final class TransactionService
{
    public function __construct(
        private readonly PaymentGatewayManager $gatewayManager,
        private readonly TransactionRepositoryInterface $transactions,
        private readonly TransactionLogger $logger,
    ) {}

    public function create(string $id, int $amountIrt, string $idempotencyKey): TransactionData
    {
        $existing = $this->transactions->findByIdempotencyKey($idempotencyKey);
        if ($existing instanceof TransactionData) {
            $this->logger->log('idempotency.hit', ['transaction_id' => $existing->id]);

            return $existing;
        }

        $transaction = new TransactionData(
            id: $id,
            amountIrt: $amountIrt,
            status: TransactionStatus::Initiated,
            idempotencyKey: $idempotencyKey,
        );
        $this->transactions->save($transaction);

        [$gateway, $response] = $this->gatewayManager->charge($id, $amountIrt);

        $transaction->gateway = $gateway;
        $transaction->status = $response->ok ? TransactionStatus::Pending : TransactionStatus::Failed;
        $this->transactions->save($transaction);

        $this->logger->log('transaction.created', [
            'transaction_id' => $id,
            'gateway' => $gateway,
            'status' => $transaction->status->value,
        ]);

        return $transaction;
    }

    public function verifyCallback(array $payload): TransactionData
    {
        $id = (string) ($payload['transaction_id'] ?? '');
        $transaction = $this->transactions->find($id);
        if (! $transaction instanceof TransactionData || $transaction->gateway === null) {
            throw new PaymentException('Transaction not found.');
        }

        $gateway = $this->gatewayManager->gatewayByName($transaction->gateway);
        if ($gateway === null || ! $gateway->verifyCallback($payload)) {
            $transaction->status = TransactionStatus::Failed;
            $this->transactions->save($transaction);
            throw new PaymentException('Invalid callback signature.');
        }

        $transaction->status = TransactionStatus::Success;
        $transaction->successfulAt = new \DateTimeImmutable('now');
        $this->transactions->save($transaction);

        $this->logger->log('transaction.verified', [
            'transaction_id' => $transaction->id,
            'status' => $transaction->status->value,
        ]);

        return $transaction;
    }
}
