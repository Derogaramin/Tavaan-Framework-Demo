<?php

declare(strict_types=1);

namespace Tavaan\Engines\PersianPost;

/**
 * مقدار-شیء نتیجهٔ رهگیری — status/delivered + رویدادها.
 */
final readonly class TrackingResult
{
    /**
     * @param list<array{at:string, city:string, description:string}> $events
     */
    public function __construct(
        public string $trackingCode,
        public string $status,
        public bool $delivered,
        public array $events,
    ) {
    }
}
