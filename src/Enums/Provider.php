<?php

declare(strict_types=1);

namespace Faridibin\Paystack\Enums;

/**
 * Provider codes for the Charge API's channel objects, as listed on Paystack's
 * payment channels page (https://paystack.com/docs/payments/payment-channels/).
 *
 * - Mobile money (`mobile_money.provider`): MTN, AT_AIRTEL, TELECEL, MPESA,
 *   ORANGE, WAVE, plus Kenya's MPESA_OFFLINE and MPESA_TILL.
 * - EFT (`eft.provider`): OZOW, South Africa.
 * - QR code (`qr.provider`): SCAN_TO_PAY, South Africa.
 */
enum Provider: string
{
    /** MTN — Ghana and Côte d'Ivoire. */
    case MTN = 'mtn';

    /** ATMoney & Airtel Money — Ghana and Kenya. */
    case AT_AIRTEL = 'atl';

    /** Telecel (formerly Vodafone) — Ghana. */
    case TELECEL = 'vod';

    /** M-PESA — Kenya. */
    case MPESA = 'mpesa';

    /** Orange — Côte d'Ivoire. */
    case ORANGE = 'orange';

    /** Wave — Côte d'Ivoire. */
    case WAVE = 'wave';

    /** M-PESA Offline: the customer pays to Paystack's Paybill later — Kenya. */
    case MPESA_OFFLINE = 'mpesa_offline';

    /** M-PESA Till: charge another business's Till number — Kenya. */
    case MPESA_TILL = 'mptill';

    /** Ozow, the only EFT provider — South Africa. */
    case OZOW = 'ozow';

    /** Scan to Pay, for QR code payments — South Africa. */
    case SCAN_TO_PAY = 'scan-to-pay';

    /** @deprecated Use AT_AIRTEL; the docs list this code as "ATMoney & Airtel Money". */
    public const AIRTEL_TIGO = self::AT_AIRTEL;

    /** @deprecated Use TELECEL; Vodafone Ghana is now Telecel. */
    public const VODAFONE = self::TELECEL;
}
