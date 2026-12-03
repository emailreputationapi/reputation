<?php

namespace EmailReputationAPI\Reputation\Data;

use EmailReputationAPI\Reputation\Enums\DomainType;

final class Domain
{
    public function __construct(
        public readonly string $name,
        public readonly DomainType $type,
        public readonly ?string $listedSince,
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            name: $data['name'],
            type: DomainType::tryFrom($data['type'] ?? '') ?? DomainType::Unknown,
            listedSince: $data['listed_since'] ?? null,
        );
    }

    public function toArray(): array
    {
        return ['name' => $this->name, 'type' => $this->type->value, 'listed_since' => $this->listedSince];
    }
}
