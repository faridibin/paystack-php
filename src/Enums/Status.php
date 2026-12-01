<?php

declare(strict_types=1);

namespace Faridibin\Paystack\Enums;

/**
 * Represents the various statuses across Paystack transactions and resources.
 *
 * Covers every status in Paystack's docs status tables:
 * - transactions (https://paystack.com/docs/payments/verify-payments/)
 * - subscriptions (https://paystack.com/docs/payments/subscriptions/)
 * - refunds (https://paystack.com/docs/payments/refunds/)
 * - disputes (https://paystack.com/docs/api/dispute/)
 * - bulk charge batches: active, paused, complete (https://paystack.com/docs/api/bulk-charge/)
 * - transfers awaiting an OTP: otp (https://paystack.com/docs/api/transfer/)
 * UNKNOWN is the SDK's own fallback for a status it can't parse.
 */
enum Status: string
{
    case ACTIVE = 'active';
    case PAUSED = 'paused';
    case SUCCESS = 'success';
    case COMPLETE = 'complete';
    case FAILED = 'failed';
    case PENDING = 'pending';
    case ONGOING = 'ongoing';
    case PROCESSING = 'processing';
    case QUEUED = 'queued';
    case ABANDONED = 'abandoned';
    case CANCELLED = 'cancelled';
    case REVERSED = 'reversed';
    case OTP = 'otp';
    case AWAITING_MERCHANT_FEEDBACK = 'awaiting-merchant-feedback';
    case AWAITING_BANK_FEEDBACK = 'awaiting-bank-feedback';
    case RESOLVED = 'resolved';
    case NON_RENEWING = 'non-renewing';
    case ATTENTION = 'attention';
    case COMPLETED = 'completed';
    case NEEDS_ATTENTION = 'needs-attention';
    case PROCESSED = 'processed';
    case UNKNOWN = 'unknown';

    /**
     * Get the list of the enum.
     *
     * @return array
     */
    public static function getList(): array
    {
        return array_map(
            fn(self $case) => $case->value,
            self::cases()
        );
    }

    /**
     * Get the mapping of the enum.
     *
     * @return array
     */
    public static function getMapping(): array
    {
        return array_combine(
            array_map(fn(self $case) => $case->name, self::cases()),
            array_map(fn(self $case) => $case->value, self::cases())
        );
    }

    /**
     * Get the status.
     *
     * @param string|array|Status|null $status
     * @return array|null
     */
    public static function getStatus(string|array|Status|null $status = null): ?array
    {
        if ($status === null) {
            return null;
        }

        if (\is_array($status)) {
            return array_map(
                fn($stat) => $stat instanceof Status ? $stat->value : $stat,
                $status
            );
        }

        return [$status instanceof Status ? $status->value : $status];
    }
}
