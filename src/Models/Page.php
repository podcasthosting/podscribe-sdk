<?php

declare(strict_types=1);

namespace Podcasthosting\Podscribe\Models;

use ArrayIterator;
use Countable;
use IteratorAggregate;
use Podcasthosting\Podscribe\Support\Data;

/**
 * One page of a list.
 *
 * @template T
 * @implements IteratorAggregate<int, T>
 */
final readonly class Page implements Countable, IteratorAggregate
{
    /**
     * @param list<T> $items
     * @param int $total The number of items on all pages.
     */
    public function __construct(
        public array $items,
        public int $currentPage,
        public int $lastPage,
        public int $perPage,
        public int $total,
    ) {
    }

    /**
     * @template TItem
     * @param array<mixed> $response
     * @param callable(array<mixed>): TItem $mapItem
     * @return self<TItem>
     */
    public static function fromResponse(array $response, callable $mapItem): self
    {
        $meta = Data::array($response, 'meta');

        return new self(
            items: array_map($mapItem, Data::listOfArrays($response, 'data')),
            currentPage: Data::int($meta, 'current_page'),
            lastPage: Data::int($meta, 'last_page'),
            perPage: Data::int($meta, 'per_page'),
            total: Data::int($meta, 'total'),
        );
    }

    public function hasMorePages(): bool
    {
        return $this->currentPage < $this->lastPage;
    }

    public function count(): int
    {
        return count($this->items);
    }

    /**
     * @return ArrayIterator<int, T>
     */
    public function getIterator(): ArrayIterator
    {
        return new ArrayIterator($this->items);
    }
}
