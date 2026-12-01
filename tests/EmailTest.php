<?php

use EmailReputationAPI\Reputation\Email;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

beforeEach(function () {
    config()->set('reputation.api_url', 'https://api.example.test/validate');
    config()->set('reputation.api_key', 'secret-key');
});

it('can validate syntactically valid email', function () {
    Http::fake([
        'api.example.test/*' => Http::response(['syntax' => 'valid', 'tld' => 'true', 'disposable' => 'false']),
    ]);

    $response = (new Email())->validate('hello@gmail.com');

    expect($response->syntax)->toBe('valid');
});

it('can identify remailer email', function () {
    Http::fake([
        'api.example.test/*' => Http::response(['syntax' => 'valid', 'tld' => 'true', 'disposable' => 'true']),
    ]);

    $response = (new Email())->validate('hello@sharklasers.com');

    expect($response->disposable)->toBe('true');
});

it('sends the email with bearer auth to the configured url', function () {
    Http::fake([
        'api.example.test/*' => Http::response(['syntax' => 'valid']),
    ]);

    (new Email())->validate('hello@gmail.com');

    Http::assertSent(fn (Request $request) => $request->url() === 'https://api.example.test/validate'
        && $request->hasHeader('Authorization', 'Bearer secret-key')
        && $request['email'] === 'hello@gmail.com');
});

it('returns null when the api responds with an empty body', function () {
    Http::fake([
        'api.example.test/*' => Http::response('', 500),
    ]);

    expect((new Email())->validate('hello@gmail.com'))->toBeNull();
});
