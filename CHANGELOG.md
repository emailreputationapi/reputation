# Changelog

All notable changes to `laravel-emailreputationapi` will be documented in this file.

## 1.1.0 - 2026-12-04

- New `DomainType::Education` for schools, colleges and universities (domains under endings such as `.edu` and `.ac.uk`)

## 1.0.1 - 2026-12-02

- Install on new Laravel 13 apps, which ship Guzzle 8: the package no longer pins Guzzle and uses whatever Laravel's HTTP client requires

## 1.0.0 - 2026-12-02

A rewrite for the new EmailReputationAPI.

- `Reputation::check()` returns a typed `Check` with a `verdict` (allow, block or review), `reasons`, and the domain's `type`, all as PHP enums
- `Reputation::checkMany()` checks many addresses with batched requests
- `Reputation::report()`, `reports()` and `findReport()` report bots back to the network and track them
- `Reputation::usage()` returns this month's usage
- New `Reputable` validation rule, with `allowReview()` and `message()`
- Only domains are sent to the API; malformed addresses are answered locally
- Results are cached per domain (`cache_ttl`)
- The rule fails open when the API is unavailable (`fail_open`)
- Errors throw `ReputationException` with the API's error code
- Breaking: removed `Email::validate()` and the `Validate` facade; the API key env var is now `EMAIL_REPUTATION_API_KEY`
- Requires PHP 8.2 and Laravel 11, 12 or 13

## 0.0.5 - 2026-11-30

- Support Laravel 11, 12 and 13 (`illuminate/contracts` ^10.0|^11.0|^12.0|^13.0)
- Widen dev dependency ranges (Testbench, Pest, Collision) for newer Laravel versions
- Tests no longer call the live API; they use `Http::fake()`
