<?php

declare(strict_types=1);

namespace Tavaan\Engines\Timestampable;

/**
 * قرارداد گزینه‌های موتور Timestampable (scaffolding فاز مهاجرت).
 */
interface TimestampableEngineOptionsContract
{
    public function manifest(): \Tavaan\Contracts\Manifest;
}
