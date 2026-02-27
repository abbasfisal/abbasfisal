<?php

declare(strict_types=1);

namespace App\Services\Gateways;

final class GatewayA extends AbstractMockGateway
{
    public function name(): string
    {
        return 'gateway_a';
    }

    public function supports(int $amountIrt): bool
    {
        return $amountIrt >= 50_000 && $amountIrt < 500_000;
    }
}
