<?php

declare(strict_types=1);

namespace Faridibin\Paystack\Exceptions;

use Faridibin\Paystack\Support\PublicEndpoints;

/**
 * A keyed endpoint was called on a client that has no secret key.
 *
 * Always thrown (never returned as a failed Response): it is a setup error, not
 * something Paystack said.
 */
class MissingSecretKeyException extends PaystackException
{
    /**
     * Build the exception for a keyed endpoint called without a secret key.
     * The message names the call and lists the endpoints that work without a key.
     *
     * @param string $method The HTTP method
     * @param string $endpoint The API endpoint
     * @return self
     */
    public static function forEndpoint(string $method, string $endpoint): self
    {
        $call = strtoupper($method) . ' /' . ltrim((string) strtok($endpoint, '?'), '/');

        return (new self(sprintf(
            "A Paystack secret key is required to call %s. Create the client with a secret key; only these endpoints work without one: %s.",
            $call,
            implode(', ', PublicEndpoints::LIST),
        )))->withRequest($method, $endpoint);
    }
}
