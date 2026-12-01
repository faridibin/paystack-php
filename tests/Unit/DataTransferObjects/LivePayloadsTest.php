<?php

/**
 * Replays payloads captured from the live Paystack API (see tests/payloads).
 *
 * Paystack's live responses have drifted ahead of its OpenAPI spec: new countries
 * (Côte d'Ivoire, Egypt, Rwanda), currencies (XOF, EGP, RWF), bank types (bceao,
 * bnr, iban) and a field dropped from /country. Each of these used to crash
 * listBanks() or listCountries().
 *
 * The enums follow Paystack's docs, so XOF is a Currency case but EGP, RWF and
 * the bceao/bnr/iban bank types are not: they must load as null, not crash.
 */

use Faridibin\Paystack\Contracts\ClientInterface;
use Faridibin\Paystack\DataTransferObjects\Miscellaneous\BankDTO;
use Faridibin\Paystack\DataTransferObjects\Miscellaneous\CountryDTO;
use Faridibin\Paystack\DataTransferObjects\Payments\AuthorizationDTO;
use Faridibin\Paystack\DataTransferObjects\Payments\Transactions\TransactionDTO;
use Faridibin\Paystack\DataTransferObjects\Recurring\SubscriptionDTO;
use Faridibin\Paystack\Enums\Channels;
use Faridibin\Paystack\Enums\Currency;
use Faridibin\Paystack\Enums\Status;
use Faridibin\Paystack\Services\Miscellaneous;

/**
 * Load a captured live Paystack payload from tests/payloads as a decoded array.
 *
 * @param string $name The payload file name, without the .json extension
 * @return array
 */
function livePayload(string $name): array
{
    return json_decode(file_get_contents(__DIR__ . "/../../payloads/{$name}.json"), true);
}

it('hydrates every live bank, with undocumented currencies and bank types as null', function () {
    $documentedCurrencies = ['NGN', 'USD', 'GHS', 'ZAR', 'KES', 'XOF'];
    $modelledTypes = ['ghipss', 'mobile_money', 'kepss', 'mobile_money_business', 'nuban', 'basa'];

    $banks = livePayload('live-banks');

    expect(array_column($banks, 'currency'))->toContain('EGP', 'RWF')
        ->and(array_column($banks, 'type'))->toContain('bceao', 'bnr', 'iban');

    foreach ($banks as $bank) {
        $dto = new BankDTO(...$bank);

        expect($dto->name)->toBe($bank['name'])
            ->and($dto->currency?->value)->toBe(\in_array($bank['currency'], $documentedCurrencies, true) ? $bank['currency'] : null)
            ->and($dto->type?->value)->toBe(\in_array($bank['type'], $modelledTypes, true) ? $bank['type'] : null);
    }
});

it('hydrates the live country list, which no longer sends can_go_live_automatically', function () {
    $countries = array_map(fn (array $c) => new CountryDTO(...$c), livePayload('live-countries'));

    expect($countries)->toHaveCount(7)
        ->and(array_map(fn (CountryDTO $c) => $c->iso_code, $countries))->toBe(['NG', 'GH', 'ZA', 'KE', 'CI', 'EG', 'RW'])
        ->and($countries[0]->can_go_live_automatically)->toBeNull();

    expect(array_map(fn (CountryDTO $c) => Currency::tryFrom((string) $c->default_currency_code)?->value, $countries))
        ->toBe(['NGN', 'GHS', 'ZAR', 'KES', 'XOF', null, null]);
});

it('returns the live bank and country lists through the services without crashing', function () {
    $client = Mockery::mock(ClientInterface::class);
    $client->shouldReceive('send')->with('GET', '/bank', Mockery::any())
        ->andReturn(['status' => true, 'message' => 'Banks retrieved', 'data' => livePayload('live-banks')]);
    $client->shouldReceive('send')->with('GET', '/country')
        ->andReturn(['status' => true, 'message' => 'Countries retrieved', 'data' => livePayload('live-countries')]);

    $misc = new Miscellaneous(client: $client);

    expect($misc->listBanks('rwanda')->getData()->get())->toHaveCount(15)
        ->and($misc->listCountries()->getData()->get())->toHaveCount(7);

    Mockery::close();
});

it('tolerates values Paystack adds after this release', function () {
    $bank = new BankDTO(name: 'Future Bank', currency: 'ABC', type: 'some_new_rail', brand_new_field: true);

    expect($bank->currency)->toBeNull()
        ->and($bank->type)->toBeNull()
        ->and($bank->name)->toBe('Future Bank');

    $tx = new TransactionDTO(reference: 'ref', currency: 'ABC', channel: 'hologram', status: 'teleported');
    expect($tx->currency)->toBeNull()->and($tx->channel)->toBeNull()->and($tx->status)->toBeNull();

    expect((new SubscriptionDTO(status: 'paused_for_reasons'))->status)->toBe(Status::UNKNOWN)
        ->and((new AuthorizationDTO(exp_month: '13'))->exp_month)->toBeNull();
});

it('knows the channels added to the spec for transaction initialize', function () {
    expect(Channels::from('apple_pay'))->toBe(Channels::APPLE_PAY)
        ->and(Channels::from('capitec_pay'))->toBe(Channels::CAPITEC_PAY)
        ->and(Channels::from('payattitude'))->toBe(Channels::PAYATTITUDE)
        ->and((new TransactionDTO(channel: 'apple_pay'))->channel)->toBe(Channels::APPLE_PAY);
});
