<?php

use Faridibin\Paystack\Exceptions\PaystackException;
use Faridibin\Paystack\Webhook;

$secretKey = 'sk_test_abc123';
$sign = fn(string $payload) => hash_hmac('sha512', $payload, $secretKey);

it('passes a valid signature', function () use ($secretKey, $sign) {
    $payload = json_encode(['event' => 'charge.success', 'data' => []]);

    expect(Webhook::validateSignature($payload, $sign($payload), $secretKey))
        ->toBeInstanceOf(Webhook::class);
});

it('throws on invalid signature', function () use ($secretKey) {
    Webhook::validateSignature('payload', 'bad-signature', $secretKey);
})->throws(PaystackException::class, 'Invalid signature');

it('throws when secret key is empty', function () {
    Webhook::validateSignature('payload', 'sig', '');
})->throws(PaystackException::class, 'No secret key provided');

it('passes a whitelisted IP', function () {
    expect(Webhook::isIpWhitelisted('52.31.139.75'))
        ->toBeInstanceOf(Webhook::class);
});

it('throws for a non-whitelisted IP', function () {
    Webhook::isIpWhitelisted('1.2.3.4');
})->throws(PaystackException::class, 'IP not whitelisted');

it('accepts all three Paystack whitelisted IPs', function () {
    $ips = ['52.31.139.75', '52.49.173.169', '52.214.14.220'];

    foreach ($ips as $ip) {
        expect(Webhook::isIpWhitelisted($ip))->toBeInstanceOf(Webhook::class);
    }
});

it('keeps the secret key out of the trace when the signature is invalid', function () {
    try {
        Webhook::validateSignature('{}', 'bad-signature', 'sk_live_WEBHOOKSECRET');
        $this->fail('Expected PaystackException');
    } catch (\Faridibin\Paystack\Exceptions\PaystackException $e) {
        expect($e->getTraceAsString())->not->toContain('sk_live_WEBHOOK')
            ->and(print_r($e->getTrace(), true))->not->toContain('sk_live_WEBHOOKSECRET');
    }
});

it('accepts an IP from a list the app passes in, and only from that list', function () {
    $ips = ['10.0.0.1', ' 10.0.0.2 '];

    expect(Webhook::isIpWhitelisted('10.0.0.1', $ips))->toBeInstanceOf(Webhook::class)
        ->and(Webhook::isIpWhitelisted('10.0.0.2', $ips))->toBeInstanceOf(Webhook::class)
        ->and(fn () => Webhook::isIpWhitelisted('52.31.139.75', $ips))
        ->toThrow(PaystackException::class, 'IP not whitelisted');
});

it('uses Paystack\'s IPs when the list is null or empty', function (?array $ips) {
    foreach (Webhook::PAYSTACK_WHITELISTED_IPS as $ip) {
        expect(Webhook::isIpWhitelisted($ip, $ips))->toBeInstanceOf(Webhook::class);
    }

    expect(fn () => Webhook::isIpWhitelisted('1.2.3.4', $ips))
        ->toThrow(PaystackException::class, 'IP not whitelisted');
})->with([
    'null' => [null],
    'empty' => [[]],
    'blank entries' => [['', '  ']],
]);

it('rejects a signature of a different length without a warning', function () use ($secretKey) {
    Webhook::validateSignature('payload', '', $secretKey);
})->throws(PaystackException::class, 'Invalid signature');
