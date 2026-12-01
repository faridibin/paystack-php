<?php

declare(strict_types=1);

namespace Faridibin\Paystack\Enums;

/**
 * Represents the supported currencies on the Paystack platform.
 *
 * The cases, subunits, descriptions and transaction minimums match the supported
 * currency table in Paystack's docs (https://paystack.com/docs/api/), and nothing
 * else. Paystack's API can return other currencies (e.g. on banks it lists); those
 * parse to null rather than a case here.
 *
 * Amounts are sent to the API in the subunit: the main amount multiplied by 100.
 * Per the docs this applies to XOF too, even though XOF has no subunit.
 */
enum Currency: string
{
    case NGN = 'NGN';
    case USD = 'USD';
    case GHS = 'GHS';
    case ZAR = 'ZAR';
    case KES = 'KES';
    case XOF = 'XOF';

    /**
     * Get the base unit (subunit) of the currency.
     *
     * Null for XOF, which Paystack's docs list without a subunit (XOF amounts are
     * still multiplied by 100 when sent to the API).
     *
     * @return string|null
     */
    public function getBaseUnit(): ?string
    {
        return match ($this) {
            self::NGN => 'Kobo',
            self::USD => 'Cent',
            self::GHS => 'Pesewa',
            self::ZAR => 'Cent',
            self::KES => 'Cent',
            self::XOF => null,
        };
    }

    /**
     * Get the description of the currency.
     *
     * @return string
     */
    public function getDescription(): string
    {
        return match ($this) {
            self::NGN => 'Nigerian Naira',
            self::USD => 'US Dollar',
            self::GHS => 'Ghanaian Cedi',
            self::ZAR => 'South African Rand',
            self::KES => 'Kenyan Shilling',
            self::XOF => 'West African CFA Franc',
        };
    }

    /**
     * Get the smallest amount Paystack accepts for a transaction in this currency.
     *
     * In the main unit, as the docs list it (e.g. 50.00 for ₦50.00). Multiply by
     * 100 to compare with an API amount, which is in the subunit.
     *
     * @return float
     */
    public function getTransactionMinimum(): float
    {
        return match ($this) {
            self::NGN => 50.00,
            self::USD => 2.00,
            self::GHS => 0.10,
            self::ZAR => 1.00,
            self::KES => 3.00,
            self::XOF => 1.00,
        };
    }

    /**
     * Get the locale of the currency.
     *
     * @return string
     */
    public function getLocale(): string
    {
        return match ($this) {
            self::NGN => 'en_NG',
            self::USD => 'en_US',
            self::GHS => 'en_GH',
            self::ZAR => 'en_ZA',
            self::KES => 'en_KE',
            self::XOF => 'fr_CI',
        };
    }
}
