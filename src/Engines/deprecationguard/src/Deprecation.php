<?php

declare(strict_types=1);

namespace Tavaan\Engines\DeprecationGuard;

/**
 * منسوخی‌بودن — شیء مقدار تغییرناپذیر (موتور ۹۱).
 *
 * یک فراخوانی منسوخ‌شده: fn، line، alternative (جایگزین)، source ('builtin'|'annotation')،
 * phpVersion (نسخهٔ PHP که در آن منسوخ شد، یا null).
 */
final readonly class Deprecation
{
    public function __construct(
        public string $fn,
        public int $line,
        public string $alternative,
        public string $source,
        public ?string $phpVersion = null,
    ) {}
}
