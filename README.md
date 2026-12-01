# paystack-php

A modern, type-safe PHP SDK for [Paystack](https://paystack.com) payment processing.

## Requirements

- PHP 8.2+
- Guzzle 7.x

## Installation

```bash
composer require faridibin/paystack-php:^0.4
```

## Getting Started

The `Paystack` client only registers the `health` service by default. Register the services you need before calling them.

```php
use Faridibin\Paystack\Paystack;
use Faridibin\Paystack\Services\Payments\Transactions\Transactions;
use Faridibin\Paystack\Services\Payments\Customers;
use Faridibin\Paystack\Contracts\Services\Payments\Transactions\TransactionsInterface;
use Faridibin\Paystack\Contracts\Services\Payments\CustomersInterface;

$paystack = new Paystack(secretKey: 'sk_live_...');

$paystack->registerServices([
    'transactions' => [Transactions::class, TransactionsInterface::class],
    'customers'    => [Customers::class, CustomersInterface::class],
]);

$paystack->transactions()->initialize(amount: 50000, email: 'customer@example.com');
$paystack->customers()->create(['email' => 'customer@example.com', 'first_name' => 'John', 'last_name' => 'Doe']);
```

The alias on the left of each entry is the dynamic method name you'll call on `$paystack`. Pick whatever names you like.

### Without a secret key

Some Paystack endpoints are public. A client created without a key can call them:

```php
use Faridibin\Paystack\Contracts\Services\MiscellaneousInterface;
use Faridibin\Paystack\Services\Miscellaneous;

$paystack = (new Paystack())
    ->registerService('miscellaneous', Miscellaneous::class, MiscellaneousInterface::class);

$banks = $paystack->miscellaneous()->listBanks('nigeria')->getData()->get();
```

The keyless endpoints are `GET /bank`, `GET /country`, `GET /address_verification/states` and `GET /decision/bin/{bin}`. Calling anything else without a key throws `Faridibin\Paystack\Exceptions\MissingSecretKeyException` before a request is sent, naming the endpoint and listing the public ones.

### Timeouts, retries and exceptions

Pass transport options as the third argument (or as an array to `Client`):

```php
$paystack = new Paystack('sk_live_...', options: [
    'timeout'         => 30,    // seconds to wait for a response (default 30, 0 = forever)
    'connect_timeout' => 10,    // seconds to wait while connecting (default 10)
    'retries'         => 2,     // extra attempts (default 0)
    'retry_delay'     => 200,   // first delay in ms, doubles each retry (default 200)
    'throw'           => false, // throw typed exceptions instead of returning failed responses
]);
```

Only failures that cannot have been processed twice are retried: 429 for any request, and connection errors or 5xx for GET requests only. A POST that timed out (a charge, a transfer) is never resent.

## Handling Errors

A failed call returns a failed `Response` carrying a typed exception with Paystack's message and the HTTP status. Throw it with `->throw()`, or set the `throw` option to throw on every failure:

```php
use Faridibin\Paystack\Exceptions\{ApiException, AuthenticationException, ConnectionException};

$response = $paystack->transactions()->verify('ref_abc123');

if ($response->failed()) {
    $response->getException()->getStatusCode(); // e.g. 404
}

try {
    $transaction = $paystack->transactions()->verify('ref_abc123')->throw()->getData();
} catch (AuthenticationException $e) {
    // 401: the secret key was rejected
} catch (ApiException $e) {
    // $e->getStatusCode(), $e->getMessage() (Paystack's), $e->getPaystackCode(), $e->getEndpoint()
} catch (ConnectionException $e) {
    // no response: DNS failure, refused connection, timeout
}
```

| Exception                   | When                                                      |
| --------------------------- | --------------------------------------------------------- |
| `ValidationException`       | HTTP 400 or 422                                           |
| `AuthenticationException`   | HTTP 401                                                  |
| `NotFoundException`         | HTTP 404                                                  |
| `RateLimitException`        | HTTP 429                                                  |
| `ServerErrorException`      | HTTP 5xx                                                  |
| `ApiException`              | Any other HTTP error; the parent of all of the above      |
| `ConnectionException`       | No response was received                                  |
| `MissingSecretKeyException` | A keyed endpoint was called without a key (always thrown) |

All extend `PaystackException`. Secret keys and bearer tokens are redacted from every exception message and payload, the underlying Guzzle exception (which holds the `Authorization` header) is never chained, and key parameters are marked `#[\SensitiveParameter]` so PHP keeps them out of stack traces. `Paystack` and `Client` instances refuse to be serialized and hide the key from `var_dump()`/`dd()`.

## Reading Responses

`getData()` returns the DTO for the call (a `TransactionDTO`, a `Collection` of `BankDTO`s, …) or a `Generic` for calls without one. DTOs are built so that a change on Paystack's side never makes a call throw: fields a DTO doesn't declare are left out of it, numbers Paystack sends as strings are converted, and a value that can't be converted leaves the field at its default.

Nothing Paystack sent is lost. `getRaw()` returns the decoded body as Paystack sent it, and `get()` reads a field from the DTO, falling back to that body:

```php
$response = $paystack->transactions()->verify('ref_abc123');

$response->getData()->status;   // Status::SUCCESS
$response->get('status');       // 'success'
$response->get('currency');     // 'EGP', although the Currency enum, which follows the docs, has no EGP case
$response->getRaw()['data'];    // everything Paystack sent
```

`toArray()` turns enums into their values and dates into ISO 8601 strings with their offset, e.g. `2024-08-22T09:15:02.000+00:00`, and leaves out null fields.

## Services

### Payments

| Suggested alias      | Service class                                 |
| -------------------- | --------------------------------------------- |
| `transactions()`     | `Services\Payments\Transactions\Transactions` |
| `splits()`           | `Services\Payments\Transactions\Splits`       |
| `customers()`        | `Services\Payments\Customers`                 |
| `charge()`           | `Services\Payments\Charge`                    |
| `bulkCharges()`      | `Services\Payments\BulkCharges`               |
| `refunds()`          | `Services\Payments\Refunds`                   |
| `subaccounts()`      | `Services\Payments\Subaccounts`               |
| `disputes()`         | `Services\Payments\Disputes`                  |
| `settlements()`      | `Services\Payments\Settlements`               |
| `paymentRequests()`  | `Services\Payments\PaymentRequests`           |
| `dedicatedAccount()` | `Services\Payments\DedicatedAccount`          |
| `terminal()`         | `Services\Payments\Terminal`                  |
| `applePay()`         | `Services\Payments\ApplePay`                  |

### Transfers

| Suggested alias | Service class                   |
| --------------- | ------------------------------- |
| `transfers()`   | `Services\Transfers\Transfers`  |
| `recipients()`  | `Services\Transfers\Recipients` |
| `control()`     | `Services\Transfers\Control`    |

### Recurring

| Suggested alias   | Service class                      |
| ----------------- | ---------------------------------- |
| `plans()`         | `Services\Recurring\Plans`         |
| `subscriptions()` | `Services\Recurring\Subscriptions` |

### Commerce

| Suggested alias  | Service class                    |
| ---------------- | -------------------------------- |
| `products()`     | `Services\Commerce\Products`     |
| `paymentPages()` | `Services\Commerce\PaymentPages` |

### Other

| Suggested alias     | Service class              |
| ------------------- | -------------------------- |
| `integration()`     | `Services\Integration`     |
| `verification()`    | `Services\Verification`    |
| `miscellaneous()`   | `Services\Miscellaneous`   |
| `balance()`         | `Services\Balance`         |
| `directDebit()`     | `Services\DirectDebit`     |
| `virtualTerminal()` | `Services\VirtualTerminal` |
| `storefront()`      | `Services\Storefront`      |
| `order()`           | `Services\Order`           |

## Examples

### Transactions

```php
// Initialize a transaction
$response = $paystack->transactions()->initialize(amount: 50000, email: 'customer@example.com');
$authUrl  = $response->getData()->authorization_url;

// Verify a transaction
$paystack->transactions()->verify('ref_abc123');

// List transactions
$paystack->transactions()->list(perPage: 20, page: 1);

// Fetch a transaction by id
$paystack->transactions()->fetch('123456789');

// Charge a saved authorization
$paystack->transactions()->chargeAuthorization('AUTH_xxx', amount: 10000, email: 'customer@example.com');

// Partial debit
$paystack->transactions()->partialDebit('AUTH_xxx', amount: 10000, currency: 'NGN', email: 'customer@example.com');
```

### Customers

```php
// Create a customer
$paystack->customers()->create([
    'email'      => 'john@example.com',
    'first_name' => 'John',
    'last_name'  => 'Doe',
    'phone'      => '+2348000000000',
]);

// Fetch a customer
$paystack->customers()->fetch('CUS_xxx');

// Update a customer
$paystack->customers()->update('CUS_xxx', ['first_name' => 'Jane']);

// Validate a customer's identity (e.g. BVN check)
$paystack->customers()->validate('CUS_xxx', [
    'first_name'      => 'John',
    'last_name'       => 'Doe',
    'type'            => 'bank_account',
    'value'           => '0123456789',
    'country'         => 'NG',
    'bvn'             => '12345678901',
    'bank_code'       => '058',
    'account_number'  => '0123456789',
]);

// Whitelist or blacklist a customer
$paystack->customers()->setRiskStatus('CUS_xxx', 'allow');
```

### Transfers

```php
use Faridibin\Paystack\Enums\Currency;

// Initiate a transfer (reference must be unique per request — required for idempotency)
$paystack->transfers()->initiateTransfer(
    amount:    10000,
    recipient: 'RCP_xxx',
    reference: 'pay_invoice_42_2026_04',
    optional:  ['reason' => 'Payment for services'],
);

// Finalize a transfer (when OTP is required)
$paystack->transfers()->finalizeTransfer('TRF_xxx', '123456');

// Bulk transfers
$paystack->transfers()->initiateBulkTransfer(Currency::NGN, [
    ['amount' => 5000, 'recipient' => 'RCP_aaa', 'reference' => 'inv_1', 'reason' => 'Invoice 1'],
    ['amount' => 7500, 'recipient' => 'RCP_bbb', 'reference' => 'inv_2', 'reason' => 'Invoice 2'],
]);

// Verify and fetch
$paystack->transfers()->verifyTransfer('ref_abc123');
$paystack->transfers()->fetchTransfer('TRF_xxx');
```

### Recipients

```php
use Faridibin\Paystack\Enums\RecipientType;

// Create a single recipient
$paystack->recipients()->createRecipient(
    type:          RecipientType::NUBAN,
    name:          'John Doe',
    accountNumber: '0123456789',
    bankCode:      '058',
);

// Bulk recipients
$paystack->recipients()->createBulkRecipients([
    ['type' => 'nuban', 'name' => 'John Doe',  'account_number' => '0123456789', 'bank_code' => '058'],
    ['type' => 'nuban', 'name' => 'Jane Smith','account_number' => '0987654321', 'bank_code' => '058'],
]);
```

### Plans & Subscriptions

```php
use Faridibin\Paystack\Enums\PlanInterval;

// Create a plan
$paystack->plans()->create('Pro Monthly', amount: 500000, interval: PlanInterval::MONTHLY);

// Subscribe a customer
$paystack->subscriptions()->create('CUS_xxx', 'PLN_xxx');

// Enable / disable a subscription (token is the email_token from the subscription object)
$paystack->subscriptions()->toggle('SUB_xxx', 'tok_xxx', active: true);
$paystack->subscriptions()->toggle('SUB_xxx', 'tok_xxx', active: false);

// Generate or email a card-update link for the subscription
$paystack->subscriptions()->generateUpdateSubscriptionLink('SUB_xxx');
$paystack->subscriptions()->sendUpdateSubscriptionLink('SUB_xxx');
```

### Splits

```php
use Faridibin\Paystack\Enums\SplitType;
use Faridibin\Paystack\Enums\Bearer;
use Faridibin\Paystack\Enums\Currency;

$paystack->splits()->createSplit(
    name:             'Halfsies',
    type:             SplitType::PERCENTAGE,
    currency:         Currency::NGN,
    subaccounts:      [['subaccount' => 'ACCT_xxx', 'share' => 50]],
    bearer:           Bearer::SUB_ACCOUNT,
    bearerSubaccount: 'ACCT_xxx',
);
```

### Storefront

```php
$paystack->storefront()->create([
    'name'        => 'My Store',
    'slug'        => 'my-store',
    'description' => 'Curated goods',
    'currency'    => 'NGN',
]);

$paystack->storefront()->verifySlug('my-store');
$paystack->storefront()->fetch('1');
$paystack->storefront()->update('1', ['name' => 'My New Store']);
$paystack->storefront()->addProducts('1', ['products' => [10, 20]]);
$paystack->storefront()->publish('1');
$paystack->storefront()->duplicate('1');
$paystack->storefront()->fetchOrders('1');
$paystack->storefront()->listProducts('1');
$paystack->storefront()->delete('1');
```

### Orders

```php
$paystack->order()->create([
    'amount'   => 50000,
    'currency' => 'NGN',
    'items'    => [['product' => 1, 'quantity' => 2]],
]);

$paystack->order()->list(perPage: 20, page: 1);
$paystack->order()->fetch('ORD_xxx');
$paystack->order()->fetchByProduct('123');
$paystack->order()->validate('ORD_xxx');
```

### Miscellaneous

```php
$paystack->miscellaneous()->listCountries();
$paystack->miscellaneous()->listStates('CA');
$paystack->miscellaneous()->listBanks('nigeria');
```

## Webhook Verification

Use `Webhook::validateSignature()` and `Webhook::isIpWhitelisted()` to authenticate incoming Paystack webhooks:

```php
use Faridibin\Paystack\Webhook;
use Faridibin\Paystack\Exceptions\PaystackException;

$payload   = file_get_contents('php://input');
$signature = $_SERVER['HTTP_X_PAYSTACK_SIGNATURE'] ?? '';
$ip        = $_SERVER['REMOTE_ADDR'] ?? '';

try {
    Webhook::isIpWhitelisted($ip);
    Webhook::validateSignature($payload, $signature, 'sk_live_...');

    $event = json_decode($payload, true);

    match ($event['event']) {
        'charge.success'   => handleChargeSuccess($event['data']),
        'transfer.success' => handleTransferSuccess($event['data']),
        default            => null,
    };

    http_response_code(200);
} catch (PaystackException $e) {
    http_response_code(403);
}
```

Paystack's docs list these IP addresses for webhooks, and `isIpWhitelisted()` checks against them (`Webhook::PAYSTACK_WHITELISTED_IPS`):

- `52.31.139.75`
- `52.49.173.169`
- `52.214.14.220`

If Paystack announces new addresses before this package is updated, pass your own list; an empty list falls back to Paystack's:

```php
Webhook::isIpWhitelisted($ip, explode(',', getenv('PAYSTACK_WEBHOOK_IPS') ?: ''));
```

## Upgrading from 0.4

- **Dates in `toArray()` are ISO 8601 with their offset**, e.g. `2024-08-22T09:15:02.000+00:00` instead of `2024-08-22 09:15:02`. The old format dropped the offset, so an app in a timezone other than UTC that parsed it read the wrong time. This also applies to `Response::get()`, `Response::toArray()`, `HealthStatusDTO` and `HealthSummaryDTO`.
- **Responses no longer throw when Paystack changes its data.** A field a DTO didn't declare (e.g. a new one inside `log`) threw "Unknown named parameter" out of `verify()`, and a number sent as a string threw a `TypeError`. DTOs are now built by `Support\Hydrator`; see [Reading Responses](#reading-responses).
- **New `Response::getRaw()`** returns the body as Paystack sent it. `Response::get()` falls back to it for fields the DTO doesn't declare or couldn't read.
- **Fixed calls that always threw on a real response:** `checkBalance()` and `fetchBalanceLedger()` (lists without a DTO), and `createRecipient()` and `createBulkRecipients()` (a single object marked as a list). The last two now return a `Generic` and `isCollection()` is `false`.
- **`LogDTO::getEndTime()`** no longer moves `start_time` forward each time it is called, and a Unix `start_time` is read as UTC.
- **Bool query parameters are sent as `true` and `false`** (e.g. `use_cursor=true`), as Paystack's docs show them, instead of `1` and `0`.
- **`Webhook::isIpWhitelisted()` takes an optional list of IPs**, and `Webhook::PAYSTACK_WHITELISTED_IPS` is now public. `validateSignature()` now passes the expected signature to `hash_equals()` first, as PHP documents; results are unchanged.

## Upgrading from 0.3

- **PHP 8.2 or newer is required.** PHP 8.1 reached end of life on 31 December 2025, so 0.4 drops it. Apps still on 8.1 can stay on `^0.3`.
- **`new Paystack()` without a key no longer throws.** It builds a keyless client; keyed calls throw `MissingSecretKeyException` instead.
- **Requests time out after 30s** (10s to connect) instead of waiting forever. Pass `'timeout' => 0` to restore the old behaviour.
- **Exception hierarchy:** `AuthenticationException`, `RateLimitException` and `ValidationException` now extend `ApiException` (still `PaystackException`), so `catch (ApiException $e)` also catches them. Their old constructors still work.
- **Error messages:** 5xx errors carry Paystack's message (falling back to "Paystack is currently unavailable (HTTP 503).") instead of a fixed string, and 401 errors carry Paystack's message instead of "Invalid API key provided".
- **`ClientInterface::getSecretKey()`** returns `?string`. Custom clients must call `PublicEndpoints::guard()` and never put the key in an exception.
- **Failed `Response` data** no longer includes a `trace` entry.
- **DTOs:** unknown enum values from Paystack (a new currency, channel or status) now become `null` instead of throwing `ValueError`; `BankDTO` and `CountryDTO` fields are nullable. `Channels` gains `APPLE_PAY`, `CAPITEC_PAY`, `PAYATTITUDE`.
- **`Currency` matches the supported currencies table in Paystack's docs:** it gains `XOF`, which has no subunit, so `getBaseUnit()` now returns `?string` (`null` for XOF; XOF amounts are still sent multiplied by 100). USD's description is now "US Dollar". New `getTransactionMinimum()` returns the docs' minimum in the main unit (e.g. `50.00` for NGN). Paystack's bank list also includes banks in currencies and bank types its docs don't cover (Egypt's EGP banks, Rwanda's RWF banks, and the `bceao`, `bnr` and `iban` types); those banks still load, with `currency` or `type` set to `null`.
- **`Provider` matches the provider codes on Paystack's payment channels page:** it gains `ORANGE`, `WAVE`, `MPESA_OFFLINE`, `MPESA_TILL` and `SCAN_TO_PAY`. `VODAFONE` is now `TELECEL` and `AIRTEL_TIGO` is now `AT_AIRTEL`; the old names still work but are deprecated, and a case's `->name` now returns the new name.
- **Other enums now match Paystack's docs:**
    - `Interval::HOURLY` is removed; the docs' plan intervals start at daily. A plan Paystack returns as `hourly` now loads with `interval` set to `null`.
    - `Reason::DISABLE_OTP` is removed; the docs allow only `resend_otp` or `transfer`.
    - `Status` gains `ATTENTION` and `COMPLETED` (subscriptions) and `NEEDS_ATTENTION` and `PROCESSED` (refunds). `Status::TIMEOUT` and `Status::REFUNDED` are removed; neither appears in the docs.
    - `RecipientType` gains `MOBILE_MONEY_BUSINESS` (M-PESA Paybill and Till numbers in Kenya, KES).
    - `RecipientType::AUTHORIZATION->getCurrencies()` returns every supported currency (now including XOF), since the docs say "All".
    - `RecipientType::KEPSS` and `BankType::KEPSS` return `['KES', 'USD']`, since Kenyan bank accounts can receive both. `BankType::MOBILE_MONEY_BUSINESS` returns `['KES']` (it was `['GHS', 'KES']`).
    - `WebhookEvent` gains `BANK_TRANSFER_REJECTED` (`bank.transfer.rejected`), sent when a Pay with Transfer or Pesalink payment is rejected.

## Changelog

Every release is listed in [CHANGELOG.md](CHANGELOG.md).

## Testing

```bash
composer test
```

## License

MIT
