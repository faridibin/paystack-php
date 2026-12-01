<?php

declare(strict_types=1);

namespace Faridibin\Paystack\Traits;

use DateTimeInterface;
use BackedEnum;
use ReflectionClass;
use ReflectionProperty;
use Faridibin\Paystack\Contracts\DataTransferObjects\DataTransferObject;

trait MapToArray
{
    /**
     * Convert the DTO to an array, excluding null values.
     *
     * Enums become their value, nested DTOs become arrays, and dates become
     * ISO 8601 strings that keep their offset and milliseconds
     * (e.g. "2024-05-01T12:00:00.000+00:00"), so they mean the same moment in any
     * app timezone.
     *
     * @return array
     */
    public function toArray(): array
    {
        $reflection = new ReflectionClass($this);
        $properties = $reflection->getProperties(ReflectionProperty::IS_READONLY);
        $array = [];

        foreach ($properties as $property) {
            $name = $property->getName();

            if (!$property->isInitialized($this)) {
                continue;
            }

            $value = $property->getValue($this);

            if ($value === null) {
                continue;
            }

            $array[$name] = match (true) {
                $value instanceof DateTimeInterface => $value->format(DateTimeInterface::RFC3339_EXTENDED),
                $value instanceof BackedEnum => $value->value,
                $value instanceof DataTransferObject => $value->toArray(),
                default => $value
            };
        }

        return $array;
    }

    /**
     * Convert the response to an object
     *
     * @return \stdClass
     */
    public function asObject(): \stdClass
    {
        return $this->arrayToObject(
            $this->toArray()
        );
    }

    /**
     * Recursively convert an array to an object.
     *
     * Sequential arrays stay arrays, with each item converted; associative arrays
     * become objects.
     *
     * @param array $array
     * @return \stdClass|array
     */
    private function arrayToObject(array $array): \stdClass|array
    {
        $object = new \stdClass();

        foreach ($array as $key => $value) {
            if (is_array($value)) {
                if (array_keys($value) === range(0, count($value) - 1)) {
                    $object->$key = array_map(function ($item) {
                        return is_array($item) ? $this->arrayToObject($item) : $item;
                    }, $value);
                } else {
                    $object->$key = $this->arrayToObject($value);
                }
            } else {
                $object->$key = $value;
            }
        }

        return $object;
    }
}
