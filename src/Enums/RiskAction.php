<?php

declare(strict_types=1);

namespace Faridibin\Paystack\Enums;

/**
 * Represents the risk action applied to a customer.
 *
 * Matches the risk_action values in Paystack's docs (https://paystack.com/docs/api/customer/).
 */
enum RiskAction: string
{
    case ALLOW = 'allow';
    case DENY = 'deny';
    case DEFAULT = 'default';
}
