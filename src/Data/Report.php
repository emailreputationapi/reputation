<?php

namespace EmailReputationAPI\Reputation\Data;

/**
 * A bot report you sent. status is "pending", "confirmed" or "rejected".
 */
final class Report
{
    public function __construct(
        public readonly string $id,
        public readonly string $domain,
        public readonly string $status,
        public readonly ?string $note,
        public readonly ?string $createdAt,
        public readonly ?string $reviewedAt,
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            id: $data['id'],
            domain: $data['domain'],
            status: $data['status'],
            note: $data['note'] ?? null,
            createdAt: $data['created_at'] ?? null,
            reviewedAt: $data['reviewed_at'] ?? null,
        );
    }

    public function isPending(): bool
    {
        return $this->status === 'pending';
    }

    public function isConfirmed(): bool
    {
        return $this->status === 'confirmed';
    }
}
