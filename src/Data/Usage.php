<?php

namespace EmailReputationAPI\Reputation\Data;

/**
 * This month's usage. Limits and remaining counts are null when unlimited.
 */
final class Usage
{
    public function __construct(
        public readonly string $plan,
        public readonly ?int $checksLimit,
        public readonly int $checksUsed,
        public readonly ?int $checksRemaining,
        public readonly ?int $reportsLimit,
        public readonly int $reportsUsed,
        public readonly ?int $reportsRemaining,
        public readonly string $resetsAt,
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            plan: $data['plan'],
            checksLimit: $data['checks']['limit'],
            checksUsed: $data['checks']['used'],
            checksRemaining: $data['checks']['remaining'],
            reportsLimit: $data['reports']['limit'],
            reportsUsed: $data['reports']['used'],
            reportsRemaining: $data['reports']['remaining'],
            resetsAt: $data['resets_at'],
        );
    }
}
