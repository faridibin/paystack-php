<?php

declare(strict_types=1);

namespace Faridibin\Paystack\DataTransferObjects;

use Faridibin\Paystack\Contracts\DataTransferObjects\DataTransferObject;
use Faridibin\Paystack\Support\Hydrator;

/**
 * A typed collection of Paystack Data Transfer Objects.
 *
 * Holds an array of DTO instances of a given class, hydrated from raw API data.
 */
class Collection implements DataTransferObject
{
    /**
     * The items property of the collection
     *
     * @var array $items
     */
    public readonly array $items;

    /**
     * The Collection DTO constructor.
     *
     * Each array item becomes an instance of the DTO class, built by the Hydrator so
     * fields Paystack adds later cannot break it. Items that are not arrays are kept
     * as they are.
     *
     * @param array $items The items Paystack sent
     * @param string|null $dtoClass The DTO class for each item, or null to keep the arrays
     */
    public function __construct(array $items = [], ?string $dtoClass = null)
    {
        $this->items = ($dtoClass && class_exists($dtoClass, true)) ? array_map(
            fn (mixed $item): mixed => self::item($item, $dtoClass),
            $items
        ) : $items;
    }

    /**
     * Build one item: a Generic wraps the array as it is, any other DTO goes
     * through the Hydrator.
     *
     * @param mixed $item The item Paystack sent
     * @param class-string $dtoClass The DTO class for the item
     * @return mixed
     */
    private static function item(mixed $item, string $dtoClass): mixed
    {
        if (!\is_array($item)) {
            return $item;
        }

        return is_a($dtoClass, Generic::class, true) ? new $dtoClass($item) : Hydrator::make($dtoClass, $item);
    }

    /**
     * Get the items property of the collection
     *
     * @return array
     */
    public function get(): array
    {
        return $this->items;
    }

    /**
     * Convert the collection to an array
     *
     * @return array
     */
    public function toArray(): array
    {
        return array_map(
            fn($item) => $item instanceof DataTransferObject ? $item->toArray() : $item,
            $this->items
        );
    }
}
