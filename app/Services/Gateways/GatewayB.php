<?php

declare(strict_types=1);

namespace App\Services\Gateways;

final class GatewayB extends AbstractMockGateway
{
    public function name(): string
    {
        return 'gateway_b';
    }

    public function supports(int $amountIrt): bool
    {
        return $amountIrt >= 50_000 && $amountIrt < 5_000_000;
    }
}
