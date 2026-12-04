<?php

use EmailReputationAPI\Reputation\Data\Check;
use EmailReputationAPI\Reputation\Enums\DomainType;
use EmailReputationAPI\Reputation\Rules\Reputable;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Validator;

it('round-trips a check through toArray', function () {
    $payload = [
        'verdict' => 'block',
        'reasons' => ['disposable_domain'],
        'email' => 'k9@sharklasers.com',
        'domain' => ['name' => 'sharklasers.com', 'type' => 'disposable', 'listed_since' => '2023-07-14'],
        'checks' => ['syntax' => true, 'tld' => true],
    ];

    expect(Check::fromArray($payload)->toArray())->toBe($payload);
});

it('round-trips a check without a domain', function () {
    $payload = [
        'verdict' => 'block',
        'reasons' => ['invalid_syntax'],
        'email' => null,
        'domain' => null,
        'checks' => ['syntax' => false, 'tld' => null],
    ];

    expect(Check::fromArray($payload)->toArray())->toBe($payload);
});

it('treats unknown domain types as unknown', function () {
    $check = Check::fromArray([
        'verdict' => 'allow',
        'reasons' => [],
        'email' => 'a@x.io',
        'domain' => ['name' => 'x.io', 'type' => 'some_future_type', 'listed_since' => null],
        'checks' => ['syntax' => true, 'tld' => true],
    ]);

    expect($check->domain->type)->toBe(DomainType::Unknown)
        ->and($check->isDisposable())->toBeFalse();
});

it('leaves empty and non-string values to other rules', function (mixed $value) {
    Http::fake();

    expect(Validator::make(['email' => $value], ['email' => [new Reputable]])->errors()->get('email'))->toBe([]);

    Http::assertNothingSent();
})->with([
    'empty string' => '',
    'whitespace' => '   ',
    'number' => 12345,
    'array' => [['a@b.io']],
]);

it('recognizes education domains', function () {
    $check = Check::fromArray([
        'verdict' => 'allow',
        'reasons' => [],
        'email' => 'a@mit.edu',
        'domain' => ['name' => 'mit.edu', 'type' => 'education', 'listed_since' => null],
        'checks' => ['syntax' => true, 'tld' => true],
    ]);

    expect($check->domain->type)->toBe(DomainType::Education);
});
