<?php

/**
 * Responses must load whatever Paystack adds or reshapes, because a crash in
 * verify() turns a successful charge into an exception.
 */

use Faridibin\Paystack\Contracts\ClientInterface;
use Faridibin\Paystack\DataTransferObjects\Generic;
use Faridibin\Paystack\DataTransferObjects\Miscellaneous\Logs\HistoryDTO;
use Faridibin\Paystack\DataTransferObjects\Miscellaneous\Logs\LogDTO;
use Faridibin\Paystack\DataTransferObjects\Miscellaneous\StateDTO;
use Faridibin\Paystack\DataTransferObjects\Payments\Transactions\TransactionDTO;
use Faridibin\Paystack\DataTransferObjects\Response;
use Faridibin\Paystack\Enums\Status;
use Faridibin\Paystack\Services\Payments\Transactions\Transactions;
use Faridibin\Paystack\Services\Transfers\Control;
use Faridibin\Paystack\Services\Transfers\Recipients;
use Faridibin\Paystack\Support\Hydrator;

/**
 * A verify response with a field Paystack added inside `log` and numbers sent as strings.
 *
 * @return array
 */
function reshapedVerifyResponse(): array
{
    return [
        'status' => true,
        'message' => 'Verification successful',
        'data' => [
            'id' => '4099260516',
            'reference' => 're4lyvq3s3',
            'order_id' => '1234',
            'amount' => 40333,
            'fees' => '10283',
            'status' => 'success',
            'currency' => 'EGP',
            'paid_at' => '2024-08-22T09:15:02.000Z',
            'brand_new_field' => ['anything' => true],
            'log' => [
                'start_time' => 1724318098,
                'time_spent' => '4',
                'attempts' => 1,
                'errors' => 0,
                'success' => 'true',
                'mobile' => 0,
                'input' => [],
                'history' => [
                    ['type' => 'action', 'message' => 'Attempted to pay with card', 'time' => '3', 'extra' => 'x'],
                ],
                'brand_new_log_field' => 'x',
            ],
        ],
    ];
}

it('verifies a transaction when Paystack adds fields and sends numbers as strings', function () {
    $client = Mockery::mock(ClientInterface::class);
    $client->shouldReceive('send')->andReturn(reshapedVerifyResponse());

    $response = (new Transactions(client: $client))->verify('re4lyvq3s3');
    $transaction = $response->getData();

    expect($transaction)->toBeInstanceOf(TransactionDTO::class)
        ->and($transaction->id)->toBe(4099260516)
        ->and($transaction->order_id)->toBe(1234)
        ->and($transaction->fees)->toBe(10283)
        ->and($transaction->status)->toBe(Status::SUCCESS)
        ->and($transaction->log)->toBeInstanceOf(LogDTO::class)
        ->and($transaction->log->time_spent)->toBe(4)
        ->and($transaction->log->success)->toBeTrue()
        ->and($transaction->log->mobile)->toBeFalse()
        ->and($transaction->log->history->get()[0])->toBeInstanceOf(HistoryDTO::class)
        ->and($transaction->log->history->get()[0]->time)->toBe(3);

    Mockery::close();
});

it('keeps every field Paystack sent in getRaw(), and get() falls back to it', function () {
    $response = new Response(reshapedVerifyResponse(), TransactionDTO::class);

    expect($response->getData()->currency)->toBeNull()
        ->and($response->getRaw())->toBe(reshapedVerifyResponse())
        ->and($response->get('currency'))->toBe('EGP')
        ->and($response->get('brand_new_field'))->toBe(['anything' => true])
        ->and($response->get('status'))->toBe('success')
        ->and($response->get('missing', 'default'))->toBe('default');
});

it('has an empty getRaw() when the request failed before Paystack answered', function () {
    expect((new Response(new Exception('Connection refused')))->getRaw())->toBe([]);
});

it('leaves out a value it cannot convert, so the field keeps its default', function () {
    $dto = Hydrator::make(TransactionDTO::class, ['reference' => 'ref_1', 'fees' => ['not' => 'a number'], 'order_id' => '12.5']);

    expect($dto->reference)->toBe('ref_1')
        ->and($dto->fees)->toBeNull()
        ->and($dto->order_id)->toBeNull();
});

