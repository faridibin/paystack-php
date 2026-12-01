<?php

declare(strict_types=1);

namespace Faridibin\Paystack\DataTransferObjects\Health;

use DateTime;
use DateTimeInterface;
use DateTimeZone;
use Faridibin\Paystack\Contracts\DataTransferObjects\DataTransferObject;

/**
 * Data Transfer Object representing the overall Paystack platform health summary.
 *
 * Aggregates the page metadata and indicator status reported by the
 * Paystack Atlassian Statuspage API.
 */
class HealthSummaryDTO implements DataTransferObject
{
    /**
     * The name property of the health summary
     * @var string
     */
    public readonly string $name;

    /**
     * The updated_at property of the health summary
     * @var DateTime
     */
    public readonly DateTime $updated_at;

    /**
     * The description property of the health summary
     * @var string|null
     */
    public readonly ?string $description;

    /**
     * The status property of the health summary
     * @var bool
     */
    public readonly bool $status;

    /**
     * The indicator property of the health summary
     * @var string
     */
    public readonly string $indicator;

    /**
     * The Health DTO constructor.
     *
     * @param array $page
     * @param array $status
     */
    public function __construct(
        array $page,
        array $status,
    ) {
        $this->name = $page['name'] ?? 'Paystack';
        $this->updated_at = new DateTime($page['updated_at'] ?? 'now', new DateTimeZone($page['time_zone'] ?? 'Africa/Lagos'));
        $this->status = ($status['description'] ?? null) === 'All Systems Operational';
        $this->description = $status['description'] ?? null;
        $this->indicator = $status['indicator'] ?? '';
    }

    /**
     * Convert the health summary to an array, with `updated_at` as an ISO 8601 string with its offset.
     *
     * @return array
     */
    public function toArray(): array
    {
        return [
            'name' => $this->name,
            'status' => $this->status,
            'updated_at' => $this->updated_at->format(DateTimeInterface::RFC3339_EXTENDED),
            'description' => $this->description,
            'indicator' => $this->indicator,
        ];
    }
}
