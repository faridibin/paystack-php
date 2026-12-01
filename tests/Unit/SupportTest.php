<?php

use Faridibin\Paystack\Exceptions\MissingSecretKeyException;
use Faridibin\Paystack\Support\ClientOptions;
use Faridibin\Paystack\Support\PublicEndpoints;
use Faridibin\Paystack\Support\Redactor;
use Faridibin\Paystack\Support\RetryPolicy;

// ── PublicEndpoints ──────────────────────────────────────────────────────────

it('allows the endpoints Paystack serves without a key', function (string $method, string $endpoint) {
    expect(PublicEndpoints::allows($method, $endpoint))->toBeTrue();
})->with([
    ['GET', '/bank'],
    ['get', 'bank'],
    ['GET', '/bank?country=nigeria&perPage=50'],
    ['GET', '/country'],
    ['GET', '/address_verification/states'],
    ['GET', '/decision/bin/539983'],
    ['GET', '/bank/'],
]);

it('requires a key for every other endpoint', function (string $method, string $endpoint) {
    expect(PublicEndpoints::allows($method, $endpoint))->toBeFalse();
})->with([
    ['GET', '/bank/resolve'],
    ['POST', '/bank/validate'],
    ['POST', '/bank'],
    ['GET', '/transaction'],
    ['GET', '/decision/bin'],
    ['GET', '/decision/bin/539983/extra'],
    ['GET', '/banks'],
]);

it('guards keyed endpoints only when there is no key', function () {
    PublicEndpoints::guard('GET', '/transaction', 'sk_test_x');
    PublicEndpoints::guard('GET', '/bank', null);

    expect(fn () => PublicEndpoints::guard('GET', '/transaction', null))
        ->toThrow(MissingSecretKeyException::class);
});

it('lists the public endpoints in the missing-key message', function () {
    $e = MissingSecretKeyException::forEndpoint('get', 'transaction?perPage=5');

    expect($e->getMessage())->toContain('GET /transaction')
        ->and($e->getMessage())->toContain('GET /bank, GET /country')
        ->and($e->getMessage())->not->toContain('perPage')
        ->and($e->getEndpoint())->toBe('/transaction');
});

// ── ClientOptions ────────────────────────────────────────────────────────────

it('has safe defaults', function () {
    $o = new ClientOptions();

    expect($o->baseUrl)->toBe('https://api.paystack.co')
        ->and($o->timeout)->toBe(30.0)
        ->and($o->connectTimeout)->toBe(10.0)
        ->and($o->retries)->toBe(0)
        ->and($o->throw)->toBeFalse();
});

it('casts string values from environment variables', function () {
    $o = ClientOptions::fromArray([
        'base_url' => 'https://example.test/',
        'timeout' => '15',
        'connect_timeout' => '3.5',
        'retries' => '2',
        'retry_delay' => '50',
        'throw' => 'true',
        'secret_key' => 'ignored',
    ]);

    expect($o->baseUrl)->toBe('https://example.test')
        ->and($o->timeout)->toBe(15.0)
        ->and($o->connectTimeout)->toBe(3.5)
        ->and($o->retries)->toBe(2)
        ->and($o->retryDelay)->toBe(50)
        ->and($o->throw)->toBeTrue();
});

it('treats an empty base URL as the default', function () {
    expect(ClientOptions::fromArray(['base_url' => ''])->baseUrl)->toBe('https://api.paystack.co');
});

it('rejects negative values', function (array $options) {
    ClientOptions::fromArray($options);
})->with([[['timeout' => -1]], [['connect_timeout' => -1]], [['retries' => -1]], [['retry_delay' => -1]]])
    ->throws(InvalidArgumentException::class);

// ── RetryPolicy ──────────────────────────────────────────────────────────────

it('only retries what cannot have been processed twice', function (string $method, ?int $status, bool $connection, bool $retry) {
    expect(RetryPolicy::shouldRetry($method, $status, $connection))->toBe($retry);
})->with([
    'GET 429' => ['GET', 429, false, true],
    'POST 429' => ['POST', 429, false, true],
    'GET 503' => ['GET', 503, false, true],
    'GET connection' => ['GET', null, true, true],
    'POST 503' => ['POST', 503, false, false],
    'POST connection' => ['POST', null, true, false],
    'PUT 500' => ['PUT', 500, false, false],
    'GET 404' => ['GET', 404, false, false],
    'GET 200' => ['GET', 200, false, false],
]);

it('backs off exponentially', function () {
    expect(RetryPolicy::delay(1, 200))->toBe(200)
        ->and(RetryPolicy::delay(2, 200))->toBe(400)
        ->and(RetryPolicy::delay(3, 200))->toBe(800);
});

// ── Redactor ─────────────────────────────────────────────────────────────────

it('redacts secret keys and bearer tokens', function () {
    expect(Redactor::redact('key sk_live_AbC123 and sk_test_xyz9'))->toBe('key [redacted] and [redacted]')
        ->and(Redactor::redact('Authorization: Bearer sk_live_AbC123'))->toBe('Authorization: [redacted]')
        ->and(Redactor::redact('pk_live_public is fine'))->toBe('pk_live_public is fine');
});

it('redacts nested arrays', function () {
    expect(Redactor::redactArray(['a' => ['b' => 'sk_test_123'], 'c' => 5]))
        ->toBe(['a' => ['b' => '[redacted]'], 'c' => 5]);
});