it('drops fields a DTO without a catch-all does not declare', function () {
    $state = Hydrator::make(StateDTO::class, ['name' => 'Lagos', 'slug' => 'lagos', 'abbreviation' => 'LA', 'country' => 'NG']);

    expect($state->name)->toBe('Lagos')
        ->and($state->abbreviation)->toBe('LA');
});

it('converts only when nothing is lost', function (mixed $sent, mixed $expected) {
    $dto = Hydrator::make(TransactionDTO::class, ['amount' => $sent]);

    expect($dto->amount)->toBe($expected);
})->with([
    'int stays int' => [500, 500],
    'string stays string' => ['500', '500'],
    'whole float becomes int' => [500.0, 500],
    'fractional float becomes string' => [500.5, '500.5'],
]);

it('lists balances, which come back without a DTO class', function () {
    $client = Mockery::mock(ClientInterface::class);
    $client->shouldReceive('send')->with('GET', '/balance')->andReturn([
        'status' => true,
        'message' => 'Balances retrieved',
        'data' => [['currency' => 'GHS', 'balance' => 1700000], ['currency' => 'USD', 'balance' => 0]],
    ]);

    $response = (new Control(client: $client))->checkBalance();
    $balances = $response->getData()->get();

    expect($response->isCollection())->toBeTrue()
        ->and($balances)->toHaveCount(2)
        ->and($balances[0])->toBeInstanceOf(Generic::class)
        ->and($balances[0]->currency)->toBe('GHS')
        ->and($balances[0]->balance)->toBe(1700000);

    Mockery::close();
});

it('creates a recipient, whose single object came back marked as a list', function () {
    $client = Mockery::mock(ClientInterface::class);
    $client->shouldReceive('send')->with('POST', '/transferrecipient', Mockery::any())->andReturn([
        'status' => true,
        'message' => 'Transfer recipient created successfully',
        'data' => ['recipient_code' => 'RCP_t0ya41mp35flk40', 'type' => 'nuban', 'details' => ['bank_code' => '058']],
    ]);

    $response = (new Recipients(client: $client))->createRecipient('nuban', 'Tolu Robert', '01000000010', '058');

    expect($response->isCollection())->toBeFalse()
        ->and($response->getData())->toBeInstanceOf(Generic::class)
        ->and($response->getData()->recipient_code)->toBe('RCP_t0ya41mp35flk40')
        ->and($response->get('recipient_code'))->toBe('RCP_t0ya41mp35flk40');

    Mockery::close();
});

it('returns data that is not an array as it is', function () {
    $response = new Response(['status' => true, 'message' => 'OTP sent', 'data' => 'queued'], null, true);

    expect($response->getData())->toBe('queued')
        ->and($response->isCollection())->toBeFalse();
});

it('serializes dates as ISO 8601 with their offset, whatever the app timezone', function () {
    $previous = date_default_timezone_get();
    date_default_timezone_set('Africa/Lagos');

    try {
        $array = (new Response(reshapedVerifyResponse(), TransactionDTO::class))->getData()->toArray();

        expect($array['paidAt'])->toBe('2024-08-22T09:15:02.000+00:00')
            ->and($array['log']['start_time'])->toBe('2024-08-22T09:14:58.000+00:00');
    } finally {
        date_default_timezone_set($previous);
    }
});

it('reads a Unix start_time as UTC and getEndTime() leaves start_time unchanged', function () {
    $log = new LogDTO(time_spent: 4, start_time: 1724318098);

    expect($log->getEndTime()->format(DateTimeInterface::ATOM))->toBe('2024-08-22T09:15:02+00:00')
        ->and($log->getEndTime()->format(DateTimeInterface::ATOM))->toBe('2024-08-22T09:15:02+00:00')
        ->and($log->start_time->format(DateTimeInterface::ATOM))->toBe('2024-08-22T09:14:58+00:00');
});
