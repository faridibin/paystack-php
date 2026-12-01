<?php

declare(strict_types=1);

namespace Faridibin\Paystack;

use Faridibin\Paystack\Exceptions\PaystackException;

/**
 * Utility class for validating Paystack webhook requests.
 *
 * Provides HMAC-SHA512 signature validation and Paystack IP whitelisting.
 * Chain {@see validateSignature()} and {@see isIpWhitelisted()} for full validation.
 */
class Webhook
{
    /**
     * The IP addresses Paystack sends webhooks from, as listed at
     * https://paystack.com/docs/payments/webhooks/. Used when isIpWhitelisted()
     * is not given a list of its own.
     *
     * @var list<string>
     */
    public const PAYSTACK_WHITELISTED_IPS = [
        '52.31.139.75',
        '52.49.173.169',
        '52.214.14.220',
    ];

    /**
     * Validate the webhook signature.
     *
     * @param string $payload The raw request body
     * @param string $signature The X-Paystack-Signature header
     * @param string $secretKey The secret key of the account the webhook is for
     * @return self
     * @throws PaystackException When the key is empty or the signature does not match.
     */
    public static function validateSignature(string $payload, string $signature, #[\SensitiveParameter] string $secretKey): self
    {
        if (empty($secretKey)) {
            throw new PaystackException('No secret key provided');
        }

        $expectedSignature = hash_hmac('sha512', $payload, $secretKey);

        if (!hash_equals($expectedSignature, $signature)) {
            throw new PaystackException('Invalid signature');
        }

        return new self();
    }

    /**
     * Check that the request came from one of Paystack's IP addresses.
     *
     * Pass your own list to accept addresses Paystack announces before this
     * package is updated. Null or an empty list uses PAYSTACK_WHITELISTED_IPS.
     *
     * @param string $ip The IP address the request came from
     * @param array<string>|null $ips The allowed IP addresses
     * @return self
     * @throws PaystackException When the IP is not in the list.
     */
    public static function isIpWhitelisted(string $ip, ?array $ips = null): self
    {
        if (!in_array($ip, self::allowedIps($ips), true)) {
            throw new PaystackException('IP not whitelisted');
        }

        return new self();
    }

    /**
     * The allowed IP addresses: the given list, trimmed, or Paystack's own.
     *
     * @param array<string>|null $ips The allowed IP addresses
     * @return list<string>
     */
    private static function allowedIps(?array $ips): array
    {
        $ips = array_values(array_filter(
            array_map(fn (mixed $ip): string => trim((string) $ip), $ips ?? []),
            fn (string $ip): bool => $ip !== ''
        ));

        return $ips === [] ? self::PAYSTACK_WHITELISTED_IPS : $ips;
    }
}
