<?php

declare(strict_types=1);

namespace Faridibin\Paystack\Enums;

/**
 * Represents the source of funds for a transfer.
 *
 * Paystack's transfer docs (https://paystack.com/docs/api/transfer/) allow "Only balance for now".
 */
enum TransferSource: string
{
    case BALANCE = 'balance';
}
