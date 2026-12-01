<?php

use Faridibin\Paystack\Client;
use Faridibin\Paystack\Contracts\ClientInterface;
use Faridibin\Paystack\Contracts\Services\MiscellaneousInterface;
use Faridibin\Paystack\Contracts\Services\Payments\CustomersInterface;
use Faridibin\Paystack\Contracts\Services\Payments\Transactions\TransactionsInterface;
use Faridibin\Paystack\Exceptions\MissingSecretKeyException;
use Faridibin\Paystack\Exceptions\PaystackException;
use Faridibin\Paystack\Health;
use Faridibin\Paystack\Paystack;
use Faridibin\Paystack\Services\Miscellaneous;
use Faridibin\Paystack\Services\Payments\Customers;
use Faridibin\Paystack\Services\Payments\Transactions\Transactions;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response as Psr7Response;
use Mockery\MockInterface;

beforeEach(function () {
    $this->client = Mockery::mock(ClientInterface::class);
    $this->paystack = new Paystack('sk_test_abc', $this->client);
});

afterEach(fn() => Mockery::close());

it('can be created without a secret key', function () {
    $paystack = new Paystack();

    expect($paystack->hasSecretKey())->toBeFalse()
        ->and($paystack->getClient())->toBeInstanceOf(Client::class);
});

it('calls a public endpoint through a service without a secret key', function () {
    $history = new ArrayObject();
    $stack = HandlerStack::create(new MockHandler([
        new Psr7Response(200, [], json_encode(['status' => true, 'message' => 'Banks retrieved', 'data' => [['name' => 'Access Bank']]])),
    ]));
    $stack->push(Middleware::history($history));

    $paystack = (new Paystack(options: ['handler' => $stack]))
        ->registerService('miscellaneous', Miscellaneous::class, MiscellaneousInterface::class);

    $response = $paystack->miscellaneous()->listBanks('nigeria');

    expect($response->getStatus())->toBeTrue()
        ->and($response->getMessage())->toBe('Banks retrieved')
        ->and($history[0]['request']->getUri()->getPath())->toBe('/bank')
        ->and($history[0]['request']->hasHeader('Authorization'))->toBeFalse();
});

it('fails clearly when a keyless instance calls a keyed endpoint', function () {
    $paystack = (new Paystack())
        ->registerService('transactions', Transactions::class, TransactionsInterface::class);

    expect(fn () => $paystack->transactions()->initialize(5000, 'a@b.com'))
        ->toThrow(MissingSecretKeyException::class, 'POST /transaction/initialize');
});

it('passes transport options to the default client', function () {
    $paystack = new Paystack('sk_test_abc', options: ['timeout' => 7, 'retries' => 2, 'throw' => true]);

    expect($paystack->hasSecretKey())->toBeTrue()
        ->and($paystack->getClient()->getOptions()->timeout)->toBe(7.0)
        ->and($paystack->getClient()->getOptions()->retries)->toBe(2)
        ->and($paystack->getClient()->getOptions()->throw)->toBeTrue();
});

it('uses an injected client as-is', function () {
    expect($this->paystack->getClient())->toBe($this->client);
});

it('refuses to be serialized, so a key cannot leak into a queue payload', function () {
    expect(fn () => serialize(new Paystack('sk_test_abc')))
        ->toThrow(LogicException::class, 'cannot be serialized');
});

it('resolves the health service', function () {
    expect($this->paystack->health())->toBeInstanceOf(Health::class);
});

it('resolves a registered service', function () {
    $this->paystack->registerService('transactions', Transactions::class, TransactionsInterface::class);

    expect($this->paystack->transactions())->toBeInstanceOf(Transactions::class);
});

it('caches service instances', function () {
    $this->paystack->registerService('customers', Customers::class, CustomersInterface::class);

    $first = $this->paystack->customers();
    $second = $this->paystack->customers();

    expect($first)->toBe($second);
});

it('throws for an unknown service', function () {
    $this->paystack->unknown();
})->throws(PaystackException::class, 'Service [unknown] not found.');

it('registers multiple services at once', function () {
    $this->paystack->registerServices([
        'transactions' => [Transactions::class, TransactionsInterface::class],
        'customers' => [Customers::class, CustomersInterface::class],
    ]);

    expect($this->paystack->transactions())->toBeInstanceOf(Transactions::class)
        ->and($this->paystack->customers())->toBeInstanceOf(Customers::class);
});
