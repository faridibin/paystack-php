<?php

/**
 * Currency must match the supported currency table in Paystack's docs
 * (https://paystack.com/docs/api/) exactly: the same currencies, subunits,
 * descriptions and transaction minimums. Change this table only when Paystack's
 * docs change.
 */

use Faridibin\Paystack\Enums\Currency;

const PAYSTACK_DOCS_CURRENCIES = [
    // code => [subunit, description, transaction minimum]; null subunit is "-" in the docs.
    'NGN' => ['Kobo', 'Nigerian Naira', 50.00],
    'USD' => ['Cent', 'US Dollar', 2.00],
    'GHS' => ['Pesewa', 'Ghanaian Cedi', 0.10],
    'ZAR' => ['Cent', 'South African Rand', 1.00],
    'KES' => ['Cent', 'Kenyan Shilling', 3.00],
    'XOF' => [null, 'West African CFA Franc', 1.00],
];

it('has exactly the currencies in Paystack\'s docs', function () {
    expect(array_map(fn (Currency $c) => $c->value, Currency::cases()))
        ->toBe(array_keys(PAYSTACK_DOCS_CURRENCIES));
});

it('uses the subunit, description and transaction minimum from Paystack\'s docs', function (string $code, ?string $subunit, string $description, float $minimum) {
    $currency = Currency::from($code);

    expect($currency->getBaseUnit())->toBe($subunit)
        ->and($currency->getDescription())->toBe($description)
        ->and($currency->getTransactionMinimum())->toBe($minimum);
})->with(array_map(
    fn (string $code, array $row) => [$code, ...$row],
    array_keys(PAYSTACK_DOCS_CURRENCIES),
    PAYSTACK_DOCS_CURRENCIES,
));

it('does not know currencies outside the docs', function (string $code) {
    expect(Currency::tryFrom($code))->toBeNull();
})->with(['EGP', 'RWF']);
