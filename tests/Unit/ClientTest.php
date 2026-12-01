<?php

use Faridibin\Paystack\Client;
use Faridibin\Paystack\Exceptions\ApiException;
use Faridibin\Paystack\Exceptions\AuthenticationException;
use Faridibin\Paystack\Exceptions\ConnectionException;
use Faridibin\Paystack\Exceptions\MissingSecretKeyException;
use Faridibin\Paystack\Exceptions\NotFoundException;
use Faridibin\Paystack\Exceptions\PaystackException;
use Faridibin\Paystack\Exceptions\RateLimitException;
use Faridibin\Paystack\Exceptions\ServerErrorException;
use Faridibin\Paystack\Exceptions\ValidationException;
use Faridibin\Paystack\Support\ClientOptions;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Request;
use GuzzleHttp\Psr7\Response as Psr7Response;

const SECRET = 'sk_test_0123456789abcdef';

/**
 * Build a Client backed by a queued mock handler. Every request that reaches the
 * mock is recorded in the returned history (one entry per attempt).
 *
 * @param array $queue Responses and exceptions the mock handler returns, in order
 * @param array $options Extra client options merged over the test defaults
 * @param string|null $key The secret key passed to the client
 * @return array{0: Client, 1: ArrayObject}
 */
function paystackClient(array $queue, array $options = [], ?string $key = SECRET): array
{
    $history = new ArrayObject();
    $stack = HandlerStack::create(new MockHandler($queue));
    $stack->push(Middleware::history($history));

    return [new Client($key, options: ['handler' => $stack, 'retry_delay' => 0] + $options), $history];
}

/**
 * Build a PSR-7 response with a JSON-encoded body.
 *
 * @param int $status The HTTP status code
 * @param array $body The payload to JSON-encode as the response body
 * @return Psr7Response
 */
function json(int $status, array $body): Psr7Response
{
    return new Psr7Response($status, ['Content-Type' => 'application/json'], json_encode($body));
}

it('decodes a successful JSON response into an array', function () {
    [$client] = paystackClient([json(200, ['status' => true, 'message' => 'OK'])]);

    expect($client->send('GET', '/balance'))->toBe(['status' => true, 'message' => 'OK']);
});

it('sends the secret key as a bearer token', function () {
    [$client, $history] = paystackClient([json(200, ['status' => true])]);

    $client->send('GET', '/balance');

    expect($history[0]['request']->getHeaderLine('Authorization'))->toBe('Bearer ' . SECRET);
});

it('writes bool query parameters as true and false, as Paystack documents them', function () {
    [$client, $history] = paystackClient([json(200, ['status' => true])]);

    $client->send('GET', '/bank', ['query' => ['country' => 'ghana', 'use_cursor' => true, 'pay_with_bank' => false, 'perPage' => 50]]);

    parse_str($history[0]['request']->getUri()->getQuery(), $query);

    expect($query)->toBe(['country' => 'ghana', 'use_cursor' => 'true', 'pay_with_bank' => 'false', 'perPage' => '50']);
});

it('exposes the secret key', function () {
    expect((new Client('sk_test_xyz'))->getSecretKey())->toBe('sk_test_xyz');
});

it('maps Paystack errors to typed exceptions carrying the message and HTTP status', function (int $status, string $class) {
    [$client] = paystackClient([json($status, ['status' => false, 'message' => "Paystack says {$status}"])]);

    $result = $client->send('POST', '/transaction/initialize', ['json' => ['email' => 'a@b.com']]);

    expect($result)->toBeInstanceOf($class)
        ->and($result)->toBeInstanceOf(ApiException::class)
        ->and($result->getMessage())->toBe("Paystack says {$status}")
        ->and($result->getStatusCode())->toBe($status)
        ->and($result->getCode())->toBe($status)
        ->and($result->getMethod())->toBe('POST')
        ->and($result->getEndpoint())->toBe('/transaction/initialize')
        ->and($result->getResponseBody())->toBe(['status' => false, 'message' => "Paystack says {$status}"]);
})->with([
    'bad request' => [400, ValidationException::class],
    'unauthorized' => [401, AuthenticationException::class],
    'not found' => [404, NotFoundException::class],
    'unprocessable' => [422, ValidationException::class],
    'rate limited' => [429, RateLimitException::class],
    'server error' => [500, ServerErrorException::class],
    'unavailable' => [503, ServerErrorException::class],
    'other 4xx' => [409, ApiException::class],
]);

