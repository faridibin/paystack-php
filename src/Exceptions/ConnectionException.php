<?php

declare(strict_types=1);

namespace Faridibin\Paystack\Exceptions;

/**
 * The request never got a response: DNS failure, refused connection or timeout.
 *
 * The underlying HTTP exception is deliberately not chained as `previous`: it
 * holds the outgoing request, including its Authorization header.
 */
class ConnectionException extends PaystackException
{
    /**
     * ConnectionException constructor.
     *
     * @param string $message
     * @param int $code
     * @param array $errorsBag
     */
    public function __construct(string $message = 'Could not connect to Paystack.', int $code = 0, array $errorsBag = [])
    {
        parent::__construct($message, $code, $errorsBag);
    }
}
