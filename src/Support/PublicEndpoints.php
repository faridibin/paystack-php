<?php

declare(strict_types=1);

namespace Faridibin\Paystack\Support;

use Faridibin\Paystack\Exceptions\MissingSecretKeyException;

/**
 * The Paystack endpoints that can be called without a secret key.
 *
 * Paystack's OpenAPI spec marks every operation as bearer-authenticated, so this
 * list cannot be derived from it. Each entry was verified against the live API:
 * a request with no Authorization header returns HTTP 200. Every other endpoint
 * returns 401 ("No Authorization Header was found").
 */
final class PublicEndpoints
{
    /**
     * Method => path patterns. Paths are matched without their query string.
     * In order: List Banks, List Countries, List States (AVS), Resolve Card BIN.
     *
     * @var array<string, list<string>>
     */
    private const PATTERNS = [
        'GET' => [
            '#^/bank$#',
            '#^/country$#',
            '#^/address_verification/states$#',
            '#^/decision/bin/[^/]+$#',
        ],
    ];

    /**
     * Human-readable list of the public endpoints, for error messages and docs.
     *
     * @var list<string>
     */
    public const LIST = [
        'GET /bank',
        'GET /country',
        'GET /address_verification/states',
        'GET /decision/bin/{bin}',
    ];

    /**
     * Determine whether the endpoint can be called without a secret key.
     *
     * @param string $method The HTTP method
     * @param string $endpoint The API endpoint; any query string is ignored.
     * @return bool
     */
    public static function allows(string $method, string $endpoint): bool
    {
        $path = '/' . ltrim((string) strtok($endpoint, '?'), '/');
        $path = rtrim($path, '/') ?: '/';

        foreach (self::PATTERNS[strtoupper($method)] ?? [] as $pattern) {
            if (preg_match($pattern, $path) === 1) {
                return true;
            }
        }

        return false;
    }

    /**
     * Throw if a keyed endpoint is about to be called without a secret key.
     *
     * @param string $method The HTTP method
     * @param string $endpoint The API endpoint
     * @param string|null $secretKey The client's secret key, or null for a keyless client.
     * @throws MissingSecretKeyException
     */
    public static function guard(string $method, string $endpoint, ?string $secretKey): void
    {
        if ($secretKey === null && !self::allows($method, $endpoint)) {
            throw MissingSecretKeyException::forEndpoint($method, $endpoint);
        }
    }
}
