<?php

declare(strict_types=1);

namespace Faridibin\Paystack\DataTransferObjects\Miscellaneous;

use Faridibin\Paystack\Contracts\DataTransferObjects\DataTransferObject;
use Faridibin\Paystack\Traits\HasRelationships;
use Faridibin\Paystack\Traits\MapToArray;

/**
 * Data Transfer Object representing a country supported by Paystack.
 *
 * Includes country metadata, integration defaults, and relationship data.
 */
class CountryDTO implements DataTransferObject
{
    use MapToArray, HasRelationships;

    /**
     * The Country DTO constructor.
     *
     * Every field is optional and unknown fields are absorbed by `...$args`:
     * Paystack has already dropped one field (`can_go_live_automatically`) that
     * this constructor used to require, which broke listCountries() outright.
     *
     * @param int|null $id
     * @param string|null $name
     * @param string|null $iso_code
     * @param string|null $default_currency_code
     * @param string|null $calling_code
     * @param array $integration_defaults
     * @param bool|null $pilot_mode
     * @param bool|null $can_go_live_automatically No longer returned by Paystack; kept for older payloads.
     * @param bool|null $active_for_dashboard_onboarding
     * @param array $relationships
     * @param mixed ...$args Unknown fields from Paystack; ignored.
     */
    public function __construct(
        public readonly ?int $id = null,
        public readonly ?string $name = null,
        public readonly ?string $iso_code = null,
        public readonly ?string $default_currency_code = null,
        public readonly ?string $calling_code = null,
        public readonly array $integration_defaults = [],
        public readonly ?bool $pilot_mode = null,
        public readonly ?bool $can_go_live_automatically = null,
        public readonly ?bool $active_for_dashboard_onboarding = null,
        array $relationships = [],

        ...$args
    ) {
        $this->resolveRelationships($relationships);
    }
}
