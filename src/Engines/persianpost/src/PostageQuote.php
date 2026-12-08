<?php

declare(strict_types=1);

namespace Tavaan\Engines\PersianPost;

/**
 * مقدار-شیء برآورد هزینهٔ پستی — وزن، نوع خدمت، مبدا/مقصد (کدپستی)، هزینه.
 */
final readonly class PostageQuote
{
    public function __construct(
        public int $weightGrams,
        public string $serviceType,
        public string $originPostal,
        public string $destinationPostal,
        public int $costRials,
    ) {
    }
}
