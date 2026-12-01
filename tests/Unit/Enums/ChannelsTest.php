<?php

/**
 * Channels must match the `channels` list in Paystack's Initialize Transaction
 * docs (https://paystack.com/docs/api/transaction/). Change this list only when
 * Paystack's docs change.
 */

use Faridibin\Paystack\Enums\Channels;

it('has exactly the channels in Paystack\'s docs', function () {
    $docs = ['card', 'bank', 'apple_pay', 'ussd', 'qr', 'mobile_money', 'bank_transfer', 'eft', 'capitec_pay', 'payattitude'];

    $ours = Channels::getList();
    sort($ours);
    sort($docs);

    expect($ours)->toBe($docs);
});
