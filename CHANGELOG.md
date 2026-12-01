# Changelog

All notable changes to `faridibin/paystack-php` are documented here. The format follows [Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and the package uses [Semantic Versioning](https://semver.org/spec/v2.0.0.html). Before 1.0, a minor version (0.4 to 0.5) may contain breaking changes; they are marked **Breaking**.

The README's "Upgrading from" sections explain how to move between versions.

## [0.5.0] - 2026-12-01

### Added

- `Response::getRaw()` returns the body exactly as Paystack sent it. `Response::get()` falls back to it for fields the DTO doesn't declare or couldn't read, so `get('currency')` returns `'EGP'` even though `Currency` has no EGP case.
- `Webhook::isIpWhitelisted()` takes an optional list of IPs. Without one, it uses the IPs in Paystack's docs.

### Changed

- **Breaking:** `toArray()` writes dates as ISO 8601 with their offset and milliseconds (`2024-08-22T09:15:02.000+00:00`) instead of `Y-m-d H:i:s`, which dropped the offset. This also applies to `Response::get()`, `Response::toArray()`, `HealthStatusDTO` and `HealthSummaryDTO`.
- DTOs are built by `Support\Hydrator` instead of `new Dto(...$data)`. A field a DTO doesn't declare is left out, a number sent as a string is converted to the declared type, and a value that can't be converted leaves the field at its default.
- Bool query parameters are sent as `true` and `false` (e.g. `use_cursor=true`), as Paystack's docs show them, instead of `1` and `0`.
- `Webhook::PAYSTACK_WHITELISTED_IPS` is public.
- `Webhook::validateSignature()` passes the expected signature to `hash_equals()` first, as PHP documents. Results are unchanged.
- `LogDTO` gives a Unix `start_time` the UTC timezone instead of the server's.
- Every method has a full docblock, and each enum names the Paystack docs page it follows.

### Fixed

- `verify()` and other calls threw "Unknown named parameter" when Paystack added a field (e.g. a new key inside `log`), and a `TypeError` when it sent a number as a string.
- `checkBalance()` and `fetchBalanceLedger()` threw on every real response.
- `createRecipient()` and `createBulkRecipients()` threw on every real response. They now return a `Generic`, and `isCollection()` is `false`.
- A response whose `data` is not an array threw.
- `LogDTO::getEndTime()` moved `start_time` forward each time it was called.

## [0.4.0] - 2026-11-30

### Added

- Keyless client: `new Paystack()` without a key works for public endpoints, and keyed calls throw `MissingSecretKeyException`.
- Transport options: `timeout` (default 30s), `connect_timeout` (default 10s), `retries`, `retry_delay` and `throw`. Retries only repeat requests that can't have been processed twice.
- `Channels`: `APPLE_PAY`, `CAPITEC_PAY`, `PAYATTITUDE`.
- `Currency`: `XOF`, and `getTransactionMinimum()`, which returns the minimum from Paystack's docs in the main unit (e.g. `50.00` for NGN).
- `Provider`: `ORANGE`, `WAVE`, `MPESA_OFFLINE`, `MPESA_TILL`, `SCAN_TO_PAY`, `TELECEL`, `AT_AIRTEL`.
- `Status`: `ATTENTION` and `COMPLETED` (subscriptions), `NEEDS_ATTENTION` and `PROCESSED` (refunds).
- `RecipientType::MOBILE_MONEY_BUSINESS` (M-PESA Paybill and Till numbers in Kenya).
- `WebhookEvent::BANK_TRANSFER_REJECTED` (`bank.transfer.rejected`).

### Changed

- **Breaking:** requires PHP 8.2 or newer.
- **Breaking:** requests time out after 30s instead of waiting forever. Pass `'timeout' => 0` to restore the old behaviour.
- **Breaking:** `ClientInterface::getSecretKey()` returns `?string`. Custom clients must call `PublicEndpoints::guard()` and never put the key in an exception.
- **Breaking:** `Currency::getBaseUnit()` returns `?string` (`null` for XOF, which has no subunit).
- `AuthenticationException`, `RateLimitException` and `ValidationException` extend `ApiException`, which still extends `PaystackException`.
- 5xx and 401 errors carry Paystack's own message instead of a fixed string.
- A failed `Response` no longer includes a `trace` entry.
- An enum value Paystack sends that its docs don't list becomes `null` instead of throwing `ValueError`. `BankDTO` and `CountryDTO` fields are nullable.
- `Currency`, `Provider`, `Channels`, `Status`, `RecipientType` and `BankType` match Paystack's docs. USD's description is "US Dollar". `RecipientType::AUTHORIZATION->getCurrencies()` returns every supported currency, `RecipientType::KEPSS` and `BankType::KEPSS` return `['KES', 'USD']`, and `BankType::MOBILE_MONEY_BUSINESS` returns `['KES']`.

### Deprecated

- `Provider::VODAFONE` (use `TELECEL`) and `Provider::AIRTEL_TIGO` (use `AT_AIRTEL`).

### Removed

- **Breaking:** `Interval::HOURLY`, `Reason::DISABLE_OTP`, `Status::TIMEOUT` and `Status::REFUNDED`, none of which appear in Paystack's docs.

## [0.3.0] - 2026-06-16

### Added

- Services: Balance, Direct Debit, Orders, Dedicated Virtual Accounts, Storefronts and Virtual Terminal.
- Customers: `initializeAuthorization()`, `verifyAuthorization()`, `initializeDirectDebit()`, `directDebitActivationCharge()`, `fetchMandateAuthorizations()`.
- Terminal: `sendEvent()`, `fetchEventStatus()`, `fetchTerminalStatus()`, `list()`, `fetch()`, `update()`, `commission()`, `decommission()`.
- Transfers: `exportTransfers()`, `resendOtp()`, `disableOtp()`, `disableOtpFinalize()`, `enableOtp()`.
- Products: `deleteProduct()`.
- `registerService()` and `registerServices()` on `PaystackInterface`.
- Docblocks for DTOs and enums, a Pest test suite, and CI and release workflows.

### Changed

- **Breaking:** requires PHP 8.1 or newer.
- **Breaking:** `TransfersInterface::initiateTransfer()` takes a required `$reference` before `$optional`.
- **Breaking:** parameter renames that affect named arguments: `CustomersInterface::update()` takes `$id` (was `$code`), and `SubaccountsInterface::createSubaccount()` takes `$settlementBank` (was `$bankCode`).
- DTO properties are nullable where Paystack may leave them out.

## [0.2.7] - 2025-11-02

### Changed

- `BankDTO::$type` uses the new `BankType` enum instead of `RecipientType`.

## [0.2.6] - 2025-11-02

### Added

- `BankDTO::$available_for_direct_debit`.

## [0.2.5] - 2025-11-02

### Added

- `Refunds::retryRefund()` for failed refunds, with the customer's bank account details.

## [0.2.4] - 2025-04-10

### Changed

- `InvoiceDTO::$amount` and `TransactionDTO::$amount` accept `int|string|null`.

## [0.2.3] - 2025-01-18

### Changed

- `PlanDTO::$send_invoices` and `PlanDTO::$send_sms` are nullable.

## [0.2.2] - 2025-01-18

### Added

- `PlanDTO::$send_invoices` and `PlanDTO::$send_sms`.

## [0.2.1] - 2025-01-14

### Fixed

- The `WebhookEvent` enum's namespace.

## [0.2.0] - 2025-01-13

### Added

- `Webhook` class with `validateSignature()` and `isIpWhitelisted()`.
- `WebhookEvent` enum with Paystack's webhook events and a description of each.
- `asObject()` on DTOs and responses, which returns `toArray()` as a `stdClass`.

### Changed

- `toArray()` includes only readonly properties, and skips those that aren't initialized.

## [0.1.9] - 2025-01-11

### Changed

- **Breaking:** Plans and Subscriptions methods drop the service name: `createPlan()` is now `create()`, and likewise `listPlans()`, `fetchPlan()`, `updatePlan()`, `createSubscription()`, `listSubscriptions()`, `fetchSubscription()` and `toggleSubscription()` (now `toggle()`).

## [0.1.8] - 2025-01-11

### Changed

- **Breaking:** Charge, Customers and Transactions methods drop the service name: `createCharge()` is now `create()`, `createCustomer()` is now `create()`, `setCustomerRiskStatus()` is now `setRiskStatus()`, `initializeTransaction()` is now `initialize()`, `verifyTransaction()` is now `verify()`, and likewise for the other create, fetch, update, list, validate and export methods.

## [0.1.7] - 2025-01-05

### Added

- `Interval::getTimeUnit()`.

## [0.1.6] - 2025-01-05

### Added

- `Interval::calculateNextDate()`, using Carbon (new dependency `nesbot/carbon`).

## [0.1.5] - 2024-12-31

### Added

- `Currency::getLocale()`.

## [0.1.4] - 2024-12-30

### Added

- `Response::get()` and support for the response's `meta`.
- `Generic` DTO for responses without a DTO class.
- `TransactionTotalsDTO`, `SubaccountDTO`, `HistoryDTO` and `LogDTO`.
- `MapToArray` trait for DTOs; `toArray()` leaves out null properties.
- `AuthorizationDTO::$mobile_money_number`, and `transactionDate`, `plan_object` and `subaccount` on `TransactionDTO`.
- Relationships on `CountryDTO`, and metadata on `PageDTO` and `SubaccountDTO`.

## [0.1.3] - 2024-12-19

### Added

- `TransactionDTO`, `RecipientDTO`, and authorizations, subscriptions and dates on `CustomerDTO`.

### Changed

- Transactions, Recipients and Customers return their DTOs.

## [0.1.2] - 2024-12-15

### Added

- `InvoiceDTO`, and the `Month` and `Interval` enums.
- More fields on `AuthorizationDTO`, `CustomerDTO`, `PlanDTO` and `SubscriptionDTO`.
- DTOs for Integration and Payments responses.

### Changed

- **Breaking:** `new Paystack()` requires a secret key and throws without one.

## [0.1.1] - 2024-12-09

### Added

- Health service with `HealthStatusDTO`, `HealthSummaryDTO` and the `Health` enum.
- `Paystack::registerService()` and `Paystack::registerServices()`.

### Changed

- `Client`, `Health`, `Paystack` and `Miscellaneous` are final.

## [0.1] - 2024-12-08

### Added

- First release: a Guzzle-based client and services for Apple Pay, Bulk Charges, Charge, Customers, Disputes, Integration, Miscellaneous, Payment Pages, Payment Requests, Plans, Products, Refunds, Settlements, Subaccounts, Subscriptions, Terminal, Transactions, Transaction Splits, Transfers, Transfer Recipients, Transfer Control and Verification.

[0.5.0]: https://github.com/faridibin/paystack-php/compare/v0.4.0...v0.5.0
[0.4.0]: https://github.com/faridibin/paystack-php/compare/v0.3.0...v0.4.0
[0.3.0]: https://github.com/faridibin/paystack-php/compare/v0.2.7...v0.3.0
[0.2.7]: https://github.com/faridibin/paystack-php/compare/v0.2.6...v0.2.7
[0.2.6]: https://github.com/faridibin/paystack-php/compare/v0.2.5...v0.2.6
[0.2.5]: https://github.com/faridibin/paystack-php/compare/v0.2.4...v0.2.5
[0.2.4]: https://github.com/faridibin/paystack-php/compare/v0.2.3...v0.2.4
[0.2.3]: https://github.com/faridibin/paystack-php/compare/v0.2.2...v0.2.3
[0.2.2]: https://github.com/faridibin/paystack-php/compare/v0.2.1...v0.2.2
[0.2.1]: https://github.com/faridibin/paystack-php/compare/v0.2.0...v0.2.1
[0.2.0]: https://github.com/faridibin/paystack-php/compare/v0.1.9...v0.2.0
[0.1.9]: https://github.com/faridibin/paystack-php/compare/v0.1.8...v0.1.9
[0.1.8]: https://github.com/faridibin/paystack-php/compare/v0.1.7...v0.1.8
[0.1.7]: https://github.com/faridibin/paystack-php/compare/v0.1.6...v0.1.7
[0.1.6]: https://github.com/faridibin/paystack-php/compare/v0.1.5...v0.1.6
[0.1.5]: https://github.com/faridibin/paystack-php/compare/v0.1.4...v0.1.5
[0.1.4]: https://github.com/faridibin/paystack-php/compare/v0.1.3...v0.1.4
[0.1.3]: https://github.com/faridibin/paystack-php/compare/v0.1.2...v0.1.3
[0.1.2]: https://github.com/faridibin/paystack-php/compare/v0.1.1...v0.1.2
[0.1.1]: https://github.com/faridibin/paystack-php/compare/v0.1...v0.1.1
[0.1]: https://github.com/faridibin/paystack-php/releases/tag/v0.1