it('falls back to a clear message when Paystack sends no JSON body', function () {
    [$client] = paystackClient([new Psr7Response(502, [], '<html>Bad gateway</html>')]);

    $result = $client->send('GET', '/balance');

    expect($result)->toBeInstanceOf(ServerErrorException::class)
        ->and($result->getMessage())->toBe('Paystack is currently unavailable (HTTP 502).')
        ->and($result->getStatusCode())->toBe(502);
});

it('exposes Paystack\'s machine-readable error code', function () {
    [$client] = paystackClient([json(400, ['status' => false, 'message' => 'Invalid', 'code' => 'invalid_params'])]);

    expect($client->send('POST', '/charge')->getPaystackCode())->toBe('invalid_params');
});

it('rejects a successful response that is not JSON', function () {
    [$client] = paystackClient([new Psr7Response(200, [], 'not json')]);

    $result = $client->send('GET', '/balance');

    expect($result)->toBeInstanceOf(ApiException::class)
        ->and($result->getMessage())->toContain('not valid JSON');
});

it('maps a transport failure to a ConnectionException without the query string', function () {
    [$client] = paystackClient([
        new ConnectException(
            'cURL error 28: Operation timed out for https://api.paystack.co/bank/resolve?account_number=0123456789&bank_code=058',
            new Request('GET', '/bank/resolve'),
        ),
    ]);

    $result = $client->send('GET', '/bank/resolve', ['query' => ['account_number' => '0123456789']]);

    expect($result)->toBeInstanceOf(ConnectionException::class)
        ->and($result->getMessage())->toContain('Operation timed out')
        ->and($result->getMessage())->not->toContain('0123456789')
        ->and($result->getEndpoint())->toBe('/bank/resolve');
});

it('throws instead of returning when the throw option is on', function () {
    [$client] = paystackClient([json(401, ['status' => false, 'message' => 'Invalid key'])], ['throw' => true]);

    expect(fn () => $client->send('GET', '/balance'))
        ->toThrow(AuthenticationException::class, 'Invalid key');
});

it('redacts secret keys that appear in Paystack\'s message or body', function () {
    [$client] = paystackClient([json(400, ['status' => false, 'message' => 'Key ' . SECRET . ' is not allowed', 'meta' => ['key' => SECRET]])]);

    $result = $client->send('GET', '/balance');

    expect($result->getMessage())->toBe('Key [redacted] is not allowed')
        ->and(json_encode($result->getResponseBody()))->not->toContain(SECRET);
});

it('never chains the HTTP exception, which holds the Authorization header', function () {
    [$client] = paystackClient([
        new ConnectException('timeout', new Request('GET', '/balance', ['Authorization' => 'Bearer ' . SECRET])),
    ]);

    $result = $client->send('GET', '/balance');

    expect($result->getPrevious())->toBeNull()
        ->and(print_r($result, true))->not->toContain(SECRET)
        ->and((string) $result)->not->toContain(SECRET);
});

it('keeps the secret key out of debug output', function () {
    $client = new Client(SECRET);

    expect(print_r($client, true))->not->toContain(SECRET)
        ->and(print_r($client, true))->toContain('[redacted]');
});

it('refuses to be serialized, so a key cannot leak into a queue payload', function () {
    expect(fn () => serialize(new Client(SECRET)))->toThrow(LogicException::class, 'cannot be serialized');
});

it('calls public endpoints without a secret key and without an Authorization header', function (string $endpoint) {
    [$client, $history] = paystackClient([json(200, ['status' => true, 'data' => []])], key: null);

    expect($client->send('GET', $endpoint))->toBe(['status' => true, 'data' => []])
        ->and($history[0]['request']->hasHeader('Authorization'))->toBeFalse();
})->with(['/bank', '/country', '/address_verification/states', '/decision/bin/539983']);

