<?php

namespace EmailReputationAPI\Reputation;

/**
 * Local syntax checks, matching the API's own rules, so malformed addresses
 * are answered without a request and only domains are ever sent.
 *
 * @internal
 */
final class Address
{
    /**
     * @return array{input: string, email: ?string, domain: ?string, valid: bool}
     */
    public static function parse(string $input): array
    {
        $input = trim($input);

        if (! str_contains($input, '@')) {
            $domain = self::domain($input);

            return ['input' => $input, 'email' => null, 'domain' => $domain ?? ($input === '' ? null : strtolower($input)), 'valid' => $domain !== null];
        }

        $parts = explode('@', $input);
        $rawDomain = strtolower(end($parts));
        $domain = count($parts) === 2 ? self::domain($parts[1]) : null;

        $valid = $domain !== null
            && $parts[0] !== ''
            && filter_var($parts[0].'@'.$domain, FILTER_VALIDATE_EMAIL) !== false;

        return [
            'input' => $input,
            'email' => $valid ? $parts[0].'@'.$domain : null,
            'domain' => $valid ? $domain : ($rawDomain === '' ? null : $rawDomain),
            'valid' => $valid,
        ];
    }

    private static function domain(string $domain): ?string
    {
        $domain = strtolower(rtrim(trim($domain), '.'));

        $valid = strlen($domain) <= 253
            && str_contains($domain, '.')
            && preg_match('/^(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)+(?:[a-z]{2,63}|xn--[a-z0-9-]{1,59})$/', $domain) === 1;

        return $valid ? $domain : null;
    }
}
