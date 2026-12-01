<?php

/**
 * Provider must match the provider codes on Paystack's payment channels page
 * (https://paystack.com/docs/payments/payment-channels/), grouped by the Charge API
 * object that takes them. Change this list only when Paystack's docs change.
 */

use Faridibin\Paystack\Enums\Provider;

it('has exactly the provider codes in Paystack\'s docs', function () {
    $docs = [
        'mobile_money' => ['mtn', 'atl', 'vod', 'mpesa', 'orange', 'wave', 'mpesa_offline', 'mptill'],
        'eft' => ['ozow'],
        'qr' => ['scan-to-pay'],
    ];
    $docs = array_merge(...array_values($docs));

    $ours = array_map(fn (Provider $p) => $p->value, Provider::cases());
    sort($ours);
    sort($docs);

    expect($ours)->toBe($docs);
});

it('keeps the old case names working', function () {
    expect(Provider::VODAFONE)->toBe(Provider::TELECEL)
        ->and(Provider::VODAFONE->value)->toBe('vod')
        ->and(Provider::AIRTEL_TIGO)->toBe(Provider::AT_AIRTEL)
        ->and(Provider::AIRTEL_TIGO->value)->toBe('atl');
});
