<?php

declare(strict_types=1);

namespace Faridibin\Paystack\DataTransferObjects\Miscellaneous;

use DateTime;
use Faridibin\Paystack\Contracts\DataTransferObjects\DataTransferObject;
use Faridibin\Paystack\Enums\Currency;
use Faridibin\Paystack\Enums\BankType;
use Faridibin\Paystack\Traits\MapToArray;

/**
 * Data Transfer Object representing a bank supported by Paystack.
 */
class BankDTO implements DataTransferObject
{
    use MapToArray;

    /**
     * The currency of the bank
     *
     * Null when the bank's currency is not in Paystack's documented currency list
     * (the live bank list also has EGP and RWF banks).
     *
     * @var Currency|null $currency
     */
    public readonly ?Currency $currency;

    /**
     * The type of bank
     *
     * Null when the bank type is not one BankType models (the live bank list also
     * has bceao, bnr and iban banks).
     *
     * @var BankType|null $type
     */
    public readonly ?BankType $type;

    /**
     * The createdAt property of the bank
     *
     * @var DateTime $createdAt
     */
    public readonly ?DateTime $createdAt;

    /**
     * The updatedAt property of the bank
     *
     * @var DateTime $updatedAt
     */
    public readonly ?DateTime $updatedAt;

    /**
     * The Bank DTO constructor.
     *
     * @param int|null $id
     * @param string|null $name
     * @param string|null $slug
     * @param string|null $code
     * @param string|null $longcode
     * @param string|null $gateway
     * @param string|null $country
     * @param Currency|string|null $currency
     * @param BankType|string|null $type
     * @param bool|null $pay_with_bank
     * @param bool|null $supports_transfer
     * @param bool|null $available_for_direct_debit
     * @param bool|null $active
     * @param bool|null $is_deleted
     * @param DateTime|string|null $createdAt
     * @param DateTime|string|null $updatedAt
     * @param mixed ...$args Unknown fields from Paystack; ignored.
     *
     * Every field is optional and unknown fields are absorbed by `...$args`, so a
     * new field or a new currency/bank type from Paystack cannot break listBanks().
     */
    public function __construct(
        public readonly ?int $id = null,
        public readonly ?string $name = null,
        public readonly ?string $slug = null,
        public readonly ?string $code = null,
        public readonly ?string $longcode = null,
        public readonly ?string $gateway = null,
        public readonly ?string $country = null,
        Currency|string|null $currency = null,
        BankType|string|null $type = null,
        public readonly ?bool $pay_with_bank = null,
        public readonly ?bool $supports_transfer = null,
        public readonly ?bool $available_for_direct_debit = null,
        public readonly ?bool $active = null,
        public readonly ?bool $is_deleted = null,
        DateTime|string|null $createdAt = null,
        DateTime|string|null $updatedAt = null,

        ...$args
    ) {
        $this->currency = $currency instanceof Currency ? $currency : (\is_string($currency) ? Currency::tryFrom($currency) : null);
        $this->type = $type instanceof BankType ? $type : (\is_string($type) ? BankType::tryFrom($type) : null);

        $this->createdAt = $createdAt instanceof DateTime ? $createdAt : ($createdAt ? new DateTime($createdAt) : null);
        $this->updatedAt = $updatedAt instanceof DateTime ? $updatedAt : ($updatedAt ? new DateTime($updatedAt) : null);
    }
}
