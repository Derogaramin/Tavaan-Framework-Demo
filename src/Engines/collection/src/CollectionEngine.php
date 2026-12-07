<?php

declare(strict_types=1);

namespace Tavaan\Engines\Collection;

use Tavaan\Contracts\Manifest;
use Tavaan\Engines\AbstractEngine;
use Tavaan\Exception\Infrastructure\Hydration;

/**
 * موتور ۱۱۳ — Collection: مجموعهٔ عملیاتی تغییرناپذیر (phase 350، orm).
 *
 * بازنویسی کامل (DOC-FOLLOWUP-013، گروه ۵b):
 *  - پیاده‌سازی کامل \IteratorAggregate + \Countable + \ArrayAccess + \JsonSerializable.
 *  - تغییرناپذیر: offsetSet/offsetUnset → Hydration (مجموعهٔ تغییرناپذیر).
 *  - toArray کپی برمی‌گرداند (فراخوان نمی‌تواند مجموعه را از بیرون تغییر دهد).
 *  - map/filter با array_values (اندیس‌های متوالی ۰،۱،۲).
 *  - سازنده array_values می‌کند (نرمال‌سازی به فهرست).
 *
 * dependsOn: [] (بدون تغییر).
 */
final class CollectionEngine extends AbstractEngine
{
    /** @param list<mixed> $items */
    public function make(array $items): object
    {
        return new class(array_values($items)) implements \IteratorAggregate, \Countable, \ArrayAccess, \JsonSerializable {
            /** @param list<mixed> $items */
            public function __construct(
                private readonly array $items,
            ) {
            }

            public function filter(callable $predicate): object
            {
                return new self(array_values(array_filter($this->items, $predicate)));
            }

            public function map(callable $fn): object
            {
                return new self(array_values(array_map($fn, $this->items)));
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
                return new \ArrayIterator(array_values($this->items));
            }

            /** @return list<mixed> کپی سطحی (تغییرناپذیر به فراخوان). */
            public function toArray(): array
            {
                return array_values([...$this->items]);
            }

            public function jsonSerialize(): array
            {
                return $this->toArray();
            }

            public function offsetExists(mixed $offset): bool
            {
                return is_int($offset) && isset($this->items[$offset]);
            }

            public function offsetGet(mixed $offset): mixed
            {
                return is_int($offset) ? ($this->items[$offset] ?? null) : null;
            }

            public function offsetSet(mixed $offset, mixed $value): never
            {
                Hydration::raise('مجموعه تغییرناپذیر است — collection is immutable', ['offset' => $offset]);
            }

            public function offsetUnset(mixed $offset): never
            {
                Hydration::raise('مجموعه تغییرناپذیر است — collection is immutable', ['offset' => $offset]);
            }
        };
    }

    public function manifest(): Manifest
    {
        return new Manifest(
            id: 'engine.collection',
            version: '0.1.0',
            name: 'Collection',
            persianName: 'مجموعه',
            layer: 0,
            phase: 350,
            group: 'orm',
            dependsOn: [],
        );
    }
}
