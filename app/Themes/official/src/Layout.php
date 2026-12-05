<?php

declare(strict_types=1);

namespace Tavaan\Themes\Official;

/**
 * چیدمان تم — نام و فهرست نواحی، تغییرناپذیر.
 *
 * چیدمان پیش‌فرض: header/main/sidebar/footer.
 */
final readonly class Layout
{
    /**
     * @param list<Region> $regions
     */
    public function __construct(
        public string $name,
        public array $regions,
    ) {
    }

    public function hasRegion(string $name): bool
    {
        foreach ($this->regions as $r) {
            if ($r->name === $name) {
                return true;
            }
        }

        return false;
    }

    public static function default(): self
    {
        return new self('default', [
            new Region('header'),
            new Region('main'),
            new Region('sidebar'),
            new Region('footer'),
        ]);
    }
}
