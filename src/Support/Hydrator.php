<?php

declare(strict_types=1);

namespace Faridibin\Paystack\Support;

use ReflectionClass;
use ReflectionNamedType;
use ReflectionParameter;
use ReflectionUnionType;

/**
 * Builds a DTO from the data Paystack sent.
 *
 * Building a DTO with `new Dto(...$data)` throws when Paystack adds a field the
 * constructor does not declare, or sends a number as a string, which would turn a
 * successful verify() into an exception. The hydrator instead:
 *
 * - passes only the fields the constructor declares; the rest stay readable through
 *   Response::getRaw() and Response::get();
 * - converts a value to the declared type when nothing is lost: "42" to 42, 42 to
 *   "42", "4.5" to 4.5, and 1, 0, "1", "0", "true" or "false" to a bool;
 * - leaves out a value it cannot convert, so the parameter keeps its default.
 */
final class Hydrator
{
    /**
     * Constructor parameters by class and name, so each class is reflected once.
     *
     * @var array<class-string, array<string, ReflectionParameter>>
     */
    private static array $parameters = [];

    /**
     * Build an instance of the class from Paystack data.
     *
     * @template T of object
     *
     * @param class-string<T> $class The DTO class
     * @param array $data The fields Paystack sent
     * @return T
     */
    public static function make(string $class, array $data): object
    {
        $parameters = self::parameters($class);
        $arguments = [];

        foreach ($data as $name => $value) {
            if (!\is_string($name) || !isset($parameters[$name])) {
                continue;
            }

            [$fits, $value] = self::fit($value, $parameters[$name]);

            if ($fits || !$parameters[$name]->isDefaultValueAvailable()) {
                $arguments[$name] = $value;
            }
        }

        return new $class(...$arguments);
    }

    /**
     * The class's named constructor parameters, without the variadic one.
     *
     * @param class-string $class The DTO class
     * @return array<string, ReflectionParameter>
     */
    private static function parameters(string $class): array
    {
        if (!isset(self::$parameters[$class])) {
            $parameters = [];

            foreach ((new ReflectionClass($class))->getConstructor()?->getParameters() ?? [] as $parameter) {
                if (!$parameter->isVariadic()) {
                    $parameters[$parameter->getName()] = $parameter;
                }
            }

            self::$parameters[$class] = $parameters;
        }

        return self::$parameters[$class];
    }

    /**
     * Whether the value fits the parameter's type, after converting it if needed.
     *
     * @param mixed $value The value Paystack sent
     * @param ReflectionParameter $parameter The constructor parameter it is for
     * @return array{0: bool, 1: mixed} Whether it fits, and the value to pass
     */
    private static function fit(mixed $value, ReflectionParameter $parameter): array
    {
        $type = $parameter->getType();

        if ($value === null) {
            return [$type === null || $type->allowsNull(), null];
        }

        $names = self::typeNames($type);

        if ($names === null) {
            return [true, $value];
        }

        foreach ($names as $name) {
            if (self::is($value, $name)) {
                return [true, $value];
            }
        }

        $stringLast = [...array_diff($names, ['string']), ...array_intersect($names, ['string'])];

        foreach ($stringLast as $name) {
            $converted = self::convert($value, $name);

            if ($converted !== null) {
                return [true, $converted];
            }
        }

        return [false, $value];
    }

    /**
     * The names of the types a parameter accepts, or null when any value is
     * left for PHP to check (no type, or an intersection type).
     *
     * @param \ReflectionType|null $type The parameter's type
     * @return list<string>|null
     */
    private static function typeNames(?\ReflectionType $type): ?array
    {
        if ($type instanceof ReflectionNamedType) {
            return [$type->getName()];
        }

        if (!$type instanceof ReflectionUnionType) {
            return null;
        }

        $names = [];

        foreach ($type->getTypes() as $member) {
            if (!$member instanceof ReflectionNamedType) {
                return null;
            }

            $names[] = $member->getName();
        }

        return $names;
    }

    /**
     * Whether the value already is of the named type.
     *
     * @param mixed $value The value Paystack sent
     * @param string $name A built-in type or class name
     * @return bool
     */
    private static function is(mixed $value, string $name): bool
    {
        return match ($name) {
            'mixed' => true,
            'int' => \is_int($value),
            'float' => \is_float($value) || \is_int($value),
            'string' => \is_string($value),
            'bool' => \is_bool($value),
            'true' => $value === true,
            'false' => $value === false,
            'array' => \is_array($value),
            'iterable' => is_iterable($value),
            'object' => \is_object($value),
            'callable' => \is_callable($value),
            'null' => false,
            default => $value instanceof $name,
        };
    }

    /**
     * Convert the value to the named type, or return null if that would lose data.
     *
     * @param mixed $value The value Paystack sent
     * @param string $name A built-in type or class name
     * @return int|float|string|bool|null
     */
    private static function convert(mixed $value, string $name): int|float|string|bool|null
    {
        return match ($name) {
            'int' => self::toInt($value),
            'float' => \is_string($value) && is_numeric($value) ? (float) $value : null,
            'string' => \is_int($value) || \is_float($value) ? (string) $value : null,
            'bool' => self::toBool($value),
            default => null,
        };
    }

    /**
     * A whole number sent as a string ("42") or a float (42.0), as an int.
     *
     * @param mixed $value The value Paystack sent
     * @return int|null
     */
    private static function toInt(mixed $value): ?int
    {
        if (\is_string($value)) {
            $int = filter_var($value, FILTER_VALIDATE_INT);

            return $int === false ? null : $int;
        }

        if (\is_float($value) && is_finite($value) && floor($value) === $value && $value >= PHP_INT_MIN && $value < PHP_INT_MAX) {
            return (int) $value;
        }

        return null;
    }

    /**
     * 1, 0, "1", "0", "true" or "false" as a bool.
     *
     * @param mixed $value The value Paystack sent
     * @return bool|null
     */
    private static function toBool(mixed $value): ?bool
    {
        $value = \is_string($value) ? strtolower(trim($value)) : $value;

        return match ($value) {
            1, '1', 'true' => true,
            0, '0', 'false' => false,
            default => null,
        };
    }
}
