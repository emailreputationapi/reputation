<?php

namespace EmailReputationAPI\Reputation\Data;

use EmailReputationAPI\Reputation\Enums\DomainType;
use EmailReputationAPI\Reputation\Enums\Reason;
use EmailReputationAPI\Reputation\Enums\Verdict;

/**
 * The answer for one email address or domain.
 */
final class Check
{
    /**
     * @param  list<Reason>  $reasons
     */
    public function __construct(
        public readonly Verdict $verdict,
        public readonly array $reasons,
        public readonly ?string $email,
        public readonly ?Domain $domain,
        public readonly bool $syntaxValid,
        public readonly ?bool $tldKnown,
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            verdict: Verdict::from($data['verdict']),
            // Ignore reasons this version doesn't know about yet.
            reasons: array_values(array_filter(array_map(fn ($r) => Reason::tryFrom($r), $data['reasons'] ?? []))),
            email: $data['email'] ?? null,
            domain: isset($data['domain']) ? Domain::fromArray($data['domain']) : null,
            syntaxValid: (bool) ($data['checks']['syntax'] ?? false),
            tldKnown: $data['checks']['tld'] ?? null,
        );
    }

    public function shouldBlock(): bool
    {
        return $this->verdict === Verdict::Block;
    }

    public function needsReview(): bool
    {
        return $this->verdict === Verdict::Review;
    }

    public function isAllowed(): bool
    {
        return $this->verdict === Verdict::Allow;
    }

    public function isDisposable(): bool
    {
        return $this->domain?->type === DomainType::Disposable;
    }

    public function has(Reason $reason): bool
    {
        return in_array($reason, $this->reasons, true);
    }

    public function toArray(): array
    {
        return [
            'verdict' => $this->verdict->value,
            'reasons' => array_map(fn (Reason $r) => $r->value, $this->reasons),
            'email' => $this->email,
            'domain' => $this->domain?->toArray(),
            'checks' => ['syntax' => $this->syntaxValid, 'tld' => $this->tldKnown],
        ];
    }
}
