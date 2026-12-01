<?php

declare(strict_types=1);

namespace Faridibin\Paystack\Enums;

/**
 * Represents dispute resolution options.
 *
 * Matches the accepted resolution values in Paystack's docs (https://paystack.com/docs/api/dispute/).
 */
enum Resolution: string
{
    case MERCHANT_ACCEPTED = 'merchant-accepted';
    case DECLINED = 'declined';
}
