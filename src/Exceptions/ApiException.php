<?php

declare(strict_types=1);

namespace Faridibin\Paystack\Exceptions;

/**
 * Paystack answered with an HTTP error.
 *
 * Carries Paystack's own message, the HTTP status (also the exception code) and
 * the decoded response body. Use fromResponse() to get the most specific subclass:
 *
 *  - 400, 422 → ValidationException
 *  - 401      → AuthenticationException
 *  - 404      → NotFoundException
 *  - 429      → RateLimitException
 *  - 5xx      → ServerErrorException
 *  - other    → ApiException
 */
class ApiException extends PaystackException
{
    /**
     * ApiException constructor.
     *
     * @param string $message
     * @param int $code The HTTP status code.
     * @param array|null $errorsBag The decoded response body.
     */
    public function __construct(string $message, int $code = 400, array|null $errorsBag = [])
    {
        parent::__construct($message, $code, $errorsBag ?? []);
    }

    /**
     * Build the most specific exception for a failed Paystack response.
     *
     * @param int $status The HTTP status code.
     * @param mixed $body The decoded response body (anything that is not an array is ignored).
     * @return self
     */
    public static function fromResponse(int $status, mixed $body): self
    {
        $body = \is_array($body) ? $body : [];
        $message = \is_string($body['message'] ?? null) && trim($body['message']) !== ''
            ? $body['message']
            : self::defaultMessage($status);

        return match (true) {
            $status === 401 => new AuthenticationException($message, $status, $body),
            $status === 404 => new NotFoundException($message, $status, $body),
            $status === 429 => new RateLimitException($message, $body, $status),
            $status === 400, $status === 422 => new ValidationException($message, $body, $status),
            $status >= 500 => new ServerErrorException($message, $status, $body),
            default => new self($message, $status, $body),
        };
    }

    /**
     * The HTTP status code Paystack returned.
     *
     * @return int
     */
    public function getStatusCode(): int
    {
        return $this->getCode();
    }

    /**
     * The decoded response body Paystack returned (secret keys redacted).
     *
     * @return array
     */
    public function getResponseBody(): array
    {
        return $this->getErrorsBag();
    }

    /**
     * Paystack's machine-readable error code (e.g. "invalid_params"), when present.
     *
     * @return string|null
     */
    public function getPaystackCode(): ?string
    {
        $code = $this->getErrorsBag()['code'] ?? null;

        return \is_string($code) ? $code : null;
    }

    /**
     * Fallback message when Paystack's body has none (e.g. an HTML 502 page).
     *
     * @param int $status The HTTP status code.
     * @return string
     */
    private static function defaultMessage(int $status): string
    {
        return match (true) {
            $status === 401 => "Paystack rejected the secret key (HTTP {$status}).",
            $status === 429 => "Too many requests to Paystack (HTTP {$status}).",
            $status >= 500 => "Paystack is currently unavailable (HTTP {$status}).",
            default => "Paystack request failed (HTTP {$status}).",
        };
    }
}
