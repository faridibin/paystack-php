<?php

declare(strict_types=1);

namespace Faridibin\Paystack\Contracts;

/**
 * Defines the contract for the Paystack HTTP client.
 */
interface ClientInterface
{
    /**
     * Send a request to the Paystack API
     *
     * Implementations must call PublicEndpoints::guard() first, so a keyless
     * client fails clearly on keyed endpoints, and must never put the secret
     * key in an exception.
     *
     * @param string $method The HTTP method
     * @param string $endpoint The API endpoint
     * @param array $options Request options (Guzzle-style: `query`, `json`, `headers`)
     *
     * @return mixed The decoded response body, or a PaystackException describing the failure.
     *
     * @throws \Faridibin\Paystack\Exceptions\MissingSecretKeyException
     */
    public function send(string $method, string $endpoint, array $options = []): mixed;

    /**
     * Get the secret key used for API authentication, or null for a keyless client.
     *
     * @return string|null
     */
    public function getSecretKey(): ?string;
}
