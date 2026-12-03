<?php

namespace EmailReputationAPI\Reputation;

use EmailReputationAPI\Reputation\Data\Check;
use EmailReputationAPI\Reputation\Data\Report;
use EmailReputationAPI\Reputation\Data\Usage;
use EmailReputationAPI\Reputation\Enums\DomainType;
use EmailReputationAPI\Reputation\Enums\Reason;
use EmailReputationAPI\Reputation\Enums\Verdict;
use EmailReputationAPI\Reputation\Exceptions\ReputationException;
use Illuminate\Contracts\Cache\Repository as Cache;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Factory as Http;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;

/**
 * EmailReputationAPI client.
 *
 * Only the domain of an address is ever sent to the API: verdicts depend on
 * the domain alone, so the part before the @ is syntax-checked locally and
 * never leaves your app. Results are cached per domain.
 */
class Client
{
    private const BATCH_SIZE = 100;

    public function __construct(
        private Http $http,
        private Cache $cache,
        private ?string $apiKey,
        private string $baseUrl = 'https://emailreputationapi.com/api/v1',
        private int $timeout = 5,
        private int $cacheTtl = 3600,
    ) {}

    /**
     * Check an email address, or a bare domain when there's no "@".
     *
     * @throws ReputationException
     */
    public function check(string $emailOrDomain): Check
    {
        return $this->checkMany([$emailOrDomain])[0];
    }

    /**
     * Check many addresses or domains. Results come back in the same order.
     *
     * @param  list<string>  $inputs
     * @return list<Check>
     *
     * @throws ReputationException
     */
    public function checkMany(array $inputs): array
    {
        $parsed = array_map(fn ($input) => Address::parse((string) $input), array_values($inputs));

        // Look up each distinct domain once: from the cache, then the API.
        // Malformed addresses are answered locally and never sent.
        $domains = array_values(array_unique(array_column(array_filter($parsed, fn ($a) => $a['valid']), 'domain')));
        $results = [];
        $missing = [];

        foreach ($domains as $domain) {
            $cached = $this->cacheTtl > 0 ? $this->cache->get($this->cacheKey($domain)) : null;
            $cached === null ? $missing[] = $domain : $results[$domain] = $cached;
        }

        foreach (array_chunk($missing, self::BATCH_SIZE) as $chunk) {
            $response = count($chunk) === 1
                ? ['results' => [$this->send('post', 'checks', ['domain' => $chunk[0]])]]
                : $this->send('post', 'checks/batch', ['domains' => $chunk]);

            foreach ($chunk as $i => $domain) {
                $results[$domain] = $response['results'][$i];

                if ($this->cacheTtl > 0) {
                    $this->cache->put($this->cacheKey($domain), $results[$domain], $this->cacheTtl);
                }
            }
        }

        return array_map(function (array $address) use ($results) {
            if (! $address['valid']) {
                return $this->invalid($address);
            }

            return Check::fromArray(['email' => $address['email']] + $results[$address['domain']]);
        }, $parsed);
    }

    /**
     * Report an address a bot used to sign up, with an optional note about
     * what you saw. Only the domain is stored.
     *
     * @throws ReputationException
     */
    public function report(string $email, ?string $note = null): Report
    {
        return Report::fromArray($this->send('post', 'reports', array_filter(
            ['email' => $email, 'note' => $note],
            fn ($value) => $value !== null,
        )));
    }

    /**
     * Your reports, newest first.
     *
     * @return list<Report>
     *
     * @throws ReputationException
     */
    public function reports(int $page = 1): array
    {
        return array_map(
            fn (array $report) => Report::fromArray($report),
            $this->send('get', 'reports', ['page' => $page])['data'],
        );
    }

    /**
     * @throws ReputationException
     */
    public function findReport(string $id): Report
    {
        return Report::fromArray($this->send('get', 'reports/'.rawurlencode($id)));
    }

    /**
     * @throws ReputationException
     */
    public function usage(): Usage
    {
        return Usage::fromArray($this->send('get', 'usage'));
    }

    private function send(string $method, string $path, array $data = []): array
    {
        try {
            $response = $this->request()->{$method}($path, $data);
        } catch (ConnectionException $e) {
            throw ReputationException::unavailable($e);
        }

        if ($response->failed()) {
            throw $this->error($response);
        }

        return $response->json();
    }

    private function request(): PendingRequest
    {
        return $this->http
            ->baseUrl(rtrim($this->baseUrl, '/'))
            ->withToken((string) $this->apiKey)
            ->acceptJson()
            ->asJson()
            ->timeout($this->timeout);
    }

    private function error(Response $response): ReputationException
    {
        return new ReputationException(
            $response->json('error.message') ?? "EmailReputationAPI returned HTTP {$response->status()}.",
            $response->json('error.code') ?? ($response->serverError() ? 'server_error' : 'http_error'),
            $response->status(),
        );
    }

    /**
     * @param  array{input: string, email: ?string, domain: ?string, valid: bool}  $address
     */
    private function invalid(array $address): Check
    {
        return new Check(
            verdict: Verdict::Block,
            reasons: [Reason::InvalidSyntax],
            email: $address['email'] ?? (str_contains($address['input'], '@') ? trim($address['input']) : null),
            domain: $address['domain'] ? new Data\Domain($address['domain'], DomainType::Unknown, null) : null,
            syntaxValid: false,
            tldKnown: null,
        );
    }

    private function cacheKey(string $domain): string
    {
        return 'emailreputationapi:domain:'.sha1($domain);
    }
}
