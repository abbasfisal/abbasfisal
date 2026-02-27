<?php

declare(strict_types=1);

namespace App\Services\Gateways;

final class GatewayC extends AbstractMockGateway
{
    public function name(): string
    {
        return 'gateway_c';
    }

    public function supports(int $amountIrt): bool
    {
        return $amountIrt >= 50_000 && $amountIrt < 100_000_000;
    }
}
