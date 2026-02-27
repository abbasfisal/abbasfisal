<?php

declare(strict_types=1);

namespace App\Services;

use App\Contracts\TransactionRepositoryInterface;

final class ReportingService
{
    public function __construct(private readonly TransactionRepositoryInterface $transactions)
    {
    }

    public function summary(): array
    {
        $summary = [];
        $all = $this->transactions->all();

        foreach ($all as $tx) {
            $gateway = $tx->gateway ?? 'unknown';
            $status = $tx->status->value;
            $summary[$gateway][$status] = ($summary[$gateway][$status] ?? 0) + 1;
        }

        return $summary;
    }

    public function successRatePerGateway(): array
    {
        $counts = [];
        foreach ($this->transactions->all() as $tx) {
            $gateway = $tx->gateway ?? 'unknown';
            $counts[$gateway]['total'] = ($counts[$gateway]['total'] ?? 0) + 1;
            $counts[$gateway]['success'] = ($counts[$gateway]['success'] ?? 0) + ($tx->status->value === 'success' ? 1 : 0);
        }

        $rates = [];
        foreach ($counts as $gateway => $data) {
            $rates[$gateway] = $data['total'] === 0 ? 0.0 : round(($data['success'] / $data['total']) * 100, 2);
        }

        return $rates;
    }
}
