<?php

declare(strict_types=1);

namespace Faridibin\Paystack\Support;

/**
 * Decides which failed requests are safe to retry.
 *
 * Paystack charges, transfers and refunds are not idempotent, so a request that
 * may already have been processed must never be sent twice:
 *
 *  - 429 Too Many Requests is retried for every method: Paystack rejected the
 *    request before processing it.
 *  - Connection errors and 5xx responses are retried for GET/HEAD only. A POST
 *    that timed out or got a 5xx may still have gone through.
 */
final class RetryPolicy
{
    /**
     * Whether a failed request should be retried, per the policy above.
     *
     * @param string   $method          HTTP method of the request.
     * @param int|null $status          Response status, or null when no response was received.
     * @param bool     $connectionError Whether the request failed before a response arrived.
     * @return bool
     */
    public static function shouldRetry(string $method, ?int $status, bool $connectionError = false): bool
    {
        if ($status === 429) {
            return true;
        }

        if (!\in_array(strtoupper($method), ['GET', 'HEAD'], true)) {
            return false;
        }

        return $connectionError || ($status !== null && $status >= 500);
    }

    /**
     * Exponential backoff in milliseconds for the given retry (1-based).
     *
     * @param int $retry The retry number, starting at 1.
     * @param int $baseDelay The delay before the first retry, in milliseconds.
     * @return int
     */
    public static function delay(int $retry, int $baseDelay): int
    {
        return $baseDelay * (2 ** max(0, $retry - 1));
    }
}
