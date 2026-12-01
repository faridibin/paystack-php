<?php

declare(strict_types=1);

namespace Faridibin\Paystack\Exceptions;

/**
 * Paystack refused the request's parameters (HTTP 400 or 422).
 */
class ValidationException extends ApiException
{
    /**
     * ValidationException constructor.
     *
     * @param string $message Paystack's message.
     * @param array $errors The decoded response body.
     * @param int $code The HTTP status code.
     */
    public function __construct(string $message, array $errors = [], int $code = 422)
    {
        parent::__construct($message, $code, $errors);
    }

    /**
     * Get the errors
     *
     * @return array
     */
    public function getErrors(): array
    {
        return $this->getErrorsBag();
    }
}
