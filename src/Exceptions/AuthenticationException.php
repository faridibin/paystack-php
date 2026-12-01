<?php

declare(strict_types=1);

namespace Faridibin\Paystack\Exceptions;

/**
 * Paystack rejected the secret key (HTTP 401).
 */
class AuthenticationException extends ApiException
{
    /**
     * Create a new AuthenticationException instance
     *
     * @param string $message Paystack's message.
     * @param int $code The HTTP status code.
     * @param array|null $errorsBag The decoded response body.
     */
    public function __construct(string $message = 'Invalid API key provided', int $code = 401, array|null $errorsBag = [])
    {
        parent::__construct($message, $code, $errorsBag);
    }
}
