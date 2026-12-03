<?php

use EmailReputationAPI\Reputation\Client;
use EmailReputationAPI\Reputation\Enums\DomainType;
use EmailReputationAPI\Reputation\Enums\Reason;
use EmailReputationAPI\Reputation\Enums\Verdict;
use EmailReputationAPI\Reputation\Exceptions\ReputationException;
use EmailReputationAPI\Reputation\Facades\Reputation;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

function apiResult(string $domain, string $verdict = 'allow', array $reasons = [], string $type = 'unknown'): array
{
    return [
        'verdict' => $verdict,
        'reasons' => $reasons,
        'email' => null,
        'domain' => ['name' => $domain, 'type' => $type, 'listed_since' => $type === 'unknown' ? null : '2023-07-14'],
        'checks' => ['syntax' => true, 'tld' => true],
    ];
}

it('checks an email address by sending only its domain', function () {
    Http::fake(['api.example.test/api/v1/checks' => Http::response(apiResult('sharklasers.com', 'block', ['disposable_domain'], 'disposable'))]);

    $check = Reputation::check('k9vq2x@SharkLasers.com');

    expect($check->verdict)->toBe(Verdict::Block)
        ->and($check->shouldBlock())->toBeTrue()
        ->and($check->isDisposable())->toBeTrue()
        ->and($check->reasons)->toBe([Reason::DisposableDomain])
        ->and($check->email)->toBe('k9vq2x@sharklasers.com')
        ->and($check->domain->type)->toBe(DomainType::Disposable)
        ->and($check->domain->listedSince)->toBe('2023-07-14');

    Http::assertSent(fn (Request $request) => $request->url() === 'https://api.example.test/api/v1/checks'
        && $request->method() === 'POST'
        && $request->data() === ['domain' => 'sharklasers.com']
        && $request->hasHeader('Authorization', 'Bearer test-key'));

    // The part before the @ never leaves the app.
    Http::assertNotSent(fn (Request $request) => str_contains($request->body(), 'k9vq2x'));
});

it('checks a bare domain', function () {
    Http::fake(['*' => Http::response(apiResult('gmail.com', 'allow', [], 'personal'))]);

    $check = Reputation::check('gmail.com');

    expect($check->isAllowed())->toBeTrue()
        ->and($check->email)->toBeNull()
        ->and($check->domain->type)->toBe(DomainType::Personal);
});

it('answers malformed addresses locally without using a check', function (string $input) {
    Http::fake();

    $check = Reputation::check($input);

    expect($check->verdict)->toBe(Verdict::Block)
        ->and($check->reasons)->toBe([Reason::InvalidSyntax])
        ->and($check->syntaxValid)->toBeFalse();

    Http::assertNothingSent();
})->with(['bad user@gmail.com', 'a@@b.com', 'nobody@', 'win@.com', 'localhost', 'example .com']);

it('caches results per domain', function () {
    Http::fake(['*' => Http::response(apiResult('acme.com', 'allow', [], 'business'))]);

    $first = Reputation::check('ceo@acme.com');
    $second = Reputation::check('cfo@ACME.com');

    expect($second->email)->toBe('cfo@acme.com')
        ->and($second->domain->type)->toBe(DomainType::Business);
    Http::assertSentCount(1);
});

it('can turn caching off', function () {
    config()->set('reputation.cache_ttl', 0);
    app()->forgetInstance(Client::class);
    Reputation::clearResolvedInstances();
    Http::fake(['*' => Http::response(apiResult('acme.com'))]);

    Reputation::check('a@acme.com');
    Reputation::check('b@acme.com');

    Http::assertSentCount(2);
});

