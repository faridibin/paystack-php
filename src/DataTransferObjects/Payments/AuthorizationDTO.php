<?php

declare(strict_types=1);

namespace Faridibin\Paystack\DataTransferObjects\Payments;

use Faridibin\Paystack\Contracts\DataTransferObjects\DataTransferObject;
use Faridibin\Paystack\Enums\Channels;
use Faridibin\Paystack\Enums\Month;
use Faridibin\Paystack\Traits\MapToArray;

/**
 * Data Transfer Object representing a Paystack payment authorization.
 *
 * Encapsulates card or bank authorization details including channel, expiry,
 * and reusability status.
 */
class AuthorizationDTO implements DataTransferObject
{
    use MapToArray;

    /**
     * The channel of the authorization
     *
     * @var Channels $channel
     */
    public readonly ?Channels $channel;

    /**
     * The expiry month of the authorization
     *
     * @var Month $exp_month
     */
    public readonly ?Month $exp_month;

    /**
     * The reusable status of the authorization
     *
     * @var bool $reusable
     */
    public readonly ?bool $reusable;

    /**
     * The Authorization DTO constructor.
     *
     * @param string|null $authorization_code
     * @param string|null $bin
     * @param string|null $last4
     * @param string|null $exp_year
     * @param string|null $card_type
     * @param string|null $bank
     * @param string|null $country_code
     * @param string|null $country_name
     * @param string|null $mobile_money_number
     * @param string|null $brand
     * @param string|null $signature
     * @param string|null $account_name
     * @param string|null $description
     * @param string|null $receiver_bank
     * @param string|null $receiver_bank_account_number
     * @param bool|int|null $reusable
     * @param Month|string|int|null $exp_month
     * @param Channels|string|null $channel
     * @param mixed ...$args Unknown fields from Paystack; ignored.
     */
    public function __construct(
        public readonly ?string $authorization_code = null,
        public readonly ?string $bin = null,
        public readonly ?string $last4 = null,
        public readonly ?string $exp_year = null,
        public readonly ?string $card_type = null,
        public readonly ?string $bank = null,
        public readonly ?string $country_code = null,
        public readonly ?string $country_name = null,
        public readonly ?string $mobile_money_number = null,
        public readonly ?string $brand = null,
        public readonly ?string $signature = null,
        public readonly ?string $account_name = null,
        public readonly ?string $description = null,
        public readonly ?string $receiver_bank = null,
        public readonly ?string $receiver_bank_account_number = null,
        bool|int|null $reusable = null,
        Month|string|int|null $exp_month = null,
        Channels|string|null $channel = null,
        ...$args
    ) {
        $this->channel = $channel instanceof Channels
            ? $channel
            : (is_string($channel) && $channel !== '' ? Channels::tryFrom($channel) : null);

        $this->exp_month = $exp_month instanceof Month
            ? $exp_month
            : ($exp_month !== null && $exp_month !== '' ? Month::tryFromValue($exp_month) : null);

        $this->reusable = $reusable !== null ? (bool) $reusable : null;
    }
}
