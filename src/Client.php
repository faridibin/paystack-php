<?php

declare(strict_types=1);

namespace Faridibin\Paystack;

use Faridibin\Paystack\Contracts\ClientInterface;
use Faridibin\Paystack\Exceptions\{ApiException, ConnectionException, MissingSecretKeyException, PaystackException};
use Faridibin\Paystack\Support\{ClientOptions, PublicEndpoints, QueryString, Redactor, RetryPolicy};
use GuzzleHttp\Client as GuzzleHttpClient;
use GuzzleHttp\Exception\{ConnectException, GuzzleException};
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use LogicException;
use Psr\Http\Message\{RequestInterface, ResponseInterface};

/**
 * HTTP client for communicating with the Paystack REST API.
 *
 * Wraps Guzzle and translates HTTP errors into typed Paystack exceptions. By
 * default a failed request returns the exception (which services wrap in a failed
 * Response); set the `throw` option to throw it instead.
 *
 * A client may be created without a secret key: only the endpoints listed in
 * PublicEndpoints can then be called, anything else throws
 * MissingSecretKeyException before a request is sent.
 *
 * @see \Faridibin\Paystack\Contracts\ClientInterface
 */
final class Client implements ClientInterface
{
    /**
     * The Guzzle HTTP client
     *
     * @var GuzzleHttpClient
     */
    private GuzzleHttpClient $client;

    /**
     * The secret key, or null for a keyless client.
     */
    private readonly ?string $secretKey;

    /**
     * Transport options.
     */
    private readonly ClientOptions $options;

    /**
     * Client constructor.
     *
     * @param string|null $secretKey Paystack secret key. Null (or blank) creates a keyless client.
     * @param string $baseUrl Paystack API base URL. A `base_url` entry in $options takes precedence.
     * @param ClientOptions|array $options ClientOptions, or an array with any of: base_url, timeout,
     *                                     connect_timeout, retries, retry_delay, throw, handler
     *                                     (a Guzzle handler, mainly for tests).
     */
    public function __construct(
        #[\SensitiveParameter] ?string $secretKey = null,
        string $baseUrl = ClientOptions::DEFAULT_BASE_URL,
        ClientOptions|array $options = [],
    ) {
        $this->secretKey = self::normalizeKey($secretKey);

        $handler = \is_array($options) ? ($options['handler'] ?? null) : null;

        $this->options = $options instanceof ClientOptions
            ? $options
            : ClientOptions::fromArray($options + ['base_url' => $baseUrl]);

        $stack = HandlerStack::create($handler);

        if ($this->options->retries > 0) {
            $stack->push(Middleware::retry($this->retryDecider(), $this->retryDelay()), 'paystack_retry');
        }

        $this->client = new GuzzleHttpClient([
            'base_uri' => $this->options->baseUrl,
            'handler' => $stack,
            'headers' => [
                'Content-Type' => 'application/json',
                'Accept' => 'application/json',
            ],
            'http_errors' => false,
            'timeout' => $this->options->timeout,
            'connect_timeout' => $this->options->connectTimeout,
            'verify' => true,
        ]);
    }

    /**
     * Get the secret key, or null for a keyless client.
     *
     * @return string|null
     */
    public function getSecretKey(): ?string
    {
        return $this->secretKey;
    }

    /**
     * Get the transport options in use.
     *
     * @return ClientOptions
     */
    public function getOptions(): ClientOptions
    {
        return $this->options;
    }

    /**
     * Send a request to the Paystack API.
     *
     * @param string $method The HTTP method
     * @param string $endpoint The API endpoint
     * @param array $options Request options (Guzzle-style: `query`, `json`, `headers`)
     * @return array|PaystackException The decoded body, or the typed exception when the
     *                                 request failed and the `throw` option is off.
     *
     * @throws MissingSecretKeyException When a keyed endpoint is called without a secret key.
     * @throws PaystackException When the request failed and the `throw` option is on.
     */
    public function send(string $method, string $endpoint, array $options = []): mixed
    {
        PublicEndpoints::guard($method, $endpoint, $this->secretKey);

        $options = QueryString::withBooleans($options);

        if ($this->secretKey !== null) {
            $options['headers'] = ['Authorization' => 'Bearer ' . $this->secretKey] + ($options['headers'] ?? []);
        }

        try {
            $response = $this->client->request($method, $endpoint, $options);
        } catch (GuzzleException $e) {
            return $this->fail(
                (new ConnectionException('Could not connect to Paystack: ' . self::withoutQueryStrings($e->getMessage())))
                    ->withRequest($method, $endpoint)
            );
        }

        $status = $response->getStatusCode();
        $body = json_decode((string) $response->getBody(), true);

        if ($status >= 400) {
            return $this->fail(ApiException::fromResponse($status, $body)->withRequest($method, $endpoint));
        }

        if (!\is_array($body)) {
            return $this->fail(
                (new ApiException("Paystack returned a response that is not valid JSON (HTTP {$status}).", $status))
                    ->withRequest($method, $endpoint)
            );
        }

        return $body;
    }

    /**
     * Keep the secret key out of var_dump(), dd() and print_r().
     *
     * @return array<string, mixed>
     */
    public function __debugInfo(): array
    {
        return [
            'secretKey' => $this->secretKey === null ? null : Redactor::MASK,
            'options' => $this->options,
        ];
    }

    /**
     * A client must never be serialized: the payload would contain the secret key.
     *
     * @return array Never returns; always throws.
     * @throws LogicException
     */
    public function __serialize(): array
    {
        throw new LogicException(
            "A Paystack client cannot be serialized because it holds a secret key. Store an identifier instead (e.g. a workspace id) and build the client where it is used."
        );
    }

    /**
     * Return or throw the exception, depending on the `throw` option.
     *
     * @param PaystackException $exception
     * @return PaystackException
     */
    private function fail(PaystackException $exception): PaystackException
    {
        if ($this->options->throw) {
            throw $exception;
        }

        return $exception;
    }

    /**
     * Guzzle retry decider; see RetryPolicy for what is safe to retry.
     *
     * @return callable
     */
    private function retryDecider(): callable
    {
        return function (int $retries, RequestInterface $request, ?ResponseInterface $response = null, mixed $exception = null): bool {
            if ($retries >= $this->options->retries) {
                return false;
            }

            return RetryPolicy::shouldRetry(
                $request->getMethod(),
                $response?->getStatusCode(),
                $exception instanceof ConnectException,
            );
        };
    }

    /**
     * Guzzle retry delay, in milliseconds.
     *
     * @return callable
     */
    private function retryDelay(): callable
    {
        return fn (int $retries): int => RetryPolicy::delay($retries, $this->options->retryDelay);
    }

    /**
     * Treat a blank key as no key, so `Bearer ` is never sent.
     *
     * @param string|null $secretKey
     * @return string|null The trimmed key, or null when blank.
     */
    private static function normalizeKey(#[\SensitiveParameter] ?string $secretKey): ?string
    {
        if ($secretKey === null || trim($secretKey) === '') {
            return null;
        }

        return trim($secretKey);
    }

    /**
     * Drop query strings from URLs in transport error messages; they can hold
     * account numbers and other customer data.
     *
     * @param string $message
     * @return string
     */
    private static function withoutQueryStrings(string $message): string
    {
        return (string) preg_replace('#(https?://[^\s?]+)\?\S*#', '$1', $message);
    }
}
