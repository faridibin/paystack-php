<?php

declare(strict_types=1);

namespace Faridibin\Paystack\Support;

use InvalidArgumentException;

/**
 * Transport options shared by every Paystack client implementation.
 *
 * Values may come straight from environment variables (strings), so they are
 * cast and validated here rather than trusted.
 */
final class ClientOptions
{
    public const DEFAULT_BASE_URL = 'https://api.paystack.co';

    /**
     * @param string $baseUrl        Paystack API base URL.
     * @param float  $timeout        Seconds to wait for a full response (0 = wait forever).
     * @param float  $connectTimeout Seconds to wait while connecting (0 = wait forever).
     * @param int    $retries        Extra attempts after the first one. See RetryPolicy for what is retried.
     * @param int    $retryDelay     Base delay in milliseconds; doubles on each retry.
     * @param bool   $throw          Throw typed exceptions instead of returning failed Responses.
     */
    public function __construct(
        public readonly string $baseUrl = self::DEFAULT_BASE_URL,
        public readonly float $timeout = 30.0,
        public readonly float $connectTimeout = 10.0,
        public readonly int $retries = 0,
        public readonly int $retryDelay = 200,
        public readonly bool $throw = false,
    ) {
        if ($timeout < 0 || $connectTimeout < 0) {
            throw new InvalidArgumentException('Paystack timeouts must be zero or greater.');
        }

        if ($retries < 0 || $retryDelay < 0) {
            throw new InvalidArgumentException('Paystack retries and retry_delay must be zero or greater.');
        }
    }

    /**
     * Build options from a config-style array.
     *
     * Recognised keys: base_url, timeout, connect_timeout, retries, retry_delay, throw.
     * Unknown keys are ignored, so a whole `config('paystack')` array can be passed in.
     *
     * @param array<string, mixed> $options
     * @return self
     */
    public static function fromArray(array $options): self
    {
        $baseUrl = $options['base_url'] ?? null;

        return new self(
            baseUrl: \is_string($baseUrl) && trim($baseUrl) !== '' ? rtrim($baseUrl, '/') : self::DEFAULT_BASE_URL,
            timeout: (float) ($options['timeout'] ?? 30.0),
            connectTimeout: (float) ($options['connect_timeout'] ?? 10.0),
            retries: (int) ($options['retries'] ?? 0),
            retryDelay: (int) ($options['retry_delay'] ?? 200),
            throw: filter_var($options['throw'] ?? false, FILTER_VALIDATE_BOOL),
        );
    }
}
