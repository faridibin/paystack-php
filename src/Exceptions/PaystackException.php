<?php

declare(strict_types=1);

namespace Faridibin\Paystack\Exceptions;

use Faridibin\Paystack\Support\Redactor;

/**
 * Base class for every exception thrown by the SDK.
 *
 * Messages and error payloads are passed through the Redactor, so a Paystack
 * secret key or bearer token can never end up in an exception (or in a log
 * line built from one).
 */
class PaystackException extends \Exception
{
    /**
     * The errors bag
     *
     * @var array
     */
    private array $errorsBag = [];

    /**
     * HTTP method of the request that failed, when known.
     */
    private ?string $method = null;

    /**
     * Path of the request that failed (without query string), when known.
     */
    private ?string $endpoint = null;

    /**
     * PaystackException constructor.
     *
     * @param string $message
     * @param int $code
     * @param array $errorsBag
     */
    public function __construct(string $message, int $code = 0, array $errorsBag = [])
    {
        parent::__construct(Redactor::redact($message), $code);

        $this->errorsBag = Redactor::redactArray($errorsBag);
    }

    /**
     * Get the errors bag
     *
     * @return array
     */
    public function getErrorsBag(): array
    {
        return $this->errorsBag;
    }

    /**
     * Record which request failed. The query string is dropped.
     *
     * @param string $method The HTTP method
     * @param string $endpoint The API endpoint
     * @return static
     */
    public function withRequest(string $method, string $endpoint): static
    {
        $this->method = strtoupper($method);
        $this->endpoint = '/' . ltrim((string) strtok($endpoint, '?'), '/');

        return $this;
    }

    /**
     * HTTP method of the request that failed, e.g. "POST".
     *
     * @return string|null
     */
    public function getMethod(): ?string
    {
        return $this->method;
    }

    /**
     * Path of the request that failed, e.g. "/transaction/initialize".
     *
     * @return string|null
     */
    public function getEndpoint(): ?string
    {
        return $this->endpoint;
    }
}
