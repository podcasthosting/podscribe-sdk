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
final class Page implements Countable, IteratorAggregate
{
    /** @var list<T> */
    private array $items;

    private int $currentPage;

    private int $lastPage;

    private int $perPage;

    private int $total;

    /**
     * @param list<T> $items
     */
    private function __construct(array $items, int $currentPage, int $lastPage, int $perPage, int $total)
    {
        $this->items = $items;
        $this->currentPage = $currentPage;
        $this->lastPage = $lastPage;
        $this->perPage = $perPage;
        $this->total = $total;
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
            array_map($mapItem, Data::listOfArrays($response, 'data')),
            Data::int($meta, 'current_page'),
            Data::int($meta, 'last_page'),
            Data::int($meta, 'per_page'),
            Data::int($meta, 'total')
        );
    }

    /**
     * @return list<T>
     */
    public function getItems(): array
    {
        return $this->items;
    }

    public function getCurrentPage(): int
    {
        return $this->currentPage;
    }

    public function getLastPage(): int
    {
        return $this->lastPage;
    }

    public function getPerPage(): int
    {
        return $this->perPage;
    }

    /**
     * The number of items on all pages.
     */
    public function getTotal(): int
    {
        return $this->total;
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
