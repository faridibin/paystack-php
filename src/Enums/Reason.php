<?php

declare(strict_types=1);

namespace Faridibin\Paystack\Enums;

/**
 * Represents the reasons for resending a transfer OTP.
 *
 * Matches Paystack's Resend OTP docs (https://paystack.com/docs/api/transfer-control/):
 * the reason is "Either resend_otp or transfer".
 */
enum Reason: string
{
    case RESEND_OTP = 'resend_otp';
    case TRANSFER = 'transfer';
}
