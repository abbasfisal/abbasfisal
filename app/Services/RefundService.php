<?php

declare(strict_types=1);

namespace App\Services;

use App\Contracts\TransactionRepositoryInterface;
use App\Enums\TransactionStatus;
use App\Exceptions\PaymentException;
use App\Logging\TransactionLogger;
use DateInterval;

final class RefundService
{
    public function __construct(
        private readonly PaymentGatewayManager $gatewayManager,
        private readonly TransactionRepositoryInterface $transactions,
        private readonly TransactionLogger $logger,
    ) {}

    public function refund(string $transactionId, int $amountIrt): void
    {
        $this->transactions->withLock($transactionId, function ($transaction) use ($amountIrt) {
            if (! $transaction) {
                throw new PaymentException('Transaction not found.');
            }

            if ($transaction->status !== TransactionStatus::Success && $transaction->status !== TransactionStatus::Refunded) {
                throw new PaymentException('Only successful transactions can be refunded.');
            }

            if (! $transaction->successfulAt || $transaction->successfulAt->add(new DateInterval('PT72H')) < new \DateTimeImmutable('now')) {
                throw new PaymentException('Refund window exceeded (72h).');
            }

            if ($transaction->refundedAmountIrt + $amountIrt > $transaction->amountIrt) {
                throw new PaymentException('Refund amount exceeds original payment.');
            }

            $gateway = $this->gatewayManager->gatewayByName((string) $transaction->gateway);
            if ($gateway === null) {
                throw new PaymentException('Gateway unavailable.');
            }

            $response = $gateway->refund($transaction->id, $amountIrt);
            if (! $response->ok) {
                throw new PaymentException('Refund failed on gateway.');
            }

            $transaction->refundedAmountIrt += $amountIrt;
            if ($transaction->refundedAmountIrt === $transaction->amountIrt) {
                $transaction->status = TransactionStatus::Refunded;
            }
            $this->transactions->save($transaction);

            $this->logger->log('transaction.refunded', [
                'transaction_id' => $transaction->id,
                'amount_irt' => $amountIrt,
                'refunded_total_irt' => $transaction->refundedAmountIrt,
            ]);
        });
    }
}
