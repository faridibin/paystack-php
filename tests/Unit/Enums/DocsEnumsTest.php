<?php

/**
 * Each enum below must match the values Paystack's docs list for it. Each enum's
 * own docblock names the doc page its values come from. Change a list only when
 * Paystack's docs change.
 */

use Faridibin\Paystack\Enums\BankType;
use Faridibin\Paystack\Enums\Bearer;
use Faridibin\Paystack\Enums\Interval;
use Faridibin\Paystack\Enums\PaymentPageType;
use Faridibin\Paystack\Enums\PlanInterval;
use Faridibin\Paystack\Enums\Reason;
use Faridibin\Paystack\Enums\RecipientType;
use Faridibin\Paystack\Enums\Resolution;
use Faridibin\Paystack\Enums\RiskAction;
use Faridibin\Paystack\Enums\SplitType;
use Faridibin\Paystack\Enums\Status;
use Faridibin\Paystack\Enums\TransferSource;
use Faridibin\Paystack\Enums\WebhookEvent;

/**
 * Collect a backed enum's case values, sorted for order-independent comparison.
 *
 * @param string $enum The backed enum class name
 * @return array
 */
function enumValues(string $enum): array
{
    $values = array_map(fn (BackedEnum $case) => $case->value, $enum::cases());
    sort($values);

    return $values;
}

/**
 * Every status in Paystack's docs, grouped by the resource whose docs list it:
 * transactions (docs/payments/verify-payments), subscriptions (docs/payments/subscriptions),
 * refunds (docs/payments/refunds), disputes (docs/api/dispute), bulk charge batches
 * (docs/api/bulk-charge) and transfers awaiting an OTP (docs/api/transfer).
 *
 * @return array<string, list<string>>
 */
function documentedStatuses(): array
{
    return [
        'transactions' => ['abandoned', 'failed', 'ongoing', 'pending', 'processing', 'queued', 'reversed', 'success'],
        'subscriptions' => ['active', 'non-renewing', 'attention', 'completed', 'cancelled'],
        'refunds' => ['pending', 'processing', 'needs-attention', 'failed', 'processed'],
        'disputes' => ['awaiting-merchant-feedback', 'awaiting-bank-feedback', 'pending', 'resolved'],
        'bulk charge batches' => ['active', 'paused', 'complete'],
        'transfers' => ['otp'],
    ];
}

/**
 * Every documented status once, in no particular order.
 *
 * @return list<string>
 */
function uniqueDocumentedStatuses(): array
{
    return array_values(array_unique(array_merge(...array_values(documentedStatuses()))));
}

it('matches the values in Paystack\'s docs', function (string $enum, array $docs) {
    sort($docs);

    expect(enumValues($enum))->toBe($docs);
})->with([
    'Bearer' => [Bearer::class, ['subaccount', 'account', 'all-proportional', 'all']],
    'SplitType' => [SplitType::class, ['percentage', 'flat']],
    'Interval' => [Interval::class, ['daily', 'weekly', 'monthly', 'quarterly', 'biannually', 'annually']],
    'PlanInterval' => [PlanInterval::class, ['daily', 'weekly', 'monthly', 'quarterly', 'biannually', 'annually']],
    'PaymentPageType' => [PaymentPageType::class, ['payment', 'subscription', 'product', 'plan']],
    'Reason' => [Reason::class, ['resend_otp', 'transfer']],
    'Resolution' => [Resolution::class, ['merchant-accepted', 'declined']],
    'RiskAction' => [RiskAction::class, ['default', 'allow', 'deny']],
    'TransferSource' => [TransferSource::class, ['balance']],
    'RecipientType' => [RecipientType::class, ['ghipss', 'mobile_money', 'mobile_money_business', 'kepss', 'nuban', 'basa', 'authorization']],
    'WebhookEvent' => [WebhookEvent::class, [
        'bank.transfer.rejected',
        'customeridentification.failed', 'customeridentification.success',
        'charge.dispute.create', 'charge.dispute.remind', 'charge.dispute.resolve',
        'dedicatedaccount.assign.failed', 'dedicatedaccount.assign.success',
        'invoice.create', 'invoice.payment_failed', 'invoice.update',
        'paymentrequest.pending', 'paymentrequest.success',
        'refund.failed', 'refund.pending', 'refund.processed', 'refund.processing',
        'subscription.create', 'subscription.disable', 'subscription.not_renew', 'subscription.expiring_cards',
        'charge.success', 'transfer.success', 'transfer.failed', 'transfer.reversed',
    ]],
]);

it('has every status in Paystack\'s docs', function (string $status) {
    expect(Status::tryFrom($status))->not->toBeNull();
})->with(uniqueDocumentedStatuses());

it('has no statuses beyond those in Paystack\'s docs, plus its UNKNOWN fallback', function () {
    $expected = [...uniqueDocumentedStatuses(), Status::UNKNOWN->value];
    sort($expected);

    expect(enumValues(Status::class))->toBe($expected);
});

it('gives Kenyan account types the currencies in Paystack\'s docs', function () {
    expect(BankType::KEPSS->getCurrencies())->toBe(['KES', 'USD'])
        ->and(BankType::MOBILE_MONEY_BUSINESS->getCurrencies())->toBe(['KES'])
        ->and(RecipientType::MOBILE_MONEY_BUSINESS->getCurrencies())->toBe(['KES']);
});

it('lets authorization recipients use every supported currency', function () {
    expect(RecipientType::AUTHORIZATION->getCurrencies())->toBe(['NGN', 'USD', 'GHS', 'ZAR', 'KES', 'XOF']);
});

it('lets Kenyan bank account recipients receive KES and USD', function () {
    expect(RecipientType::KEPSS->getCurrencies())->toBe(['KES', 'USD']);
});
