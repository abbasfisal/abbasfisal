<?php

declare(strict_types=1);

namespace App\Enums;

enum GatewayName: string
{
    case A = 'gateway_a';
    case B = 'gateway_b';
    case C = 'gateway_c';
}
