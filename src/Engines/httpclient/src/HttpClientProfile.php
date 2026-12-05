<?php

declare(strict_types=1);

namespace Tavaan\Engines\HttpClient;

/**
 * نمایهٔ متادیتای موتور Http Client — تغییرناپذیر.
 */
final readonly class HttpClientProfile
{
    public function __construct(
        public string $id,
        public string $version,
        public string $group,
        public int $layer,
        public int $phase,
    ) {
    }

    public static function fromManifest(): self
    {
        return new self('engine.http-client', '0.1.0', 'io', 2, 70);
    }
}
