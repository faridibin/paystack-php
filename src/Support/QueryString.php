<?php

declare(strict_types=1);

namespace Faridibin\Paystack\Support;

/**
 * Writes bool query parameters the way Paystack documents them.
 *
 * Paystack documents bool query parameters such as `use_cursor` as true or false.
 * HTTP clients write a PHP bool as 1 or 0; List Banks accepts both, but other
 * endpoints are only documented with true and false, so both transports send those.
 */
final class QueryString
{
    /**
     * The request options with every bool in `query` written as "true" or "false".
     *
     * @param array $options Request options (Guzzle-style: `query`, `json`, `headers`)
     * @return array
     */
    public static function withBooleans(array $options): array
    {
        if (isset($options['query']) && \is_array($options['query'])) {
            array_walk_recursive($options['query'], function (mixed &$value): void {
                if (\is_bool($value)) {
                    $value = $value ? 'true' : 'false';
                }
            });
        }

        return $options;
    }
}
