<?php

declare(strict_types=1);

namespace Tavaan\Engines\Collection;

use Tavaan\Contracts\Manifest;
use Tavaan\Engines\AbstractEngine;
use Tavaan\Engines\Database\DatabaseEngine;
use Tavaan\Engines\Transaction\TransactionEngine;

/**
 * موتور ۱۱۳ — Collection: مجموعه عملیاتی (phase 350، orm).
 */
final class CollectionEngine extends AbstractEngine
{
    /** @param list<mixed> $items */
    public function make(array $items): object
    {
        return new class($items) implements \IteratorAggregate, \Countable {
            public function __construct(private array $items)
            {
            }

            public function filter(callable $predicate): object
            {
                return new self(array_values(array_filter($this->items, $predicate)));
            }

            public function map(callable $fn): object
            {
                return new self(array_map($fn, $this->items));
            }

            public function first(): mixed
            {
                return $this->items[0] ?? null;
            }

            public function last(): mixed
            {
                return $this->items === [] ? null : $this->items[count($this->items) - 1];
            }

            public function count(): int
            {
                return count($this->items);
            }

            public function getIterator(): \ArrayIterator
            {
                return new \ArrayIterator($this->items);
            }

            /** @return list<mixed> */
            public function toArray(): array
            {
                return $this->items;
            }
        };
    }

    public function manifest(): Manifest
    {
        return new Manifest(id: 'engine.collection', version: '0.1.0', name: 'Collection', persianName: 'مجموعه', layer: 0, phase: 350, group: 'orm', dependsOn: []);
    }
}
