<?php

declare(strict_types=1);

namespace Tavaan\Engines\Transaction;

/**
 * نمایهٔ متادیتای موتور Transaction — تغییرناپذیر.
 */
final readonly class TransactionProfile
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
        return new self('engine.transaction', '0.1.0', 'persistence', 2, 230);
    }
}
