<?php

declare(strict_types=1);

namespace App\Contracts;

use App\DTOs\GatewayResponse;

interface PaymentGatewayInterface
{
    public function name(): string;

    public function supports(int $amountIrt): bool;

    public function pay(string $transactionId, int $amountIrt): GatewayResponse;

    public function verifyCallback(array $payload): bool;

    public function refund(string $transactionId, int $amountIrt): GatewayResponse;
}
