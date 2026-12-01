<?php

use Faridibin\Paystack\Exceptions\ApiException;
use Faridibin\Paystack\Exceptions\AuthenticationException;
use Faridibin\Paystack\Exceptions\NotFoundException;
use Faridibin\Paystack\Exceptions\PaystackException;
use Faridibin\Paystack\Exceptions\RateLimitException;
use Faridibin\Paystack\Exceptions\ServerErrorException;
use Faridibin\Paystack\Exceptions\ValidationException;

it('builds the most specific exception from a response', function (int $status, string $class) {
    $e = ApiException::fromResponse($status, ['status' => false, 'message' => 'From Paystack']);

    expect($e)->toBeInstanceOf($class)
        ->and($e->getMessage())->toBe('From Paystack')
        ->and($e->getStatusCode())->toBe($status);
})->with([
    [400, ValidationException::class],
    [401, AuthenticationException::class],
    [403, ApiException::class],
    [404, NotFoundException::class],
    [422, ValidationException::class],
    [429, RateLimitException::class],
    [500, ServerErrorException::class],
]);

it('uses a fallback message when the body has none', function (mixed $body) {
    expect(ApiException::fromResponse(401, $body)->getMessage())->toBe('Paystack rejected the secret key (HTTP 401).');
})->with([[null], [[]], [['message' => '']], ['<html>']]);

it('keeps every HTTP error catchable as ApiException and PaystackException', function () {
    foreach ([401, 404, 422, 429, 503] as $status) {
        expect(ApiException::fromResponse($status, []))
            ->toBeInstanceOf(ApiException::class)
            ->toBeInstanceOf(PaystackException::class);
    }
});

it('keeps the pre-0.4 constructors working', function () {
    expect((new AuthenticationException())->getMessage())->toBe('Invalid API key provided')
        ->and((new AuthenticationException())->getCode())->toBe(401)
        ->and((new RateLimitException())->getCode())->toBe(429)
        ->and((new RateLimitException('Slow down', ['x' => 1]))->getErrorsBag())->toBe(['x' => 1])
        ->and((new ValidationException('Bad', ['email' => 'invalid']))->getErrors())->toBe(['email' => 'invalid'])
        ->and((new ValidationException('Bad'))->getCode())->toBe(422)
        ->and((new ApiException('Oops'))->getCode())->toBe(400);
});

it('redacts secret keys in any exception, including ones the app builds', function () {
    $e = new PaystackException('Failed with sk_live_abc123', 0, ['key' => 'sk_live_abc123']);

    expect($e->getMessage())->toBe('Failed with [redacted]')
        ->and($e->getErrorsBag())->toBe(['key' => '[redacted]']);
});

it('records the failed request without its query string', function () {
    $e = (new ApiException('x'))->withRequest('post', 'transfer?reference=abc');

    expect($e->getMethod())->toBe('POST')
        ->and($e->getEndpoint())->toBe('/transfer');
});
