<?php

declare(strict_types=1);

namespace Faridibin\Paystack\DataTransferObjects;

use Exception;
use Faridibin\Paystack\Contracts\DataTransferObjects\DataTransferObject;
use Faridibin\Paystack\Exceptions\ApiException;
use Faridibin\Paystack\Support\Hydrator;
use Faridibin\Paystack\Support\Redactor;
use Throwable;

/**
 * Represents a Paystack API response, wrapping the raw HTTP response data.
 *
 * Handles both successful responses and exceptions, transforming the `data`
 * field into the appropriate DTO or Collection.
 */
class Response implements DataTransferObject
{
    /**
     * The status property of the response
     *
     * @var bool $status
     */
    protected bool $status;

    /**
     * The statusCode property of the response
     *
     * @var int $statusCode
     */
    protected int $statusCode;

    /**
     * The message property of the response
     *
     * @var string $message
     */
    protected string $message;

    /**
     * The data property of the response
     *
     * @var mixed $data
     */
    protected mixed $data = null;

    /**
     * The meta property of the response
     *
     * @var ?Generic $meta
     */
    protected ?Generic $meta = null;

    /**
     * The decoded body exactly as Paystack sent it, or an empty array when the
     * request failed before Paystack answered.
     *
     * @var array $raw
     */
    protected array $raw = [];

    /**
     * The exception this response was built from, when the request failed.
     */
    protected ?Throwable $exception = null;

    /**
     * The Response DTO constructor.
     *
     * @param array|Exception $response
     * @param string|null $dtoClass
     * @param bool $isCollection
     */
    public function __construct(
        array|Exception $response,
        ?string $dtoClass = null,
        protected bool $isCollection = false
    ) {
        match (true) {
            $response instanceof Exception => $this->handleException($response),
            default => $this->handleResponse($response, $dtoClass),
        };
    }

    /**
     * Get the data property of the response
     *
     * @return mixed
     */
    public function getData(): mixed
    {
        return $this->data;
    }

    /**
     * Get a field of the response data by key.
     *
     * The DTO's value comes first, so enums are returned as their value and dates
     * as ISO 8601 strings. A field the DTO does not declare, or whose value it
     * could not read (e.g. a currency the docs do not list), is returned as
     * Paystack sent it.
     *
     * @param string $key The field name, e.g. "reference"
     * @param mixed $default Returned when the field is missing or null
     *
     * @return mixed
     */
    public function get(string $key, mixed $default = null): mixed
    {
        $data = $this->data instanceof DataTransferObject ? $this->data->toArray() : null;

        if ($data !== null && \array_key_exists($key, $data)) {
            return $data[$key];
        }

        $raw = $this->raw['data'] ?? null;

        if (\is_array($raw) && isset($raw[$key])) {
            return $raw[$key];
        }

        if ($data === null) {
            return $default;
        }

        return $default instanceof \Closure ? $default(...$data) : $default;
    }

    /**
     * Get the decoded body exactly as Paystack sent it: `status`, `message`,
     * `data` and `meta`, including fields the DTOs do not declare.
     *
     * Empty when the request failed before Paystack answered.
     *
     * @return array
     */
    public function getRaw(): array
    {
        return $this->raw;
    }

    /**
     * Get the meta data
     *
     * @return mixed
     */
    public function getMeta(): mixed
    {
        return $this->meta;
    }

    /**
     * Get the status code property of the response
     *
     * @return int
     */
    public function getStatusCode(): int
    {
        return $this->statusCode;
    }

    /**
     * Get the status property of the response
     *
     * @return bool
     */
    public function getStatus(): bool
    {
        return $this->status;
    }

    /**
     * Get the message property of the response
     *
     * @return string
     */
    public function getMessage(): string
    {
        return $this->message;
    }

    /**
     * Whether the response data is a collection of DTOs.
     *
     * @return bool
     */
    public function isCollection(): bool
    {
        return $this->isCollection;
    }

    /**
     * Convert the response to an array
     *
     * @return array
     */
    public function toArray(): array
    {
        $response = [
            'status' => $this->getStatus(),
            'message' => $this->getMessage(),
            'data' => $this->data instanceof DataTransferObject ? $this->data->toArray() : $this->data,
        ];

        if ($this->meta) {
            $response['meta'] = $this->meta->toArray();
        }

        return $response;
    }

    /**
     * Handle response
     *
     * @param array $response
     * @param string|null $dtoClass
     * @return void
     */
    private function handleResponse(array $response, ?string $dtoClass = null): void
    {
        $this->raw = $response;
        $this->status = $response['status'] ?? false;
        $this->message = $response['message'] ?? '';
        $this->statusCode = $response['code'] ?? 200;

        if (isset($response['data'])) {
            $this->data = $this->transformData($response['data'], $dtoClass);
        }

        if (isset($response['meta'])) {
            $this->meta = new Generic($response['meta']);
        }
    }

    /**
     * Handle exception
     *
     * @param \Exception $exception
     * @return void
     */
    private function handleException(Exception $exception): void
    {
        $this->exception = $exception;
        $this->status = false;
        $this->statusCode = $exception->getCode() ?: 500;
        $this->message = Redactor::redact($exception->getMessage());
        $this->data = new Generic([
            'error' => $this->message,
            'file' => $exception->getFile(),
            'line' => $exception->getLine(),
        ]);
    }

    /**
     * Whether the request succeeded.
     *
     * @return bool
     */
    public function successful(): bool
    {
        return $this->status;
    }

    /**
     * Whether the request failed.
     *
     * @return bool
     */
    public function failed(): bool
    {
        return !$this->status;
    }

    /**
     * The typed exception describing the failure, if any (e.g. AuthenticationException).
     *
     * @return Throwable|null
     */
    public function getException(): ?Throwable
    {
        return $this->exception;
    }

    /**
     * Throw the typed exception if the request failed; return the response otherwise.
     *
     * @return static
     * @throws Throwable
     */
    public function throw(): static
    {
        if ($this->exception !== null) {
            throw $this->exception;
        }

        if ($this->status === false) {
            throw new ApiException(
                $this->message !== '' ? $this->message : 'Paystack request failed.',
                $this->statusCode,
                ['status' => false, 'message' => $this->message],
            );
        }

        return $this;
    }

    /**
     * Transform response data based on DTO class and collection status.
     *
     * A response marked as a collection whose data is a single object (not a
     * list) is built as a single object, and isCollection() then returns false.
     * Data that is not an array is returned as it is.
     *
     * @param mixed $data The `data` field Paystack sent
     * @param string|null $dtoClass The DTO class, or null for a Generic
     * @return mixed
     */
    private function transformData(mixed $data, ?string $dtoClass = null): mixed
    {
        if (!\is_array($data)) {
            $this->isCollection = false;

            return $data;
        }

        $dtoClass = $dtoClass && class_exists($dtoClass) ? $dtoClass : Generic::class;
        $this->isCollection = $this->isCollection && array_is_list($data);

        if ($this->isCollection) {
            return new Collection($data, $dtoClass);
        }

        return $dtoClass === Generic::class ? new Generic($data) : Hydrator::make($dtoClass, $data);
    }
}
