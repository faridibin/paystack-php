<?php

declare(strict_types=1);

namespace Faridibin\Paystack\Support;

/**
 * Removes Paystack secret keys and bearer tokens from text before it reaches an
 * exception message, a log line or an error payload.
 */
final class Redactor
{
    public const MASK = '[redacted]';

    private const PATTERNS = [
        '/\bBearer\s+[A-Za-z0-9._\-]+/i',
        '/\bsk_(?:test|live)_[A-Za-z0-9]+/',
    ];

    /**
     * Replace secret keys and bearer tokens in the text with the mask.
     *
     * @param string $value
     * @return string
     */
    public static function redact(string $value): string
    {
        return (string) preg_replace(self::PATTERNS, self::MASK, $value);
    }

    /**
     * Recursively redact every string in an array.
     *
     * @param array<mixed> $values
     * @return array<mixed>
     */
    public static function redactArray(array $values): array
    {
        array_walk_recursive($values, function (&$value): void {
            if (\is_string($value)) {
                $value = self::redact($value);
            }
        });

        return $values;
    }
}