it('fails clearly, before sending anything, when a keyed endpoint is called without a key', function () {
    [$client, $history] = paystackClient([json(200, ['status' => true])], key: null);

    expect(fn () => $client->send('POST', '/transaction/initialize'))
        ->toThrow(MissingSecretKeyException::class, 'A Paystack secret key is required to call POST /transaction/initialize');

    expect($history)->toHaveCount(0);
});

it('throws MissingSecretKeyException even when the throw option is off', function () {
    [$client] = paystackClient([], ['throw' => false], key: null);

    expect(fn () => $client->send('GET', '/balance'))->toThrow(MissingSecretKeyException::class);
});

it('treats a blank secret key as no key', function (string $blank) {
    expect((new Client($blank))->getSecretKey())->toBeNull();
})->with(['', '   ']);

it('applies sensible default timeouts', function () {
    [$client, $history] = paystackClient([json(200, ['status' => true])]);

    $client->send('GET', '/balance');

    expect($history[0]['options']['timeout'])->toBe(30.0)
        ->and($history[0]['options']['connect_timeout'])->toBe(10.0);
});

it('applies configured timeouts', function () {
    [$client, $history] = paystackClient([json(200, ['status' => true])], ['timeout' => '5', 'connect_timeout' => 2]);

    $client->send('GET', '/balance');

    expect($history[0]['options']['timeout'])->toBe(5.0)
        ->and($history[0]['options']['connect_timeout'])->toBe(2.0);
});

it('accepts a ClientOptions instance', function () {
    $client = new Client(SECRET, options: new ClientOptions(timeout: 12, retries: 1));

    expect($client->getOptions()->timeout)->toBe(12.0)
        ->and($client->getOptions()->retries)->toBe(1);
});

it('does not retry by default', function () {
    [$client, $history] = paystackClient([json(503, []), json(200, ['status' => true])]);

    expect($client->send('GET', '/bank'))->toBeInstanceOf(ServerErrorException::class)
        ->and($history)->toHaveCount(1);
});

it('retries a GET after a 5xx and returns the eventual success', function () {
    [$client, $history] = paystackClient([json(503, []), json(502, []), json(200, ['status' => true])], ['retries' => 2]);

    expect($client->send('GET', '/bank'))->toBe(['status' => true])
        ->and($history)->toHaveCount(3);
});

it('retries a GET after a connection error', function () {
    [$client, $history] = paystackClient([
        new ConnectException('timeout', new Request('GET', '/bank')),
        json(200, ['status' => true]),
    ], ['retries' => 1]);

    expect($client->send('GET', '/bank'))->toBe(['status' => true])
        ->and($history)->toHaveCount(2);
});

it('never retries a POST after a 5xx, because Paystack may have processed it', function () {
    [$client, $history] = paystackClient([json(503, []), json(200, ['status' => true])], ['retries' => 3]);

    expect($client->send('POST', '/transfer'))->toBeInstanceOf(ServerErrorException::class)
        ->and($history)->toHaveCount(1);
});

it('retries a POST after a 429, because Paystack rejected it unprocessed', function () {
    [$client, $history] = paystackClient([json(429, []), json(200, ['status' => true])], ['retries' => 1]);

    expect($client->send('POST', '/transfer'))->toBe(['status' => true])
        ->and($history)->toHaveCount(2);
});

it('stops after the configured number of retries', function () {
    [$client, $history] = paystackClient([json(503, []), json(503, []), json(503, []), json(200, [])], ['retries' => 2]);

    expect($client->send('GET', '/bank'))->toBeInstanceOf(ServerErrorException::class)
        ->and($history)->toHaveCount(3);
});

it('does not retry client errors', function () {
    [$client, $history] = paystackClient([json(404, []), json(200, [])], ['retries' => 3]);

    expect($client->send('GET', '/transaction/1'))->toBeInstanceOf(NotFoundException::class)
        ->and($history)->toHaveCount(1);
});

it('returns PaystackException subclasses so services can wrap them in a failed Response', function () {
    [$client] = paystackClient([json(500, [])]);

    expect($client->send('GET', '/balance'))->toBeInstanceOf(PaystackException::class);
});
