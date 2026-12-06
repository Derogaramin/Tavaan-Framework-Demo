<?php

declare(strict_types=1);

namespace Tavaan\Engines\Migration;

use Tavaan\Engines\Database\DatabaseEngine;

/**
 * مهاجرت — مقدار-شیء تغییرناپذیر با up/down و پرچم تخریب.
 *
 * @param callable(DatabaseEngine):void $up
 * @param callable(DatabaseEngine):void $down
 */
final readonly class Migration
{
    public function __construct(
        public string $name,
        public mixed $up,
        public mixed $down,
        public bool $destructive = false,
    ) {
    }
}
