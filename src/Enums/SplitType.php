<?php

declare(strict_types=1);

namespace Faridibin\Paystack\Enums;

/**
 * Represents the type of split transaction.
 *
 * Matches the split type in Paystack's split docs (https://paystack.com/docs/api/split/).
 */
enum SplitType: string
{
    case PERCENTAGE = 'percentage';
    case FLAT = 'flat';
}
