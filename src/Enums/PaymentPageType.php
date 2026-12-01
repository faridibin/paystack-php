<?php

declare(strict_types=1);

namespace Faridibin\Paystack\Enums;

/**
 * Represents the types of Paystack payment pages.
 *
 * Matches the page type options in Paystack's docs (https://paystack.com/docs/api/page/).
 */
enum PaymentPageType: string
{
    case PAYMENT = 'payment';
    case SUBSCRIPTION = 'subscription';
    case PRODUCT = 'product';
    case PLAN = 'plan';
}
