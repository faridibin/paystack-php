<?php

declare(strict_types=1);

namespace Faridibin\Paystack\Enums;

/**
 * Represents the types of transfer recipients.
 *
 * Matches the recipient types in Paystack's docs
 * (https://paystack.com/docs/transfers/creating-transfer-recipients/): the types
 * table, plus mobile_money_business from the page's Kenya section.
 */
enum RecipientType: string
{
    case GHIPSS = 'ghipss';
    case MOBILE_MONEY = 'mobile_money';
    case MOBILE_MONEY_BUSINESS = 'mobile_money_business';
    case KEPSS = 'kepss';
    case NUBAN = 'nuban';
    case BASA = 'basa';
    case AUTHORIZATION = 'authorization';

    /**
     * Get the description of the recipient type.
     *
     * @return string
     */
    public function getDescription(): string
    {
        return match ($this) {
            self::GHIPSS => 'Ghana Interbank Payment and Settlement Systems',
            self::MOBILE_MONEY => 'Mobile Money or MoMo is an account tied to a mobile number',
            self::MOBILE_MONEY_BUSINESS => 'An M-PESA Paybill or Till number for a business in Kenya',
            self::KEPSS => 'Kenya Electronic Payment and Settlement System',
            self::NUBAN => 'Nigerian Uniform Bank Account Number',
            self::BASA => 'Banking Association South Africa',
            self::AUTHORIZATION => 'A reusable authorization code from a previous charge',
        };
    }

    /**
     * Get the currencies supported by the recipient type.
     *
     * @return array
     */
    public function getCurrencies(): array
    {
        return match ($this) {
            self::GHIPSS => ['GHS'],
            self::MOBILE_MONEY => ['GHS', 'KES'],
            self::MOBILE_MONEY_BUSINESS => ['KES'],
            self::KEPSS => ['KES', 'USD'],
            self::NUBAN => ['NGN'],
            self::BASA => ['ZAR'],
            self::AUTHORIZATION => array_map(
                fn (Currency $currency) => $currency->value,
                Currency::cases()
            ),
        };
    }
}
