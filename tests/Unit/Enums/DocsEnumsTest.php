<?php

/**
 * Each enum below must match the values Paystack's docs list for it. The doc page
 * is noted next to each list. Change a list only when Paystack's docs change.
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

function enumValues(string $enum): array
{
    $values = array_map(fn (BackedEnum $case) => $case->value, $enum::cases());
    sort($values);

    return $values;
}

it('matches the values in Paystack\'s docs', function (string $enum, array $docs) {
    sort($docs);

    expect(enumValues($enum))->toBe($docs);
})->with([
    // https://paystack.com/docs/api/split/ — bearer_type
    'Bearer' => [Bearer::class, ['subaccount', 'account', 'all-proportional', 'all']],
    // https://paystack.com/docs/api/split/ — type
    'SplitType' => [SplitType::class, ['percentage', 'flat']],
    // https://paystack.com/docs/api/plan/ — interval
    'Interval' => [Interval::class, ['daily', 'weekly', 'monthly', 'quarterly', 'biannually', 'annually']],
    'PlanInterval' => [PlanInterval::class, ['daily', 'weekly', 'monthly', 'quarterly', 'biannually', 'annually']],
    // https://paystack.com/docs/api/page/ — type
    'PaymentPageType' => [PaymentPageType::class, ['payment', 'subscription', 'product', 'plan']],
    // https://paystack.com/docs/api/transfer-control/ — resend OTP reason
    'Reason' => [Reason::class, ['resend_otp', 'transfer']],
    // https://paystack.com/docs/api/dispute/ — resolution
    'Resolution' => [Resolution::class, ['merchant-accepted', 'declined']],
    // https://paystack.com/docs/api/customer/ — risk_action
    'RiskAction' => [RiskAction::class, ['default', 'allow', 'deny']],
    // https://paystack.com/docs/api/transfer/ — source ("Only balance for now")
    'TransferSource' => [TransferSource::class, ['balance']],
    // https://paystack.com/docs/transfers/creating-transfer-recipients/ — types table,
    // plus mobile_money_business from the Kenya section
    'RecipientType' => [RecipientType::class, ['ghipss', 'mobile_money', 'mobile_money_business', 'kepss', 'nuban', 'basa', 'authorization']],
    // https://paystack.com/docs/payments/webhooks/ — supported events, plus
    // bank.transfer.rejected from https://paystack.com/docs/payments/payment-channels/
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
})->with([
    // https://paystack.com/docs/payments/verify-payments/ — transaction statuses
    'abandoned', 'failed', 'ongoing', 'pending', 'processing', 'queued', 'reversed', 'success',
    // https://paystack.com/docs/payments/subscriptions/ — subscription statuses
    'active', 'non-renewing', 'attention', 'completed', 'cancelled',
    // https://paystack.com/docs/payments/refunds/ — refund statuses
    'needs-attention', 'processed',
    // https://paystack.com/docs/api/dispute/ — dispute statuses
    'awaiting-merchant-feedback', 'awaiting-bank-feedback', 'resolved',
    // https://paystack.com/docs/api/bulk-charge/ — batch statuses ("active, paused, or complete")
    'paused', 'complete',
    // https://paystack.com/docs/api/transfer/ — a transfer waiting for its OTP
    'otp',
]);

it('has no statuses beyond those in Paystack\'s docs', function () {
    $documented = [
        'abandoned', 'failed', 'ongoing', 'pending', 'processing', 'queued', 'reversed', 'success',
        'active', 'non-renewing', 'attention', 'completed', 'cancelled',
        'needs-attention', 'processed',
        'awaiting-merchant-feedback', 'awaiting-bank-feedback', 'resolved',
        'paused', 'complete', 'otp',
        'unknown', // the SDK's own fallback
    ];
    sort($documented);

    expect(enumValues(Status::class))->toBe($documented);
});

it('gives Kenyan account types the currencies in Paystack\'s docs', function () {
    // https://paystack.com/docs/transfers/creating-transfer-recipients/
    expect(BankType::KEPSS->getCurrencies())->toBe(['KES', 'USD'])
        ->and(BankType::MOBILE_MONEY_BUSINESS->getCurrencies())->toBe(['KES'])
        ->and(RecipientType::MOBILE_MONEY_BUSINESS->getCurrencies())->toBe(['KES']);
});

it('lets authorization recipients use every supported currency', function () {
    expect(RecipientType::AUTHORIZATION->getCurrencies())->toBe(['NGN', 'USD', 'GHS', 'ZAR', 'KES', 'XOF']);
});

it('lets Kenyan bank account recipients receive KES and USD', function () {
    // https://paystack.com/docs/transfers/creating-transfer-recipients/ — "KES and USD bank accounts in Kenya"
    expect(RecipientType::KEPSS->getCurrencies())->toBe(['KES', 'USD']);
});
