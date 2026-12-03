<?php

use EmailReputationAPI\Reputation\Rules\Reputable;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;

function errorsFor(string $email, Reputable $rule = new Reputable): array
{
    return Validator::make(['email' => $email], ['email' => [$rule]])->errors()->get('email');
}

function fakeVerdict(string $verdict, array $reasons = []): void
{
    Http::fake(['*' => Http::response([
        'verdict' => $verdict,
        'reasons' => $reasons,
        'email' => null,
        'domain' => ['name' => 'x.io', 'type' => 'unknown', 'listed_since' => null],
        'checks' => ['syntax' => true, 'tld' => true],
    ])]);
}

it('passes allowed addresses', function () {
    fakeVerdict('allow');

    expect(errorsFor('jason@x.io'))->toBe([]);
});

it('fails blocked addresses', function () {
    fakeVerdict('block', ['disposable_domain']);

    expect(errorsFor('bot@x.io'))->toBe(["The email can't be used to sign up. Please use a different email address."]);
});

it('fails malformed addresses with a syntax message', function () {
    Http::fake();

    expect(errorsFor('bad user@x.io'))->toBe(['The email must be a valid email address.']);
});

it('fails review verdicts by default', function () {
    fakeVerdict('review', ['reported_domain']);

    expect(errorsFor('bot@x.io'))->not->toBe([]);
});

it('can let review verdicts through', function () {
    fakeVerdict('review', ['reported_domain']);

    expect(errorsFor('bot@x.io', (new Reputable)->allowReview()))->toBe([]);
});

it('supports a custom message', function () {
    fakeVerdict('block', ['abusive_domain']);

    expect(errorsFor('bot@x.io', (new Reputable)->message('Nope, :attribute.')))->toBe(['Nope, email.']);
});

it('fails open when the API is unreachable', function () {
    Log::spy();
    Http::fake(fn () => throw new ConnectionException('Connection refused'));

    expect(errorsFor('jason@x.io'))->toBe([]);
    Log::shouldHaveReceived('warning')->once();
});

it('fails open when the quota is used up', function () {
    Http::fake(['*' => Http::response(['error' => ['code' => 'quota_exceeded', 'message' => 'Used up.']], 429)]);

    expect(errorsFor('jason@x.io'))->toBe([]);
});

it('can fail closed instead', function () {
    config()->set('reputation.fail_open', false);
    Http::fake(fn () => throw new ConnectionException('Connection refused'));

    expect(errorsFor('jason@x.io'))->toBe(["We couldn't verify this email address. Please try again."]);
});
