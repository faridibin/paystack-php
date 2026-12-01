<?php

declare(strict_types=1);

namespace Faridibin\Paystack\DataTransferObjects\Recurring;

use Faridibin\Paystack\Contracts\DataTransferObjects\DataTransferObject;
use Faridibin\Paystack\Enums\Currency;
use Faridibin\Paystack\Enums\Status;
use Faridibin\Paystack\Traits\MapToArray;

/**
 * Data Transfer Object representing a subscriber to a Paystack plan.
 *
 * Encapsulates subscriber identity and their associated subscription status
 * and total amount paid.
 */
class SubscriberDTO implements DataTransferObject
{
    use MapToArray;

    /**
     * The currency of the subscription
     *
     * @var Currency $currency
     */
    public readonly ?Currency $currency;

    /**
     * The status of the subscription
     *
     * @var Status $status
     */
    public readonly ?Status $status;

    /**
     * The subscriber DTO constructor.
     *
     * @param string $customer_code
     * @param string $customer_first_name
     * @param string $customer_last_name
     * @param string $customer_email
     * @param int|null $customer_total_amount_paid
     * @param Currency|string $currency
     * @param Status|string $subscription_status
     */
    public function __construct(
        public readonly ?string $customer_code = null,
        public readonly ?string $customer_first_name = null,
        public readonly ?string $customer_last_name = null,
        public readonly ?string $customer_email = null,
        public readonly ?int $customer_total_amount_paid = null,
        Currency|string|null $currency = null,
        Status|string|null $subscription_status = null,

        ...$args
    ) {
        $this->currency = $currency instanceof Currency
            ? $currency
            : (is_string($currency) && $currency !== '' ? Currency::tryFrom($currency) : null);

        $this->status = $subscription_status instanceof Status
            ? $subscription_status
            : (is_string($subscription_status) && $subscription_status !== '' ? Status::tryFrom($subscription_status) : null);
    }
}