it('checks many addresses with one batch request per distinct domain set', function () {
    Http::fake(['api.example.test/api/v1/checks/batch' => Http::response(['results' => [
        apiResult('sharklasers.com', 'block', ['disposable_domain'], 'disposable'),
        apiResult('fresh-inbox.io', 'review', ['reported_domain']),
    ]])]);

    $checks = Reputation::checkMany(['a@sharklasers.com', 'not valid', 'b@fresh-inbox.io', 'c@sharklasers.com']);

    expect(array_map(fn ($c) => $c->verdict, $checks))
        ->toBe([Verdict::Block, Verdict::Block, Verdict::Review, Verdict::Block])
        ->and($checks[1]->reasons)->toBe([Reason::InvalidSyntax])
        ->and($checks[2]->needsReview())->toBeTrue()
        ->and($checks[3]->email)->toBe('c@sharklasers.com');

    Http::assertSentCount(1);
    Http::assertSent(fn (Request $request) => $request->data() === ['domains' => ['sharklasers.com', 'fresh-inbox.io']]);
});

it('ignores reasons it does not know yet', function () {
    Http::fake(['*' => Http::response(apiResult('new.io', 'review', ['unknown_tld', 'some_future_reason']))]);

    expect(Reputation::check('a@new.io')->reasons)->toBe([Reason::UnknownTld]);
});

it('reports a bot with an optional note', function () {
    Http::fake(['api.example.test/api/v1/reports' => Http::response([
        'id' => 'rpt_01abc', 'domain' => 'fresh-inbox.io', 'status' => 'pending',
        'note' => 'Burst of signups', 'created_at' => '2026-12-02T14:03:11+00:00', 'reviewed_at' => null,
    ], 202)]);

    $report = Reputation::report('jenna@fresh-inbox.io', 'Burst of signups');

    expect($report->id)->toBe('rpt_01abc')
        ->and($report->isPending())->toBeTrue()
        ->and($report->domain)->toBe('fresh-inbox.io');

    Http::assertSent(fn (Request $request) => $request->data() === ['email' => 'jenna@fresh-inbox.io', 'note' => 'Burst of signups']);
});

it('sends no note when there is none', function () {
    Http::fake(['*' => Http::response(['id' => 'rpt_1', 'domain' => 'x.io', 'status' => 'pending'], 202)]);

    Reputation::report('a@x.io');

    Http::assertSent(fn (Request $request) => $request->data() === ['email' => 'a@x.io']);
});

it('lists and finds reports', function () {
    Http::fake([
        'api.example.test/api/v1/reports?page=2' => Http::response(['data' => [['id' => 'rpt_2', 'domain' => 'b.io', 'status' => 'confirmed']]]),
        'api.example.test/api/v1/reports/rpt_2' => Http::response(['id' => 'rpt_2', 'domain' => 'b.io', 'status' => 'confirmed']),
    ]);

    expect(Reputation::reports(page: 2)[0]->isConfirmed())->toBeTrue()
        ->and(Reputation::findReport('rpt_2')->domain)->toBe('b.io');
});

it('returns usage', function () {
    Http::fake(['*' => Http::response([
        'plan' => 'free',
        'checks' => ['limit' => 100, 'used' => 37, 'remaining' => 63],
        'reports' => ['limit' => 20, 'used' => 2, 'remaining' => 18],
        'resets_at' => '2027-01-01T00:00:00+00:00',
    ])]);

    $usage = Reputation::usage();

    expect($usage->plan)->toBe('free')
        ->and($usage->checksRemaining)->toBe(63)
        ->and($usage->reportsLimit)->toBe(20);
});

it('turns API errors into exceptions with the error code', function () {
    Http::fake(['*' => Http::response(['error' => ['code' => 'quota_exceeded', 'message' => "You've used all 100 checks on your plan this month."]], 429)]);

    try {
        Reputation::check('a@acme.com');
        $this->fail('Expected an exception');
    } catch (ReputationException $e) {
        expect($e->errorCode)->toBe('quota_exceeded')
            ->and($e->status)->toBe(429)
            ->and($e->isQuotaExceeded())->toBeTrue()
            ->and($e->getMessage())->toBe("You've used all 100 checks on your plan this month.");
    }
});

it('reports connection failures as unavailable', function () {
    Http::fake(fn () => throw new ConnectionException('Connection refused'));

    expect(fn () => Reputation::check('a@acme.com'))
        ->toThrow(fn (ReputationException $e) => expect($e->isUnavailable())->toBeTrue());
});
