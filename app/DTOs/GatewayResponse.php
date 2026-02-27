<?php

declare(strict_types=1);

namespace App\DTOs;

final readonly class GatewayResponse
{
    public function __construct(
        public bool $ok,
        public string $reference,
        public string $message,
        public array $meta = [],
    ) {}

    public static function success(string $reference, string $message = 'ok', array $meta = []): self
    {
        return new self(true, $reference, $message, $meta);
    }

    public static function failure(string $reference, string $message = 'failed', array $meta = []): self
    {
        return new self(false, $reference, $message, $meta);
    }
}
