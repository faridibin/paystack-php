<?php

declare(strict_types=1);

namespace Faridibin\Paystack\Enums;

/**
 * Defines who bears the Paystack transaction charges.
 *
 * Matches bearer_type in Paystack's split docs (https://paystack.com/docs/api/split/).
 */
enum Bearer: string
{
    case ACCOUNT = 'account';
    case SUB_ACCOUNT = 'subaccount';
    case ALL_PROPORTIONAL = 'all-proportional';
    case ALL = 'all';
}
