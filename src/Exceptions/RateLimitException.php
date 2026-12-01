<?php

declare(strict_types=1);

namespace Faridibin\Paystack\Exceptions;

/**
 * Paystack is rate limiting the integration (HTTP 429).
 */
class RateLimitException extends ApiException
{
    /**
     * RateLimitException constructor.
     *
     * @param string $message Paystack's message.
     * @param array $errorsBag The decoded response body.
     * @param int $code The HTTP status code.
     */
    public function __construct(string $message = 'Too many requests', array $errorsBag = [], int $code = 429)
    {
        parent::__construct($message, $code, $errorsBag);
    }
}
