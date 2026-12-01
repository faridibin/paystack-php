<?php

declare(strict_types=1);

namespace Faridibin\Paystack\DataTransferObjects\Health;

use DateTime;
use DateTimeInterface;
use Faridibin\Paystack\Contracts\DataTransferObjects\DataTransferObject;

/**
 * Data Transfer Object representing the operational status of a single Paystack service.
 *
 * Provides the service name, operational flag, status string, description,
 * and the time the status was last updated.
 */
class HealthStatusDTO implements DataTransferObject
{
    /**
     * The updated_at property of the health status
     * @var DateTime
     */
    public readonly DateTime $updated_at;

    /**
     * The Health DTO constructor.
     *
     * @param bool $operational
     * @param string $status
     * @param DateTime|string $updated_at
     * @param string|null $description
     */
    public function __construct(
        public readonly bool $operational,
        public readonly string $status,
        DateTime|string $updated_at,
        public readonly ?string $description = null,
    ) {
        $this->updated_at = (is_string($updated_at)) ? new DateTime($updated_at) : $updated_at;
    }

    /**
     * Convert the health status to an array, with `updated_at` as an ISO 8601 string with its offset.
     *
     * @return array
     */
    public function toArray(): array
    {
        return [
            'operational' => $this->operational,
            'status' => $this->status,
            'updated_at' => $this->updated_at->format(DateTimeInterface::RFC3339_EXTENDED),
            'description' => $this->description,
        ];
    }
}
